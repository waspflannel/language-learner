"""Local HTTP service that schedules reviews with the RWKV model.

    uv run --project rwkv-sidecar python rwkv-sidecar/server.py

Listens on 127.0.0.1:8765 only. Laravel is the source of truth for review history; this process keeps
each user's replayed model state in memory as a disposable cache. Every request names the last event
Laravel knows about (`cursor`). If that differs from ours (restart, deleted card, reset), we answer 409
and Laravel posts the full history to /replay before retrying.

Requests are handled one at a time (plain HTTPServer), which is what keeps the per-user state safe.
"""
import hashlib
import json
import sys
import time
from http.server import BaseHTTPRequestHandler, HTTPServer
from pathlib import Path

MODEL_DIR = Path(__file__).resolve().parent.parent / "storage" / "rwkv" / "model"
HOST, PORT = "127.0.0.1", 8765
MAX_BODY_BYTES = 64 * 1024 * 1024
MAX_INTERVAL_DAYS = 36500

if not (MODEL_DIR / "weights.f32.bin").exists():
    sys.exit(f"No model in {MODEL_DIR}. Run: uv run --project rwkv-sidecar python rwkv-sidecar/fetch_weights.py")

# The package ships its MIT NumPy reference model next to the weights.
sys.path.insert(0, str(MODEL_DIR / "reference"))
from small_model_recurrent import RecurrentModel  # noqa: E402
from weights_io import load_package  # noqa: E402

from history import UserHistory  # noqa: E402

tensors, spec = load_package(MODEL_DIR, "fp32")
MODEL = RecurrentModel(tensors, spec)
WEIGHTS_SHA256 = hashlib.sha256((MODEL_DIR / "weights.f32.bin").read_bytes()).hexdigest()
histories: dict[str, UserHistory] = {}


class RequestError(Exception):
    def __init__(self, status: int, body: dict):
        super().__init__(body)
        self.status = status
        self.body = body


def require(body: dict, key: str, kind):
    value = body.get(key)
    if not isinstance(value, kind) or isinstance(value, bool):
        raise RequestError(400, {"error": f"'{key}' is missing or has the wrong type"})
    return value


def require_item(body: dict) -> dict:
    item = require(body, "item", dict)
    for stream in ("card", "note", "deck", "preset"):
        require(item, stream, str)
    return item


def require_retention(body: dict) -> float:
    retention = require(body, "retention", (int, float))
    if not 0.5 <= retention <= 0.99:
        raise RequestError(400, {"error": "'retention' must be between 0.5 and 0.99"})
    return float(retention)


def require_event(event) -> dict:
    if not isinstance(event, dict):
        raise RequestError(400, {"error": "each event must be an object"})
    require(event, "key", str)
    require(event, "at", int)
    require(event, "day", int)
    require_item(event)
    if require(event, "rating", int) not in (1, 2, 3, 4):
        raise RequestError(400, {"error": "'rating' must be 1-4"})
    if event.get("duration_ms") is not None:
        require(event, "duration_ms", int)
    return event


def history_at_cursor(body: dict) -> UserHistory:
    """The user's state, but only if it matches the history Laravel has. Otherwise ask for a replay."""
    user = str(require(body, "user_id", int))
    history = histories.get(user)
    if history is None or history.cursor != body.get("cursor"):
        raise RequestError(409, {"need_replay": True, "cursor": None if history is None else history.cursor})
    return history


def handle_health(_body: dict) -> dict:
    return {
        "ready": True,
        "model": "rwkv-small-two-head (sm92)",
        "weights_sha256": WEIGHTS_SHA256,
        "users": {user: {"events": h.event_count, "cursor": h.cursor} for user, h in histories.items()},
    }


def handle_replay(body: dict) -> dict:
    user = str(require(body, "user_id", int))
    events = [require_event(event) for event in require(body, "events", list)]
    started = time.perf_counter()
    history = UserHistory(MODEL)
    for event in events:
        history.apply(event)
    histories[user] = history
    return {"cursor": history.cursor, "events": history.event_count, "ms": round((time.perf_counter() - started) * 1000)}


def handle_preview(body: dict) -> dict:
    history = history_at_cursor(body)
    return history.preview(require_item(body), require(body, "at", int), require(body, "day", int),
                           require_retention(body), MAX_INTERVAL_DAYS)


def handle_commit(body: dict) -> dict:
    history = history_at_cursor(body)
    event = require_event(body.get("event"))
    retention = require_retention(body)
    try:
        recall_before = history.apply(event)
    except Exception:
        # A half-applied answer would leave the state silently wrong. Forget it; the next request replays.
        histories.pop(str(body["user_id"]), None)
        raise
    return {
        "cursor": history.cursor,
        "recall_before": recall_before,
        "interval_days": history.interval_since_last_answer(event["item"]["card"], retention, MAX_INTERVAL_DAYS),
    }


def handle_intervals(body: dict) -> dict:
    history = history_at_cursor(body)
    retention = require_retention(body)
    cards = require(body, "cards", list)
    return {"intervals_days": {
        card: history.interval_since_last_answer(card, retention, MAX_INTERVAL_DAYS)
        for card in cards if isinstance(card, str)
    }}


ROUTES = {
    ("GET", "/health"): handle_health,
    ("POST", "/replay"): handle_replay,
    ("POST", "/preview"): handle_preview,
    ("POST", "/commit"): handle_commit,
    ("POST", "/intervals"): handle_intervals,
}


class Handler(BaseHTTPRequestHandler):
    def do_GET(self):
        self.dispatch("GET")

    def do_POST(self):
        self.dispatch("POST")

    def dispatch(self, method: str):
        handler = ROUTES.get((method, self.path))
        try:
            if handler is None:
                raise RequestError(404, {"error": "not found"})
            self.respond(200, handler(self.read_json() if method == "POST" else {}))
        except RequestError as error:
            self.respond(error.status, error.body)
        except Exception as error:  # one bad request must not take the scheduler down
            self.log_error("unhandled error: %r", error)
            self.respond(500, {"error": "internal error"})

    def read_json(self) -> dict:
        length = int(self.headers.get("Content-Length") or 0)
        if length > MAX_BODY_BYTES:
            raise RequestError(413, {"error": "request too large"})
        try:
            body = json.loads(self.rfile.read(length) or b"{}")
        except json.JSONDecodeError:
            raise RequestError(400, {"error": "invalid JSON"})
        if not isinstance(body, dict):
            raise RequestError(400, {"error": "body must be a JSON object"})
        return body

    def respond(self, status: int, body: dict):
        payload = json.dumps(body).encode()
        self.send_response(status)
        self.send_header("Content-Type", "application/json")
        self.send_header("Content-Length", str(len(payload)))
        self.end_headers()
        self.wfile.write(payload)


if __name__ == "__main__":
    server = HTTPServer((HOST, PORT), Handler)
    print(f"RWKV scheduler listening on http://{HOST}:{PORT} (weights {WEIGHTS_SHA256[:12]})", flush=True)
    try:
        server.serve_forever()
    except KeyboardInterrupt:
        pass
    finally:
        server.server_close()

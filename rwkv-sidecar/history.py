"""One user's review history replayed through the RWKV model, plus the interval search on its curves."""
import math
import statistics

from features import SECONDS_PER_DAY, FeatureState

# Anki caps logged answer times at 60 s; older reviews logged before durations existed get a neutral value.
MAX_DURATION_MS = 60_000
DEFAULT_DURATION_MS = 6_000
RATINGS = (1, 2, 3, 4)


class UserHistory:
    """Recurrent model state for one user. Owned by the server, which serialises access to it."""

    def __init__(self, model):
        self.model = model
        self.store = model.new_store()
        self.features = FeatureState()
        self.cursor: str | None = None
        self.event_count = 0
        self.last_answer: dict[str, tuple[int, int]] = {}  # card -> (answered at unix s, day)
        self.last_curve: dict[str, dict] = {}  # card -> heads of its latest committed answer
        self.durations_ms: list[float] = []

    def apply(self, event: dict) -> float | None:
        """Commit one answered review. Returns the recall probability predicted just before it, if the card had history."""
        item, at, day, rating = event["item"], event["at"], event["day"], event["rating"]
        duration_ms = self._duration(event.get("duration_ms"))
        card = item["card"]
        ids = self._ids(item)

        recall_before = None
        if card in self.last_answer:
            previous_at, previous_day = self.last_answer[card]
            elapsed_seconds = max(0, at - previous_at)
            elapsed_days = max(0, day - previous_day)
            # The query sees the interval up to when the card was shown, not up to the answer (section 6.10).
            show_seconds = math.floor(max(elapsed_seconds - duration_ms / 1000, 0))
            query = self.model.step(self.features.query_row(item, day, show_seconds, elapsed_days), ids, True, self.store)
            recall_before, _ = self.model.instant(query)
        else:
            elapsed_seconds = elapsed_days = -1

        row = self.features.answer_row(item, day, elapsed_seconds, elapsed_days, rating, duration_ms, persist=True)
        self.last_curve[card] = self.model.step(row, ids, False, self.store)
        self.last_answer[card] = (at, day)
        self.durations_ms.append(duration_ms)
        self.cursor = event["key"]
        self.event_count += 1
        return recall_before

    def preview(self, item: dict, at: int, day: int, retention: float, max_days: int) -> dict:
        """Recall now and the interval each rating would give, without changing any state."""
        card = item["card"]
        ids = self._ids(item)
        duration_ms = statistics.median(self.durations_ms[-200:]) if self.durations_ms else DEFAULT_DURATION_MS

        recall_now = None
        if card in self.last_answer:
            previous_at, previous_day = self.last_answer[card]
            elapsed_seconds, elapsed_days = max(0, at - previous_at), max(0, day - previous_day)
            query = self.model.step(self.features.query_row(item, day, elapsed_seconds, elapsed_days), ids, True, self.store)
            recall_now, _ = self.model.instant(query)
        else:
            elapsed_seconds = elapsed_days = -1

        intervals = {}
        for rating in RATINGS:
            row = self.features.answer_row(item, day, elapsed_seconds, elapsed_days, rating, duration_ms, persist=False)
            heads = self.model.step(row, ids, True, self.store)
            intervals[str(rating)] = interval_days(self.model, heads, retention, max_days)
        return {"recall_now": recall_now, "intervals_days": intervals}

    def interval_since_last_answer(self, card: str, retention: float, max_days: int) -> float | None:
        heads = self.last_curve.get(card)
        return None if heads is None else interval_days(self.model, heads, retention, max_days)

    def _duration(self, duration_ms) -> float:
        if duration_ms is None:
            return statistics.median(self.durations_ms[-200:]) if self.durations_ms else DEFAULT_DURATION_MS
        return float(min(max(duration_ms, 0), MAX_DURATION_MS))

    @staticmethod
    def _ids(item: dict) -> dict:
        # The user stream has one entity per history, so its key is constant.
        return {"card_id": item["card"], "note_id": item["note"], "deck_id": item["deck"],
                "preset_id": item["preset"], "user_id": "user"}


def interval_days(model, heads, retention: float, max_days: int) -> float:
    """Smallest elapsed time at which the forgetting curve drops to `retention`, in days.

    The curve is a mixture of power curves and never increases with time (INTEGRATION.md 9.1), so a
    bisection on a log scale finds the crossing. 0 means it is already below target (e.g. after Again).
    """
    low_seconds, high_seconds = 1.0, float(max_days * SECONDS_PER_DAY)
    if model.p_curve(heads, low_seconds) <= retention:
        return 0.0
    if model.p_curve(heads, high_seconds) > retention:
        return float(max_days)
    for _ in range(50):
        middle = math.sqrt(low_seconds * high_seconds)
        if model.p_curve(heads, middle) > retention:
            low_seconds = middle
        else:
            high_seconds = middle
    return high_seconds / SECONDS_PER_DAY

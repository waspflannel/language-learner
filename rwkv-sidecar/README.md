# RWKV scheduler sidecar

A local HTTP service that schedules Language Learner reviews with the RWKV spaced-repetition model from
[anki-rwkv](https://github.com/JSchoreels/anki-rwkv) (package `rwkv-small-two-head`, 331k parameters, NumPy only).

```powershell
uv run --project rwkv-sidecar python rwkv-sidecar/fetch_weights.py   # once
uv run --project rwkv-sidecar python rwkv-sidecar/server.py          # or scripts\start-rwkv.ps1
```

| File                | What it does                                                                          |
| ------------------- | ------------------------------------------------------------------------------------- |
| `server.py`         | HTTP API on 127.0.0.1:8765: `/health`, `/replay`, `/preview`, `/commit`, `/intervals` |
| `history.py`        | One user's replayed model state, and the interval search on the forgetting curve      |
| `features.py`       | The model's 92 input features (INTEGRATION.md sections 6.5, 6.6, 6.10 of the package) |
| `fetch_weights.py`  | Downloads the pinned release, checks its SHA-256, unpacks to `storage/rwkv/model`     |
| `check_features.py` | Compares `features.py` with the package's golden test vectors                         |

Laravel (`App\Services\Review\Rwkv\RwkvClient`) sends the key of the newest review it has with every request.
If that is not the last review this service applied, it answers 409 and Laravel posts the full history to
`/replay`. So restarting this service never loses anything.

## Licenses

- This folder: same as the app.
- The NumPy model code the server imports comes inside the downloaded package (`reference/`, MIT).
- **The model weights are not MIT.** They were trained on the anki-revlogs-10k dataset and are for personal
  and research use only (`storage/rwkv/model/WEIGHTS-NOTICE.md`). They are downloaded at setup and never
  committed. Don't ship them in an app for other people.

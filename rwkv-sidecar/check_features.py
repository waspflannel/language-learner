"""Check this feature builder against the model package's golden test vectors (features 0..23).

    uv run --project rwkv-sidecar python rwkv-sidecar/check_features.py

Columns 24..91 are random entity codes and calendar phases with random offsets in the vectors, so only
the deterministic columns can be compared. Prints PASS when every row matches to 1e-4.
"""
import sys
from pathlib import Path

import numpy as np

from features import FeatureState

VECTORS_DIR = Path(__file__).resolve().parent.parent / "storage" / "rwkv" / "model" / "testvectors"
STREAMS = {"card": "card_id", "note": "note_id", "deck": "deck_id", "preset": "preset_id"}

failed = False
for path in sorted(VECTORS_DIR.glob("user_*.npz")):
    vectors = np.load(path)
    state = FeatureState()
    worst = 0.0
    for row in range(int(vectors["n_rows"])):
        item = {stream: str(int(vectors["id_" + column][row])) for stream, column in STREAMS.items()}
        day = int(vectors["raw_day_offset"][row])
        elapsed_seconds = float(vectors["raw_elapsed_seconds"][row])
        elapsed_days = float(vectors["raw_elapsed_days"][row])
        if vectors["is_query"][row]:
            built = state.query_row(item, day, elapsed_seconds, elapsed_days)
        else:
            built = state.answer_row(item, day, elapsed_seconds, elapsed_days, int(vectors["raw_rating"][row]),
                                     float(vectors["raw_duration"][row]), persist=True)
        difference = np.abs(built[:24] - vectors["features"][row][:24])
        difference[22] = 0  # card state, zeroed by the model
        worst = max(worst, float(difference.max()))
    ok = worst < 1e-4
    failed |= not ok
    print(f"{'PASS' if ok else 'FAIL'} {path.name}: largest difference {worst:.2e}")

print("RESULT:", "FAIL" if failed else "PASS")
sys.exit(1 if failed else 0)

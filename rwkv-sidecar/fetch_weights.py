"""Download the pinned RWKV model package, check its SHA-256 and unpack it into storage/rwkv/.

    uv run --project rwkv-sidecar python rwkv-sidecar/fetch_weights.py

The weights are personal-use only (see WEIGHTS-NOTICE.md inside the package), so they are fetched at
setup and never committed. The package also carries the MIT NumPy reference model the server imports.
"""
import hashlib
import io
import shutil
import sys
import urllib.request
import zipfile
from pathlib import Path

RELEASE_URL = (
    "https://github.com/JSchoreels/anki-rwkv/releases/download/"
    "rwkv-family-2026-11-13/rwkv-small-two-head.zip"
)
# From the release's SHA256SUMS. A different file means a different model: refuse it.
EXPECTED_SHA256 = "4d46763f92ea05b9ce03942391f190f252e2326eaa96fe1410a9e8e83fa421ca"
PACKAGE_NAME = "rwkv-small-two-head"

STORAGE_DIR = Path(__file__).resolve().parent.parent / "storage" / "rwkv"
MODEL_DIR = STORAGE_DIR / "model"


def main() -> int:
    if (MODEL_DIR / "weights.f32.bin").exists():
        print(f"Model already present in {MODEL_DIR}")
        return 0

    print(f"Downloading {RELEASE_URL}")
    with urllib.request.urlopen(RELEASE_URL, timeout=120) as response:
        archive = response.read()

    actual_sha256 = hashlib.sha256(archive).hexdigest()
    if actual_sha256 != EXPECTED_SHA256:
        print(f"Checksum mismatch: expected {EXPECTED_SHA256}, got {actual_sha256}. Nothing was written.")
        return 1

    # Unpack next to the final folder, then move it into place, so a failed unpack never leaves half a model.
    STORAGE_DIR.mkdir(parents=True, exist_ok=True)
    staging_dir = STORAGE_DIR / "model-staging"
    shutil.rmtree(staging_dir, ignore_errors=True)
    with zipfile.ZipFile(io.BytesIO(archive)) as package:
        package.extractall(staging_dir)
    shutil.move(str(staging_dir / PACKAGE_NAME), str(MODEL_DIR))
    shutil.rmtree(staging_dir, ignore_errors=True)

    print(f"Model unpacked to {MODEL_DIR} (sha256 {actual_sha256})")
    return 0


if __name__ == "__main__":
    sys.exit(main())

#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "$0")" && pwd)"
CHROME="$(command -v google-chrome || command -v google-chrome-stable)"

"$CHROME" \
  --headless \
  --disable-gpu \
  --no-pdf-header-footer \
  --virtual-time-budget=15000 \
  --print-to-pdf="$ROOT/docflow.pdf" \
  "file://$ROOT/docflow.html"

echo "pdf $ROOT/docflow.pdf"

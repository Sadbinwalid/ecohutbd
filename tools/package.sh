#!/usr/bin/env bash
# Build the installable theme zip: dist/ecohaat.zip
#   bash tools/package.sh
# 1. Regenerates the Bangla translation files (fails if a string is untranslated).
# 2. Zips the ecohaat/ folder, excluding OS junk files.
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

python3 tools/build_i18n.py ecohaat

mkdir -p dist
OUT="$ROOT/dist/ecohaat.zip"
[ -f "$OUT" ] && mv "$OUT" "$OUT.previous"
zip -rq "$OUT" ecohaat -x '*.DS_Store' -x '__MACOSX/*'
[ -f "$OUT.previous" ] && unlink "$OUT.previous"

echo "Built $OUT ($(du -h "$OUT" | cut -f1))"

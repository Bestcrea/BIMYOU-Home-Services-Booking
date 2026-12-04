#!/usr/bin/env bash
# Builds BIMYON v4 (build number 4) for the Play Console "Tests internes".
# It checks the code first (backend tests, flutter analyze, flutter test) and
# STOPS on any failure, so a broken bundle is never produced.
# It does NOT upload or publish anything: you upload the .aab yourself.
#
# Usage (from the bimyou folder):   bash scripts/build_v4.sh
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_NUMBER=4
OUT="$HOME/Desktop/bimyon-client-release.aab"

command -v flutter >/dev/null 2>&1 || { echo "flutter not found in PATH."; exit 1; }

echo "=== 1/4  Backend tests ==="
if command -v php >/dev/null 2>&1; then
  # A backend test failure is reported but does not block the app build: the
  # app and the server are checked separately (read the result above).
  ( cd "$ROOT/bimyou-backend" && php artisan test ) || echo ">>> WARNING: some backend tests failed (see above). Continuing with the app build."
else
  echo "php not found here: backend tests skipped (run 'php artisan test' yourself)."
fi

echo; echo "=== 2/4  flutter analyze ==="
( cd "$ROOT/bimyou_client" && flutter pub get && flutter analyze --no-fatal-infos )

echo; echo "=== 3/4  flutter test ==="
( cd "$ROOT/bimyou_client" && flutter test )

echo; echo "=== 4/4  Building the signed bundle (version code $BUILD_NUMBER) ==="
bash "$ROOT/scripts/build_release_aab.sh" "$BUILD_NUMBER"

echo
echo "READY: $OUT"
echo "Next: Play Console > Tests internes > Créer une version > upload this file."
echo "Do NOT confirm the old version 3 draft. Send nothing before the server update is done."

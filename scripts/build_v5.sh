#!/usr/bin/env bash
# Builds BIMYON v5 (build number 5) for the Play Console "Tests fermés" / "Tests internes".
# It checks the code first (backend tests, flutter analyze, flutter test) and
# STOPS on any app failure, so a broken bundle is never produced.
# It does NOT upload or publish anything: you upload the .aab yourself.
#
# Usage (from the bimyou folder):   bash scripts/build_v5.sh
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
BUILD_NUMBER=5
OUT="$HOME/Desktop/bimyon-client-release.aab"

command -v flutter >/dev/null 2>&1 || { echo "flutter not found in PATH."; exit 1; }

echo "=== 1/4  Backend tests ==="
if command -v php >/dev/null 2>&1; then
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

echo; echo "=== Cleanup: deleting the previous bundles (v3 / v4 copies) ==="
# Only AFTER the v5 bundle was built and copied successfully. The previous
# version numbers (3 and 4) are already in the Play Console library; the
# new file ($OUT) and the fresh build output are kept.
rm -fv "$HOME/Desktop/bimyon-client-release-v3.aab"
rm -fv "$HOME/Desktop/bimyon-client-release-v4.aab"
find "$ROOT" -name "*.aab" -not -path "*/bimyou_client/build/app/outputs/bundle/release/*" -not -path "*/node_modules/*" -print -delete 2>/dev/null || true

echo
echo "READY (abb 5): $OUT"
ls -la "$OUT"
echo "Next: Play Console > Tests fermés > Créer une version > upload this file (never publish without your OK)."

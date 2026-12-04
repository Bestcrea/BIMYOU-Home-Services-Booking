#!/usr/bin/env bash
# Prepares the demo account, cleans, rebuilds TEST APKs of the BIMYON apps that
# talk to the Laravel backend running on THIS computer, and copies it to the Desktop.
#
# Usage (from the bimyou folder):
#   bash scripts/build_test_apk.sh                 # the single BIMYON app, IP detected automatically
#   bash scripts/build_test_apk.sh 192.168.1.20    # force the computer's IP
#   bash scripts/build_test_apk.sh emulator        # Android emulator (host = 10.0.2.2)
#
# These are DEBUG builds: they may use plain http (a release build refuses
# anything but https). Never publish them to a store.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
# The old "client|provider|both" first argument is still accepted and ignored.
case "${1:-}" in client|provider|both) shift ;; esac
HOST="${1:-}"
DESKTOP="$HOME/Desktop"

if ! command -v flutter >/dev/null 2>&1; then
  echo "flutter was not found in PATH. Open a terminal where 'flutter doctor' works."; exit 1
fi

if [ "$HOST" = "emulator" ]; then
  HOST="10.0.2.2"
elif [ -z "$HOST" ]; then
  HOST="$(ipconfig getifaddr en0 2>/dev/null || ipconfig getifaddr en1 2>/dev/null || true)"
  if [ -z "$HOST" ]; then
    echo "Could not detect this computer's Wi-Fi IP. Pass it yourself, e.g.:"
    echo "  bash scripts/build_test_apk.sh 192.168.1.20"; exit 1
  fi
fi

API="http://$HOST:8000/api/v1"
OUT="$ROOT/apk"
mkdir -p "$OUT"
echo "API address baked into the APK: $API"

# --- Demo account (hamza@bimyou.ma / test12345) -------------------------------
if command -v php >/dev/null 2>&1; then
  echo; echo "=== Preparing the demo account ==="
  (
    cd "$ROOT/bimyou-backend"
    php artisan migrate --force
    # Seed the reference data + demo providers only if the database is still empty.
    if [ "$(php artisan tinker --execute='echo App\Models\ServiceCategory::query()->count();' 2>/dev/null | tr -dc '0-9')" = "0" ]; then
      php artisan db:seed --force || echo "WARNING: seeding failed - the app may show no services."
    fi
    # New reference data (catering category, plans) and demo listings. All idempotent.
    php artisan db:seed --class=ServiceCategorySeeder --force || true
    php artisan db:seed --class=PlanSeeder --force || true
    php artisan db:seed --class=PropertySeeder --force || echo "NOTE: demo real-estate listings were not seeded."
    php artisan bimyou:demo-user hamza@bimyou.ma test12345
  ) || echo "WARNING: could not prepare the demo account (see the message above)."
else
  echo "php was not found: skipping the demo account. Run later:  php artisan bimyou:demo-user"
fi

if curl -fsS -m 5 "$API/services/categories" >/dev/null 2>&1; then
  echo "Backend reachable at $API (OK)."
else
  echo "NOTE: the backend does not answer at $API yet."
  echo "      Start it with:  cd bimyou-backend && php artisan serve --host=0.0.0.0 --port=8000"
fi

build_one() {
  local app="$1" label="$2"
  echo; echo "=== Cleaning and building the $label app ==="
  (
    cd "$ROOT/$app"
    flutter clean
    flutter pub get
    flutter build apk --debug \
      --dart-define=API_BASE_URL="$API" \
      --dart-define=CURRENCY=MAD
  )
  local apk="$ROOT/$app/build/app/outputs/flutter-apk/app-debug.apk"
  cp "$apk" "$OUT/bimyon-$label-test.apk"
  cp "$apk" "$DESKTOP/bimyon-$label-test.apk"
  echo "Done: $DESKTOP/bimyon-$label-test.apk"
}

build_one bimyou_client client

echo
echo "APK files are on your Desktop (and in $OUT)."
echo "Sign in with:  hamza@bimyou.ma  /  test12345  (choose "client" at launch)"
echo "Install on a connected phone:  adb install -r \"$DESKTOP/bimyon-client-test.apk\""

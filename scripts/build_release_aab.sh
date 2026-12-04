#!/usr/bin/env bash
# Builds the signed Android App Bundles (.aab) to upload to Google Play.
#
# Usage (from the bimyou folder):
#   bash scripts/build_release_aab.sh              # the BIMYON app (clients + professionals)
#   bash scripts/build_release_aab.sh 2            # force the build number (versionCode) to 2
#
# There is a single app (com.bimyou.client): the user picks "client" or
# "professional" at launch. The old professional app was merged into it.
#
# First run: it creates your UPLOAD KEY (one time) in ~/bimyou-keys/ and asks you
# for a password. Type it yourself, and SAVE the .jks file + the password in a safe
# place (password manager + a copy off this Mac). Never commit them.
# Every new upload to Google Play needs a higher build number than the previous one.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
# Optional first argument: the build number. The old "client|provider|both"
# words are still accepted and ignored, so earlier habits keep working.
case "${1:-}" in client|provider|both) shift ;; esac
BUILD_NUMBER="${1:-}"
KEYDIR="$HOME/bimyou-keys"
KEYSTORE="$KEYDIR/bimyou-upload.jks"
DESKTOP="$HOME/Desktop"

command -v flutter >/dev/null 2>&1 || { echo "flutter was not found in PATH. Use a terminal where 'flutter doctor' works."; exit 1; }

KEYTOOL="$(command -v keytool || true)"
if [ -z "$KEYTOOL" ]; then
  for c in "/Applications/Android Studio.app/Contents/jbr/Contents/Home/bin/keytool" \
           "/Applications/Android Studio Preview.app/Contents/jbr/Contents/Home/bin/keytool" \
           "/Library/Java/JavaVirtualMachines"/*/Contents/Home/bin/keytool; do
    [ -x "$c" ] && { KEYTOOL="$c"; break; }
  done
fi
[ -n "$KEYTOOL" ] || { echo "keytool (Java) was not found. Install Android Studio, then run this again."; exit 1; }

# --- 1. Upload key (created once) --------------------------------------------
mkdir -p "$KEYDIR"; chmod 700 "$KEYDIR"
if [ ! -f "$KEYSTORE" ]; then
  echo "=== Creating your upload key (one time) ==="
  echo "keytool will ask you to choose a password: type it twice (nothing is shown)."
  "$KEYTOOL" -genkeypair -v -keystore "$KEYSTORE" -alias upload \
    -keyalg RSA -keysize 2048 -validity 10000 \
    -dname "CN=BIMYON, OU=Mobile, O=BIMYON, L=Casablanca, C=MA"
  chmod 600 "$KEYSTORE"
  echo "Key created: $KEYSTORE   <-- BACK THIS FILE UP NOW (and remember the password)."
fi

# --- 2. key.properties for each app (git-ignored) ------------------------------
write_props() {
  local app="$1" file="$ROOT/$1/android/key.properties"
  [ -f "$file" ] && return 0
  if [ -z "${STORE_PW:-}" ]; then
    read -r -s -p "Type your upload key password (same as above): " STORE_PW; echo
    "$KEYTOOL" -list -keystore "$KEYSTORE" -storepass "$STORE_PW" >/dev/null 2>&1 \
      || { echo "Wrong password for $KEYSTORE."; exit 1; }
  fi
  umask 077
  printf 'storePassword=%s\nkeyPassword=%s\nkeyAlias=upload\nstoreFile=%s\n' \
    "$STORE_PW" "$STORE_PW" "$KEYSTORE" > "$file"
  echo "Wrote $app/android/key.properties"
}

build_one() {
  local app="$1" label="$2"
  write_props "$app"
  echo; echo "=== Building the signed $label bundle ==="
  (
    cd "$ROOT/$app"
    flutter clean
    flutter pub get
    local extra=()
    [ -n "$BUILD_NUMBER" ] && extra+=(--build-number "$BUILD_NUMBER")
    flutter build appbundle --release --dart-define-from-file=env/production.json --dart-define=APP_BUILD="${BUILD_NUMBER:-dev}" ${extra[@]+"${extra[@]}"}
  )
  local aab="$ROOT/$app/build/app/outputs/bundle/release/app-release.aab"
  [ -f "$aab" ] || { echo "Build did not produce an .aab"; exit 1; }
  cp "$aab" "$DESKTOP/bimyon-$label-release.aab"
  echo "Done: $DESKTOP/bimyon-$label-release.aab"
}

build_one bimyou_client client

echo
echo "Upload these on the Play Console (Tests internes > Créer une release):"
ls -1 "$DESKTOP"/bimyon-*-release.aab 2>/dev/null || true

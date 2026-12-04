#!/usr/bin/env bash
# Generates launcher icons and the native splash screen from YOUR artwork.
# Nothing is generated from placeholders: the script stops if a file is missing.
#
#   cd <this app> && bash tool/generate_branding.sh
#
# Required files (see branding/README.md):
#   branding/app_icon.png            1024x1024 PNG, no transparency
#   branding/splash_logo.png         transparent PNG, ~1152x1152 canvas with the logo centred
# Optional:
#   branding/app_icon_foreground.png adaptive icon foreground (Android)
set -euo pipefail
cd "$(dirname "$0")/.."

for f in branding/app_icon.png branding/splash_logo.png; do
  if [ ! -f "$f" ]; then
    echo "Missing $f - add your artwork first (see branding/README.md)." >&2
    exit 1
  fi
done

if [ ! -f branding/app_icon_foreground.png ]; then
  echo "No adaptive foreground found: generating a non-adaptive Android icon."
  sed '/adaptive_icon_/d' flutter_launcher_icons.yaml > /tmp/bimyou_icons.yaml
  ICONS_CFG=/tmp/bimyou_icons.yaml
else
  ICONS_CFG=flutter_launcher_icons.yaml
fi

flutter pub add --dev flutter_launcher_icons flutter_native_splash
dart run flutter_launcher_icons -f "$ICONS_CFG"
dart run flutter_native_splash:create --path=flutter_native_splash.yaml
echo "Done. Commit the generated android/ and ios/ resources."

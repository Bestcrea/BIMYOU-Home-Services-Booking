#!/usr/bin/env bash
# One-time iOS setup for bimyou_client. Run on a Mac with Xcode + CocoaPods installed:
#
#   cd ~/Desktop/bimyou/bimyou_client && bash tool/prepare_ios.sh
#
# What it does (nothing here needs Apple credentials):
#   1. enables Flutter's iOS support (it is switched off on this Mac)
#   2. generates the ios/ folder with the bundle id com.bimyou.client
#   3. sets the display name and the permission descriptions iOS requires
#   4. adds ITSAppUsesNonExemptEncryption=false (standard HTTPS only)
# Code signing (your Apple Developer team) is still done by you in Xcode:
#   open ios/Runner.xcworkspace -> Runner -> Signing & Capabilities -> pick your Team.
set -euo pipefail
cd "$(dirname "$0")/.."

flutter config --enable-ios
flutter create --platforms=ios --org com.bimyou --project-name bimyou_client .

PLIST=ios/Runner/Info.plist
PB=/usr/libexec/PlistBuddy
set_key() { "$PB" -c "Set :$1 $2" "$PLIST" 2>/dev/null || "$PB" -c "Add :$1 string $2" "$PLIST"; }

set_key CFBundleDisplayName "BIMYON"
set_key CFBundleName "BIMYON"
set_key NSLocationWhenInUseUsageDescription "BIMYON uses your location to find tradespeople near you and to fill in your job address."
set_key NSPhotoLibraryUsageDescription "BIMYON needs access to your photos so you can attach pictures to a chat message."
set_key NSCameraUsageDescription "BIMYON may use the camera so you can take a photo to attach to a chat message."
# Languages the app is translated into (Arabic, French, English): lets iOS pick them.
"$PB" -c "Delete :CFBundleLocalizations" "$PLIST" 2>/dev/null || true
"$PB" -c "Add :CFBundleLocalizations array" "$PLIST"
"$PB" -c "Add :CFBundleLocalizations:0 string ar" "$PLIST"
"$PB" -c "Add :CFBundleLocalizations:1 string fr" "$PLIST"
"$PB" -c "Add :CFBundleLocalizations:2 string en" "$PLIST"
"$PB" -c "Delete :ITSAppUsesNonExemptEncryption" "$PLIST" 2>/dev/null || true
"$PB" -c "Add :ITSAppUsesNonExemptEncryption bool false" "$PLIST"
# Allow opening https links / mailto from the app (url_launcher).
"$PB" -c "Delete :LSApplicationQueriesSchemes" "$PLIST" 2>/dev/null || true
"$PB" -c "Add :LSApplicationQueriesSchemes array" "$PLIST"
"$PB" -c "Add :LSApplicationQueriesSchemes:0 string https" "$PLIST"
"$PB" -c "Add :LSApplicationQueriesSchemes:1 string mailto" "$PLIST"

# flutter create derives the id from the project name (com.bimyou.bimyouClient); use the real one.
sed -i '' "s/com\\.bimyou\\.bimyouClient/com.bimyou.client/g" ios/Runner.xcodeproj/project.pbxproj

echo
echo "iOS folder ready. Bundle id: com.bimyou.client"
echo "Next: open ios/Runner.xcworkspace, choose your Team under Signing & Capabilities,"
echo "then: flutter build ipa --release --dart-define=API_BASE_URL=https://YOUR-API/api/v1"

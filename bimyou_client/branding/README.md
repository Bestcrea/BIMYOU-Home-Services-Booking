# Branding assets — bimyou_client ("BIMYON")

The real BIMYON logo files are in the repo: `assets/images/logo_full.png` (same
artwork as the mark), `assets/images/logo_mark.png` (house-and-smiley logo) and the
icon sources in this folder. If an asset fails to load the app shows a navy "B"
monogram.

| Asset | Where to put it | Notes |
|-------|-----------------|-------|
| Logo (in-app / splash) | `assets/images/logo_full.png` (lockup) and `assets/images/logo_mark.png` (mark) | Transparent PNG. Used by `BrandLogo` (`full: true` for the lockup). |
| App icon | `branding/app_icon.png` (1024×1024, no transparency, no rounded corners) | Then generate platform icons (see below). |
| Adaptive icon foreground (Android) | `branding/app_icon_foreground.png` (1024×1024, transparent, artwork inside the centre 66 %) | Optional but recommended. |
| Splash | uses the logo on white (the in-app splash is white too) | `flutter_native_splash` can generate the native launch screen. |
| Play Store feature graphic | 1024×500 PNG — upload in Play Console | Not part of the app. |
| Screenshots | Phone (and tablet if you target them) | Not part of the app. |

Generate everything with one command once the files exist (it adds the dev-only
packages `flutter_launcher_icons` and `flutter_native_splash`, which never ship
in the app, then runs them with the ready-made `flutter_launcher_icons.yaml` and
`flutter_native_splash.yaml` in the app root):

```bash
bash tool/generate_branding.sh
```

Required: `branding/app_icon.png` and `branding/splash_logo.png`.
Optional: `branding/app_icon_foreground.png` (adaptive icon). iOS icons are
generated into `ios/` — run `tool/prepare_ios.sh` first.

Also needed outside the app (Play Console / App Store Connect): store icon,
feature graphic (1024×500), screenshots. The website favicon is separate (below).

> All logos, launcher icons and favicons are generated from `../branding/bimyon_logo.png`
> with `python3 ../scripts/generate_logos.py` (run it again after replacing the master file).

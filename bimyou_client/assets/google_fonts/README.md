# Bundled fonts (Figtree + Tajawal)

BIMYON uses **Figtree** for French/English and **Tajawal** for Arabic. By
default the `google_fonts` package downloads them from Google the first time
they are needed. To ship the fonts inside the app instead (no contact with
Google, works offline from the first launch):

1. Get the official static files from the Figtree and Tajawal projects (both
   SIL Open Font License 1.1) and put exactly these files in this folder:

       Figtree-Regular.ttf
       Figtree-Medium.ttf
       Figtree-SemiBold.ttf
       Figtree-Bold.ttf
       Figtree-ExtraBold.ttf

       Tajawal-Regular.ttf
       Tajawal-Medium.ttf
       Tajawal-Bold.ttf

   Tajawal is only used at weights 400 (Regular), 500 (Medium) and 700 (Bold);
   the app maps any semi-bold request to Bold, so no other Tajawal file is needed.
   Keep the OFL licence texts next to them (`OFL.txt`, or one per family).
2. Build with `--dart-define=BUNDLED_FONTS=true` (already present in
   `env/production.example.json`). The app then never fetches fonts at runtime.

`pubspec.yaml` already lists `assets/google_fonts/`; no other change is needed.
If you build with `BUNDLED_FONTS=true` and the files are missing, text falls
back to the system font (and the log shows a font error) — so add the files first.

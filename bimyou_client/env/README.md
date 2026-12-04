# Build environments

Copy an `*.example.json` to the same name without `.example` (for example
`production.json`), replace every placeholder, and pass it to Flutter:

    flutter run   --dart-define-from-file=env/development.json
    flutter build appbundle --release --dart-define-from-file=env/production.json

The real `development.json`, `staging.json` and `production.json` are
git-ignored. None of these values is a secret (they end up inside the app
binary); **never** put Stripe secret keys, Firebase service accounts or
passwords here.

| Key | Meaning |
|-----|---------|
| API_BASE_URL | https API root, e.g. https://api.bimyou.com/api/v1. Release builds refuse to start without an https url. `development.example.json` uses the Android emulator's address for the host machine (10.0.2.2); use `http://127.0.0.1:8000/api/v1` for the iOS simulator. |
| PRIVACY_POLICY_URL / TERMS_URL | https links. Hidden in the app if empty. |
| SUPPORT_EMAIL / SUPPORT_URL | Help entry in the profile menu (URL wins over email). Hidden if both are empty. |
| CURRENCY | Ignored: the app always shows Moroccan dirhams (DH). |
| BUNDLED_FONTS | `true` once the font files are in `assets/google_fonts/`. |

Remove the empty-string entries you do not use, or leave them empty.

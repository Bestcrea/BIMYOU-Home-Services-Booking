/// Values that differ per environment or that BIMYON must supply, injected at
/// build time with --dart-define (never hardcoded, never committed).
///
///   flutter build appbundle --release \
///     --dart-define=API_BASE_URL=https://api.example.com/api/v1 \
///     --dart-define=PRIVACY_POLICY_URL=https://example.com/privacy \
///     --dart-define=TERMS_URL=https://example.com/terms \
///     --dart-define=SUPPORT_EMAIL=support@example.com \
///     --dart-define=SUPPORT_URL=https://example.com/help
///
/// Easier: keep the values in a JSON file and use
/// `--dart-define-from-file=env/production.json` (see env/production.example.json).
///
/// A link that is not provided is simply not shown in the app.
class AppConfig {
  AppConfig._();

  static const String privacyPolicyUrl = String.fromEnvironment(
    'PRIVACY_POLICY_URL',
  );
  static const String termsUrl = String.fromEnvironment('TERMS_URL');
  static const String supportEmail = String.fromEnvironment('SUPPORT_EMAIL');
  static const String supportUrl = String.fromEnvironment('SUPPORT_URL');

  /// Currency of every amount in the app: the Moroccan dirham (written "DH").
  /// It is fixed on purpose: the platform only works in MAD, and a stray
  /// `CURRENCY=EUR` in a build file once made the whole app show euros.
  static const String currency = 'MAD';

  static Uri? get privacyPolicyUri => _https(privacyPolicyUrl);
  static Uri? get termsUri => _https(termsUrl);

  /// Help centre page if configured, otherwise a mailto: link to the support
  /// address, otherwise null (the menu entry is hidden).
  static Uri? get supportUri {
    final page = _https(supportUrl);
    if (page != null) return page;
    if (supportEmail.isEmpty) return null;
    return Uri(scheme: 'mailto', path: supportEmail);
  }

  static Uri? _https(String value) {
    if (!value.startsWith('https://')) return null;
    return Uri.tryParse(value);
  }
}

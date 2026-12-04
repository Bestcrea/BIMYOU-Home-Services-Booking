import 'package:flutter/widgets.dart';

import 'strings.dart';

/// Hand-rolled translations (Arabic, French, English) — no code generation.
///
/// * Widgets: `context.tr('area.screen.name')` (rebuilds when the language
///   changes because it reads [Localizations]).
/// * Code without a BuildContext (services, network layer): `L10n.tr(...)`,
///   which uses [L10n.code], kept up to date by the LocaleController.
///
/// Lookup order: `strings[key][language]`, then English, then the key itself.
/// `{name}` placeholders are replaced from the `args` map.
class L10n {
  L10n._();

  /// Languages the app is translated into. Arabic is the fallback default.
  static const List<String> supportedCodes = ['ar', 'fr', 'en'];

  static const List<Locale> supportedLocales = [
    Locale('ar'),
    Locale('fr'),
    Locale('en'),
  ];

  static const String defaultCode = 'ar';

  /// Current language code. Set by the LocaleController (starts at `en` until
  /// the app root creates it, which keeps unit tests deterministic).
  static String code = 'en';

  static bool isSupported(String? value) => supportedCodes.contains(value);

  /// Locale used for number/date formatting (intl). Arabic uses the French
  /// patterns so digits stay Latin (Moroccan convention).
  static String get formatLocale => formatLocaleFor(code);

  static String formatLocaleFor(String language) =>
      language == 'ar' ? 'fr' : language;

  /// Language name written in its own script (never translated).
  static String nativeName(String language) {
    switch (language) {
      case 'ar':
        return 'العربية';
      case 'fr':
        return 'Français';
      default:
        return 'English';
    }
  }

  /// Translates [key] into the current [code].
  static String tr(String key, [Map<String, Object?> args = const {}]) =>
      trFor(code, key, args);

  /// Translates [key] into [language] (falls back to English, then the key).
  static String trFor(
    String language,
    String key, [
    Map<String, Object?> args = const {},
  ]) {
    final entry = strings[key];
    var text = entry?[language] ?? entry?['en'] ?? key;
    if (args.isNotEmpty) {
      args.forEach((name, value) {
        text = text.replaceAll('{$name}', value?.toString() ?? '');
      });
    }
    return text;
  }
}

extension L10nContext on BuildContext {
  /// Translates [key] into the language of the surrounding [Localizations].
  String tr(String key, [Map<String, Object?> args = const {}]) =>
      L10n.trFor(Localizations.localeOf(this).languageCode, key, args);

  /// Current language code (`ar`, `fr` or `en`).
  String get languageCode => Localizations.localeOf(this).languageCode;

  /// intl locale to use for dates/numbers in this context.
  String get formatLocale => L10n.formatLocaleFor(languageCode);

  bool get isArabic => languageCode == 'ar';
}

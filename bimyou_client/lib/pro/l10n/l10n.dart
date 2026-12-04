import 'dart:ui' show PlatformDispatcher;

import 'package:flutter/widgets.dart';
import 'package:flutter_localizations/flutter_localizations.dart';

import 'strings.dart';

/// Hand-rolled translations (Arabic, French, English): no code generation.
///
/// Widgets use `context.tr('area.screen.key')`, which rebuilds when the
/// language changes. Code without a BuildContext (services, the network layer)
/// uses `L10n.tr(...)`, which reads the language last applied by the
/// LocaleController.
class L10n {
  L10n._();

  /// Supported language codes. Arabic is the default.
  static const List<String> supportedCodes = ['ar', 'fr', 'en'];

  static const List<Locale> supportedLocales = [
    Locale('ar'),
    Locale('fr'),
    Locale('en'),
  ];

  static const List<LocalizationsDelegate<dynamic>> delegates = [
    GlobalMaterialLocalizations.delegate,
    GlobalWidgetsLocalizations.delegate,
    GlobalCupertinoLocalizations.delegate,
  ];

  /// Each language written in its own script (never translated).
  static const Map<String, String> languageNames = {
    'ar': 'العربية',
    'fr': 'Français',
    'en': 'English',
  };

  /// The current language code. Set by LocaleController.
  static String code = deviceCode();

  /// Device language when supported, otherwise Arabic.
  static String deviceCode() {
    try {
      final language = PlatformDispatcher.instance.locale.languageCode;
      if (supportedCodes.contains(language)) return language;
    } catch (_) {
      // No platform dispatcher (unusual test setups): use the default.
    }
    return 'ar';
  }

  static bool isSupported(String? value) =>
      value != null && supportedCodes.contains(value);

  static bool get isRtl => code == 'ar';

  /// Locale for number/date formatting: the UI language, except Arabic uses
  /// French patterns so digits stay Latin (Moroccan convention).
  static String get formatLocale => formatLocaleFor(code);

  static String formatLocaleFor(String languageCode) =>
      languageCode == 'ar' ? 'fr' : languageCode;

  /// Translates [key] into the current language.
  static String tr(String key, [Map<String, Object?> args = const {}]) =>
      trFor(code, key, args);

  /// Translates [key] into [languageCode]: falls back to English, then to the
  /// key itself, and fills `{name}` placeholders from [args].
  static String trFor(
    String languageCode,
    String key, [
    Map<String, Object?> args = const {},
  ]) {
    final entry = strings[key];
    final text = entry?[languageCode] ?? entry?['en'] ?? key;
    if (args.isEmpty) return text;
    return text.replaceAllMapped(RegExp(r'\{(\w+)\}'), (match) {
      final name = match.group(1)!;
      return args.containsKey(name) ? '${args[name]}' : match.group(0)!;
    });
  }
}

extension L10nContext on BuildContext {
  /// Translates [key] into the language of the nearest Localizations, so the
  /// widget rebuilds when the user changes language.
  String tr(String key, [Map<String, Object?> args = const {}]) =>
      L10n.trFor(Localizations.localeOf(this).languageCode, key, args);
}

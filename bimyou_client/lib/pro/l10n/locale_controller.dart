import 'package:flutter/material.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:intl/intl.dart';

import 'l10n.dart';

/// Holds the UI language. Provided at the app root, above the session-keyed
/// provider tree, so a session reset never loses the chosen language.
class LocaleController extends ChangeNotifier {
  LocaleController({FlutterSecureStorage? storage})
    : _storage = storage ?? const FlutterSecureStorage() {
    _locale = Locale(L10n.deviceCode());
    L10n.code = _locale.languageCode;
  }

  static const String storageKey = 'app_locale';

  final FlutterSecureStorage _storage;
  late Locale _locale;
  bool _disposed = false;

  Locale get locale => _locale;

  String get code => _locale.languageCode;

  /// Reads the saved language (failures fall back silently to the device
  /// language, or Arabic when that is not supported).
  Future<void> load() async {
    var saved = L10n.deviceCode();
    try {
      final stored = await _storage.read(key: storageKey);
      if (L10n.isSupported(stored)) saved = stored!;
    } catch (_) {
      // Secure storage unavailable: keep the default language.
    }
    await _apply(saved);
  }

  /// Switches language and remembers the choice. Unknown codes are ignored.
  Future<void> setLanguage(String code) async {
    if (!L10n.isSupported(code)) return;
    if (code == _locale.languageCode) return;
    await _apply(code);
    try {
      await _storage.write(key: storageKey, value: code);
    } catch (_) {
      // Not persisted: the choice still applies for this session.
    }
  }

  Future<void> _apply(String code) async {
    final formatLocale = L10n.formatLocaleFor(code);
    try {
      // Date symbols must exist before Intl uses the locale by default.
      await initializeDateFormatting(formatLocale);
      Intl.defaultLocale = formatLocale;
    } catch (_) {
      // Keep the previous formatting locale.
    }
    if (_disposed) return;
    _locale = Locale(code);
    L10n.code = code;
    notifyListeners();
  }

  @override
  void dispose() {
    _disposed = true;
    super.dispose();
  }
}

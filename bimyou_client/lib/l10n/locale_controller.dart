import 'dart:ui' as ui;

import 'package:flutter/widgets.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:intl/intl.dart';

import 'l10n.dart';

/// Holds the UI language. Provided at the app root ABOVE the epoch-keyed
/// provider tree, so a session reset (401, sign-out) keeps the language.
///
/// The choice is stored in secure storage under [storageKey]; any storage
/// failure is ignored (the language then simply is not remembered).
class LocaleController extends ChangeNotifier {
  LocaleController({FlutterSecureStorage? storage})
    : _storage = storage ?? const FlutterSecureStorage() {
    _locale = Locale(deviceDefaultCode());
    _publish();
  }

  static const String storageKey = 'app_locale';

  final FlutterSecureStorage _storage;
  late Locale _locale;
  bool _disposed = false;

  Locale get locale => _locale;
  String get code => _locale.languageCode;

  /// The device language if the app supports it, otherwise Arabic.
  static String deviceDefaultCode() {
    final device = ui.PlatformDispatcher.instance.locale.languageCode;
    return L10n.isSupported(device) ? device : L10n.defaultCode;
  }

  /// Reads the saved language (if any). Never throws.
  Future<void> load() async {
    try {
      final saved = await _storage.read(key: storageKey);
      if (_disposed || !L10n.isSupported(saved)) return;
      if (saved != _locale.languageCode) _apply(saved!);
    } catch (_) {
      // Storage unavailable: keep the device/default language.
    }
  }

  /// Switches language immediately, then remembers it. Never throws.
  Future<void> setLanguage(String code) async {
    if (!L10n.isSupported(code)) return;
    if (code != _locale.languageCode) _apply(code);
    try {
      await _storage.write(key: storageKey, value: code);
    } catch (_) {
      // Not remembered across launches; the current session still switched.
    }
  }

  void _apply(String code) {
    _locale = Locale(code);
    _publish();
    if (!_disposed) notifyListeners();
  }

  void _publish() {
    L10n.code = _locale.languageCode;
    Intl.defaultLocale = L10n.formatLocale;
  }

  @override
  void dispose() {
    _disposed = true;
    super.dispose();
  }
}

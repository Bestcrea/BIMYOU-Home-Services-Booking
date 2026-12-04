import '../../l10n/l10n.dart';

/// Shared form validators so every screen words its errors the same way.
/// Messages come from lib/l10n/strings/validators.dart (current language).
class FormValidators {
  FormValidators._();

  /// Backend minimum for new passwords.
  static const int minPasswordLength = 8;

  static final RegExp _email = RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$');
  static final RegExp _phone = RegExp(r'^\+?\d{6,15}$');

  /// [message] must already be translated (e.g. `context.tr('...')`).
  static String? Function(String?) notEmpty(String message) {
    return (value) => (value == null || value.trim().isEmpty) ? message : null;
  }

  /// Generic "required" validator ("This field is required.").
  static String? required(String? value) {
    return (value == null || value.trim().isEmpty)
        ? L10n.tr('validators.required')
        : null;
  }

  /// Accepts an email address or a phone number.
  static String? emailOrPhone(String? value) {
    final text = (value ?? '').trim();
    if (text.isEmpty) return L10n.tr('validators.identifier_required');
    if (text.contains('@')) {
      return _email.hasMatch(text) ? null : L10n.tr('validators.email_invalid');
    }
    final digits = text.replaceAll(RegExp(r'[\s\-().]'), '');
    return _phone.hasMatch(digits)
        ? null
        : L10n.tr('validators.identifier_invalid');
  }

  static String? newPassword(String? value) {
    if (value == null || value.length < minPasswordLength) {
      return L10n.tr('validators.password_min', {'n': minPasswordLength});
    }
    return null;
  }

  /// [message] must already be translated.
  static String? Function(String?) matches(
    String Function() other,
    String message,
  ) {
    return (value) => value == other() ? null : message;
  }
}

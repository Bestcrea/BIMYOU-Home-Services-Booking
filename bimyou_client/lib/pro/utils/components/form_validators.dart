import '../../l10n/l10n.dart';

/// Shared form validation so every screen words its errors the same way.
/// Messages are translated with [L10n] at validation time.
class Validators {
  Validators._();

  static final RegExp _email = RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$');
  static final RegExp _phoneChars = RegExp(r'^\+?[0-9\s\-().]+$');
  static final RegExp _phoneSeparators = RegExp(r'[\s\-().]');

  static String? notEmpty(String? value, String message) {
    return (value == null || value.trim().isEmpty) ? message : null;
  }

  /// Non-empty value, with the standard translated message.
  static String? requiredField(String? value) =>
      notEmpty(value, L10n.tr('validators.required'));

  /// Email address or phone number, as typed in a single field.
  static String? emailOrPhone(String? value) {
    final text = value?.trim() ?? '';
    if (text.isEmpty) return L10n.tr('validators.emailOrPhone.empty');
    if (text.contains('@')) {
      return _email.hasMatch(text) ? null : L10n.tr('validators.email.invalid');
    }
    if (!_isPhone(text)) return L10n.tr('validators.emailOrPhone.invalid');
    return null;
  }

  /// Email address only.
  static String? email(String? value) {
    final text = value?.trim() ?? '';
    if (text.isEmpty) return L10n.tr('validators.required');
    return _email.hasMatch(text) ? null : L10n.tr('validators.email.invalid');
  }

  /// Phone number only.
  static String? phone(String? value) {
    final text = value?.trim() ?? '';
    if (text.isEmpty) return L10n.tr('validators.required');
    return _isPhone(text) ? null : L10n.tr('validators.phone.invalid');
  }

  static bool _isPhone(String text) {
    final digits = text.replaceAll(RegExp(r'\D'), '');
    return _phoneChars.hasMatch(text) &&
        digits.length >= 6 &&
        digits.length <= 15;
  }

  /// Trims the identifier and strips spaces/dashes from phone numbers.
  static String normalizeIdentifier(String value) {
    final text = value.trim();
    return text.contains('@') ? text : text.replaceAll(_phoneSeparators, '');
  }

  static bool isEmail(String value) => value.contains('@');

  /// New password: the backend requires at least 8 characters.
  static String? newPassword(String? value) {
    if (value == null || value.isEmpty) {
      return L10n.tr('validators.password.empty');
    }
    if (value.length < 8) return L10n.tr('validators.password.short');
    return null;
  }

  /// Confirmation field: must equal [original].
  static String? confirmPassword(String? value, String original) {
    if (value == null || value.isEmpty) {
      return L10n.tr('validators.password.empty');
    }
    return value == original ? null : L10n.tr('validators.password.mismatch');
  }
}

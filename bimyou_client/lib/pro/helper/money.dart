import 'package:intl/intl.dart';

import '../l10n/l10n.dart';

/// Formats amounts the API returns in minor units (cents) with the platform
/// currency: the Moroccan dirham, written "DH". Fixed on purpose (see
/// AppConfig.currency): no build flag can switch the app to euros.
class Money {
  Money._();

  static const String currencyCode = 'MAD';

  /// Short label for input suffixes: "DH" for the dirham, else the ISO code.
  static String get symbol => currencyCode == 'MAD' ? 'DH' : currencyCode;

  /// Formatted with the UI language's number pattern (Arabic uses French
  /// patterns so digits stay Latin); the currency itself comes from
  /// [currencyCode].
  static String format(num minorUnits) {
    final locale = L10n.formatLocale;
    if (currencyCode == 'MAD') return dirham(minorUnits, locale);
    return NumberFormat.simpleCurrency(
      locale: locale,
      name: currencyCode,
    ).format(minorUnits / 100);
  }

  /// "1 200 DH" (whole amounts) or "1 200,50 DH".
  static String dirham(num minorUnits, String locale, {bool? whole}) {
    final value = minorUnits / 100;
    final isWhole = whole ?? value == value.roundToDouble();
    final text = NumberFormat.decimalPatternDigits(
      locale: locale,
      decimalDigits: isWhole ? 0 : 2,
    ).format(value);
    return '$text DH';
  }
}

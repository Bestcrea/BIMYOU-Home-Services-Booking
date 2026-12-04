import 'package:intl/intl.dart';

import '../l10n/l10n.dart';
import 'app_config.dart';

/// Formats amounts the API returns in minor units (cents) with the platform
/// currency ([AppConfig.currency], never hard-coded). The number pattern
/// follows the UI language ([L10n.formatLocale]; Arabic uses French patterns so
/// digits stay Latin). The Moroccan dirham (MAD) is written "DH".
class Money {
  Money._();

  static const String currencyCode = AppConfig.currency;

  /// Short label for input suffixes: "DH" for the dirham, else the ISO code.
  static String get symbol => currencyCode == 'MAD' ? 'DH' : currencyCode;

  static final Map<String, NumberFormat> _formats = <String, NumberFormat>{};

  static String format(num minorUnits) {
    final locale = L10n.formatLocale;
    if (currencyCode == 'MAD') return dirham(minorUnits, locale);
    final formatter = _formats.putIfAbsent(
      locale,
      () => NumberFormat.simpleCurrency(locale: locale, name: currencyCode),
    );
    return formatter.format(minorUnits / 100);
  }

  /// "1 200 DH" (whole amounts) or "1 200,50 DH": the dirham is written "DH",
  /// after the number, in every language.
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

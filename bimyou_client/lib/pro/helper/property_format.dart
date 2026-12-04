import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../l10n/l10n.dart';
import '../models/property.dart';

/// Display helpers for real-estate listings. Amounts come from the API in
/// minor units and are shown in the currency the API reports for the listing,
/// without decimals.
class PropertyFormat {
  PropertyFormat._();

  // Bidi isolates keep the amount's own order inside Arabic text.
  static final String _isolateStart = String.fromCharCode(0x2066);
  static final String _isolateEnd = String.fromCharCode(0x2069);

  /// "1 200 000 DH" for [minorUnits] in [currency].
  static String amount(int minorUnits, String currency) {
    final code = currency.isEmpty ? 'MAD' : currency;
    String text;
    if (code.toUpperCase() == 'MAD') {
      text =
          '${NumberFormat.decimalPatternDigits(locale: L10n.formatLocale, decimalDigits: 0).format(minorUnits / 100)} DH';
      return '$_isolateStart$text$_isolateEnd';
    }
    try {
      text = NumberFormat.simpleCurrency(
        locale: L10n.formatLocale,
        name: code,
        decimalDigits: 0,
      ).format(minorUnits / 100);
    } catch (_) {
      text = '${(minorUnits / 100).round()} $code';
    }
    return '$_isolateStart$text$_isolateEnd';
  }

  /// Price of a listing; rentals get the "/ month" suffix.
  static String price(Property property) {
    final value = amount(property.price, property.currency);
    if (!property.isRent) return value;
    return L10n.tr('properties.price.perMonth', {'price': value});
  }

  static String area(int squareMetres) {
    return L10n.tr('properties.area', {'n': squareMetres});
  }

  /// "12 Oct 2026 · 14:30" in the language of the app.
  static String dateTime(BuildContext context, DateTime value) {
    final loc = MaterialLocalizations.of(context);
    return '${loc.formatMediumDate(value)} · '
        '${loc.formatTimeOfDay(TimeOfDay.fromDateTime(value))}';
  }
}

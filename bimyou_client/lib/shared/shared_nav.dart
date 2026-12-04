import 'package:flutter/widgets.dart';

/// How the shared screens open the screens that belong to one side of the app
/// (a professional's page, a listing's page). The client side passes its own
/// screens; the shared screens never import them.
class SharedNav {
  const SharedNav({required this.openProfessional, required this.openProperty});

  final void Function(BuildContext context, int userId) openProfessional;
  final void Function(BuildContext context, int propertyId) openProperty;
}

/// Money in minor units (centimes) as "1 250 000 DH", or "55,50 DH" when the
/// amount has centimes (a commission or a half dirham is never rounded away).
String sharedMoney(num minor, String? currency) {
  final rounded = minor.round();
  final whole = (rounded.abs() ~/ 100);
  final cents = rounded.abs() % 100;
  final digits = whole.toString();
  final out = StringBuffer();
  for (var i = 0; i < digits.length; i++) {
    final left = digits.length - i;
    out.write(digits[i]);
    if (left > 1 && left % 3 == 1) out.write('\u00A0');
  }
  if (cents != 0) out.write(',${cents.toString().padLeft(2, '0')}');
  final code = (currency ?? '').toUpperCase();
  final unit = code == 'MAD' || code.isEmpty ? 'DH' : code;
  return '${rounded < 0 ? '-' : ''}$out $unit';
}

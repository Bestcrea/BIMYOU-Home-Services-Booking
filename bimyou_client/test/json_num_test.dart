import 'package:bimyou_client/helper/json_num.dart';
import 'package:bimyou_client/pro/models/tradesperson_profile.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  test('asDouble reads numbers and decimal strings, ignores the rest', () {
    expect(asDouble(4), 4.0);
    expect(asDouble(4.5), 4.5);
    expect(asDouble('4.50'), 4.5);
    expect(asDouble(' 33.5731104 '), 33.5731104);
    expect(asDouble(null), isNull);
    expect(asDouble('abc'), isNull);
  });

  test('a profile with decimal-string rating and position still parses', () {
    final profile = TradespersonProfile.fromJson({
      'id': 1,
      'verification_status': 'approved',
      'rating_avg': '4.50',
      'lat': '33.5731104',
      'lng': '-7.5898434',
    });
    expect(profile.ratingAvg, 4.5);
    expect(profile.lat, 33.5731104);
    expect(profile.lng, -7.5898434);
  });
}

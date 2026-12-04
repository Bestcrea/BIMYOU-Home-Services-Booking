import 'package:bimyou_client/app/app_mode.dart';
import 'package:bimyou_client/app/countries.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  group('PhoneNumbers.compose', () {
    test('drops the national leading zero and separators', () {
      expect(
        PhoneNumbers.compose(Countries.morocco, '06 12-34 56 78'),
        '+212612345678',
      );
    });

    test('keeps a number typed in international form', () {
      expect(
        PhoneNumbers.compose(Countries.morocco, '+212 612345678'),
        '+212612345678',
      );
      expect(
        PhoneNumbers.compose(Countries.morocco, '00212612345678'),
        '+212612345678',
      );
    });
  });

  group('PhoneNumbers.check', () {
    test('Moroccan mobile numbers have nine digits starting with 5, 6 or 7', () {
      expect(PhoneNumbers.check(Countries.morocco, '0612345678'), isNull);
      expect(PhoneNumbers.check(Countries.morocco, '712345678'), isNull);
      expect(PhoneNumbers.check(Countries.morocco, '0412345678'), 'invalid');
      expect(PhoneNumbers.check(Countries.morocco, '06123'), 'invalid');
      expect(PhoneNumbers.check(Countries.morocco, ''), 'empty');
    });

    test('other countries accept 6 to 12 digits', () {
      final france = Countries.all.firstWhere((c) => c.iso == 'FR');
      expect(PhoneNumbers.check(france, '0612345678'), isNull);
      expect(PhoneNumbers.check(france, '123'), 'invalid');
    });
  });

  group('Country', () {
    test('builds the flag from the ISO code', () {
      expect(Countries.morocco.flag, '🇲🇦');
    });

    test('is found by name in any language, ISO code or dial code', () {
      expect(Countries.morocco.matches('maroc'), isTrue);
      expect(Countries.morocco.matches('Morocco'), isTrue);
      expect(Countries.morocco.matches('المغرب'), isTrue);
      expect(Countries.morocco.matches('+212'), isTrue);
      expect(Countries.morocco.matches('ma'), isTrue);
      expect(Countries.morocco.matches('japon'), isFalse);
    });

    test('finds the country of an international number', () {
      expect(Countries.fromInternational('+212612345678')?.iso, 'MA');
      expect(Countries.fromInternational('+33612345678')?.iso, 'FR');
    });
  });

  test('accounts go to the side that matches their role', () {
    expect(AppModeController.modeForRole('tradesperson'), AppMode.pro);
    expect(AppModeController.modeForRole('client'), AppMode.client);
    expect(AppModeController.modeForRole('admin'), AppMode.client);
  });
}

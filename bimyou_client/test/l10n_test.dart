import 'package:bimyou_client/l10n/l10n.dart';
import 'package:bimyou_client/l10n/strings.dart';
import 'package:flutter_test/flutter_test.dart';

Set<String> _placeholders(String text) =>
    RegExp(r'\{(\w+)\}').allMatches(text).map((m) => m.group(1)!).toSet();

void main() {
  setUp(() => L10n.code = 'en');

  test(
    'every key has a non-empty ar, fr and en text with the same placeholders',
    () {
      expect(strings, isNotEmpty);
      strings.forEach((key, texts) {
        expect(texts.keys.toSet(), {
          'ar',
          'fr',
          'en',
        }, reason: '$key must have exactly ar, fr and en');
        for (final entry in texts.entries) {
          expect(entry.value.trim(), isNotEmpty, reason: '$key/${entry.key}');
        }
        expect(
          _placeholders(texts['ar']!),
          _placeholders(texts['en']!),
          reason: '$key: ar placeholders differ from en',
        );
        expect(
          _placeholders(texts['fr']!),
          _placeholders(texts['en']!),
          reason: '$key: fr placeholders differ from en',
        );
      });
    },
  );

  test('tr looks up the current language, then English, then the key', () {
    L10n.code = 'fr';
    expect(L10n.tr('common.cancel'), 'Annuler');
    L10n.code = 'ar';
    expect(L10n.tr('common.cancel'), 'إلغاء');
    L10n.code = 'xx';
    expect(L10n.tr('common.cancel'), 'Cancel');
    expect(L10n.tr('no.such.key'), 'no.such.key');
  });

  test('tr replaces {name} placeholders', () {
    L10n.code = 'en';
    expect(
      L10n.tr('validators.password_min', {'n': 8}),
      'Use at least 8 characters.',
    );
  });

  test('Arabic formats numbers with French patterns', () {
    expect(L10n.formatLocaleFor('ar'), 'fr');
    expect(L10n.formatLocaleFor('fr'), 'fr');
    expect(L10n.formatLocaleFor('en'), 'en');
  });
}

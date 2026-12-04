import 'dart:io';

import 'package:bimyou_client/shared/ui/category_glyph.dart';
import 'package:bimyou_client/shared/ui/category_icon_data.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

/// The app draws the same category icons as the website. The website's source
/// of truth is `bimyou-backend/app/Support/CategoryIcon.php`; this test fails
/// if the generated Dart data ever drifts from it (re-run
/// `scripts/gen_category_icons.py`).
void main() {
  final php = File('../bimyou-backend/app/Support/CategoryIcon.php');
  final hasSource = php.existsSync();

  test(
    'icon drawings are identical to the website',
    () {
      final source = php.readAsStringSync();
      final pathRe = RegExp(r"'([a-z]+)' => '([^']+)',");
      final fromPhp = <String, String>{
        for (final m in pathRe.allMatches(
          source.substring(0, source.indexOf('public static function kind')),
        ))
          m.group(1)!: m.group(2)!,
      };
      expect(fromPhp, isNotEmpty);
      expect(kCategoryIconPaths, fromPhp);
    },
    skip: hasSource ? false : 'website source not next to the app',
  );

  test(
    'keyword rules are identical to the website, in the same order',
    () {
      final source = php.readAsStringSync();
      final rulesSrc = source.substring(
        source.indexOf(r'$rules = ['),
        source.indexOf('foreach (\$rules'),
      );
      final ruleRe = RegExp(r"'([a-z]+)' => \[([^\]]*)\]");
      final fromPhp = <(String, List<String>)>[
        for (final m in ruleRe.allMatches(rulesSrc))
          (
            m.group(1)!,
            [
              for (final w in RegExp(r"'([^']+)'").allMatches(m.group(2)!))
                w.group(1)!,
            ],
          ),
      ];
      expect(fromPhp.length, kCategoryIconRules.length);
      for (var i = 0; i < fromPhp.length; i++) {
        expect(kCategoryIconRules[i].$1, fromPhp[i].$1);
        expect(kCategoryIconRules[i].$2, fromPhp[i].$2);
      }
    },
    skip: hasSource ? false : 'website source not next to the app',
  );

  test('categoryIconKind picks the same kind as the website', () {
    expect(categoryIconKind('plumbing'), 'plumbing');
    expect(categoryIconKind('electricity'), 'electricity');
    expect(categoryIconKind('painting-decoration'), 'painting');
    expect(categoryIconKind('cleaning'), 'cleaning');
    expect(categoryIconKind('land-houses-for-sale'), 'realestate');
    expect(categoryIconKind('something-else'), 'generic');
  });

  testWidgets('every icon paints without error', (tester) async {
    for (final kind in kCategoryIconPaths.keys) {
      await tester.pumpWidget(
        Directionality(
          textDirection: TextDirection.ltr,
          child: CategoryGlyph(kind: kind, size: 32, color: Colors.blue),
        ),
      );
    }
    expect(tester.takeException(), isNull);
  });
}

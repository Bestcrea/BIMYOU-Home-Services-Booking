import 'package:bimyou_client/helper/category_icons.dart';
import 'package:bimyou_client/l10n/l10n.dart';
import 'package:bimyou_client/utils/components/step_indicator.dart';
import 'package:bimyou_client/utils/components/trade_art.dart';
import 'package:bimyou_client/utils/components/trade_marquee.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

Widget _host(Widget child, {String language = 'fr'}) => Localizations(
  locale: Locale(language),
  delegates: const [
    DefaultWidgetsLocalizations.delegate,
    DefaultMaterialLocalizations.delegate,
  ],
  child: Directionality(
    textDirection: language == 'ar' ? TextDirection.rtl : TextDirection.ltr,
    child: MediaQuery(
      data: const MediaQueryData(),
      child: Material(child: Center(child: child)),
    ),
  ),
);

void main() {
  group('tradeKindFor', () {
    test('maps each trade slug to its own illustration', () {
      expect(tradeKindFor('painting-decoration'), TradeKind.painting);
      expect(tradeKindFor('carpentry'), TradeKind.carpentry);
      expect(tradeKindFor('ironwork-welding'), TradeKind.ironwork);
      expect(tradeKindFor('aluminium-glass'), TradeKind.aluminium);
      expect(tradeKindFor('plumbing'), TradeKind.plumbing);
      expect(tradeKindFor('electricity'), TradeKind.electricity);
      expect(tradeKindFor('cleaning'), TradeKind.cleaning);
      expect(tradeKindFor('plastering-ceilings'), TradeKind.plastering);
      expect(tradeKindFor('construction'), TradeKind.construction);
      expect(tradeKindFor('land-houses-for-sale'), TradeKind.realEstate);
    });

    test('catering has no dedicated illustration or icon any more', () {
      expect(tradeKindFor('catering-food'), TradeKind.generic);
      expect(categoryIconFor('catering-food'), isNot(Icons.restaurant_outlined));
    });
  });

  testWidgets('every illustration paints without error, animated or frozen', (
    tester,
  ) async {
    for (final kind in TradeKind.values) {
      await tester.pumpWidget(_host(TradeArt(kind: kind, size: 80)));
      await tester.pump(const Duration(milliseconds: 700));
      await tester.pumpWidget(
        _host(TradeArt(kind: kind, size: 80, animate: false)),
      );
      await tester.pump();
    }
    expect(tester.takeException(), isNull);
  });

  testWidgets('the marquee builds in LTR and RTL', (tester) async {
    for (final lang in ['fr', 'ar']) {
      await tester.pumpWidget(
        _host(const SizedBox(width: 320, child: TradeMarquee()), language: lang),
      );
      await tester.pump(const Duration(seconds: 1));
    }
    expect(tester.takeException(), isNull);
  });

  testWidgets('step indicator shows the three steps', (tester) async {
    await tester.pumpWidget(
      _host(
        const SizedBox(
          width: 320,
          child: StepIndicator(step: 1, labels: ['Vous', 'Adresse', 'Sécurité']),
        ),
      ),
    );
    expect(find.text('Vous'), findsOneWidget);
    expect(find.text('Sécurité'), findsOneWidget);
    expect(find.text('2'), findsOneWidget);
    expect(find.byIcon(Icons.check), findsOneWidget);
    expect(L10n.tr('auth.register.step_progress', {'n': 2, 'total': 3}),
        isNotEmpty);
  });
}

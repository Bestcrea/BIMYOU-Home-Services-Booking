import 'package:bimyou_client/l10n/l10n.dart';
import 'package:bimyou_client/utils/components/consent_checkbox.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

Widget _host(
  String language,
  GlobalKey<FormState> formKey, {
  Uri? privacy,
  Uri? terms,
  bool enabled = true,
}) {
  final rtl = language == 'ar';
  // Directionality goes INSIDE Localizations: DefaultWidgetsLocalizations is
  // always left-to-right and would otherwise override it, even for Arabic.
  return Localizations(
    locale: Locale(language),
    delegates: const [
      DefaultWidgetsLocalizations.delegate,
      DefaultMaterialLocalizations.delegate,
    ],
    child: Directionality(
      textDirection: rtl ? TextDirection.rtl : TextDirection.ltr,
      child: Builder(
        builder: (context) => Material(
          child: Form(
            key: formKey,
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: ConsentCheckbox(
                privacyUri: privacy,
                termsUri: terms,
                enabled: enabled,
                errorText: context.tr('auth.register.consent_required'),
              ),
            ),
          ),
        ),
      ),
    ),
  );
}

String _plainText(WidgetTester tester) {
  final rich = tester.widget<RichText>(find.byType(RichText).last);
  return rich.text.toPlainText();
}

void main() {
  final privacy = Uri.parse('https://bimyou.ma/privacy');
  final terms = Uri.parse('https://bimyou.ma/terms');

  testWidgets('validation fails while the box is not ticked, passes after', (
    tester,
  ) async {
    final formKey = GlobalKey<FormState>();
    await tester.pumpWidget(_host('en', formKey, privacy: privacy, terms: terms));

    expect(formKey.currentState!.validate(), isFalse);
    await tester.pump();
    expect(
      find.text('You must accept the processing of your personal data to continue.'),
      findsOneWidget,
    );

    await tester.tap(find.byType(Checkbox));
    await tester.pump();
    expect(formKey.currentState!.validate(), isTrue);
    await tester.pump();
    expect(find.textContaining('You must accept'), findsNothing);

    await tester.tap(find.byType(Checkbox));
    await tester.pump();
    expect(formKey.currentState!.validate(), isFalse);
  });

  testWidgets('the sentence is translated and keeps both links in ar, fr, en', (
    tester,
  ) async {
    const expected = {
      'en': ['privacy policy', 'terms of service', 'personal data'],
      'fr': [
        'politique de confidentialité',
        'conditions d\'utilisation',
        'données personnelles',
      ],
      'ar': ['سياسة الخصوصية', 'شروط الاستخدام', 'بياناتي الشخصية'],
    };

    for (final entry in expected.entries) {
      final formKey = GlobalKey<FormState>();
      await tester.pumpWidget(
        _host(entry.key, formKey, privacy: privacy, terms: terms),
      );
      final text = _plainText(tester);
      for (final part in entry.value) {
        expect(text, contains(part), reason: '${entry.key}: $part');
      }
      expect(text, isNot(contains('{')), reason: 'no raw placeholder');
    }
  });

  testWidgets('links are tappable spans only when their URL is configured', (
    tester,
  ) async {
    final formKey = GlobalKey<FormState>();
    await tester.pumpWidget(_host('en', formKey, privacy: privacy, terms: terms));
    var linked = 0;
    (tester.widget<RichText>(find.byType(RichText).last).text as TextSpan)
        .visitChildren((span) {
          if (span is TextSpan && span.recognizer != null) linked++;
          return true;
        });
    expect(linked, 2);

    await tester.pumpWidget(_host('en', formKey));
    linked = 0;
    (tester.widget<RichText>(find.byType(RichText).last).text as TextSpan)
        .visitChildren((span) {
          if (span is TextSpan && span.recognizer != null) linked++;
          return true;
        });
    expect(linked, 0);
  });

  testWidgets('Arabic lays the checkbox out on the right (RTL)', (tester) async {
    final formKey = GlobalKey<FormState>();
    await tester.pumpWidget(_host('ar', formKey, privacy: privacy, terms: terms));

    final box = tester.getCenter(find.byType(Checkbox));
    final text = tester.getCenter(find.byType(RichText).last);
    expect(box.dx, greaterThan(text.dx));
  });

  testWidgets('a disabled checkbox cannot be ticked', (tester) async {
    final formKey = GlobalKey<FormState>();
    await tester.pumpWidget(
      _host('fr', formKey, privacy: privacy, terms: terms, enabled: false),
    );
    await tester.tap(find.byType(Checkbox), warnIfMissed: false);
    await tester.pump();
    expect(formKey.currentState!.validate(), isFalse);
  });
}

import 'dart:async';

import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:bimyou_client/helper/providers.dart';
import 'package:bimyou_client/themes/colors.dart';
import 'package:bimyou_client/utils/components/brand_logo.dart';

void main() {
  test('BIMYON brand tokens match the design spec', () {
    expect(AppColors.primary.toARGB32(), 0xFF021F94);
    expect(AppColors.primaryDark.toARGB32(), 0xFF0A1A6B);
    expect(AppColors.gold.toARGB32(), 0xFFC5A059);
    expect(AppColors.navy.toARGB32(), 0xFF0B1F3A);
    expect(AppColors.background.toARGB32(), 0xFFF5F7FC);
    expect(AppColors.surfaceSoft.toARGB32(), 0xFFEEF2FB);
    expect(AppColors.convolvulus.toARGB32(), 0xFFF5F2F3);
  });

  testWidgets('app boots into the splash screen with the BIMYON logo', (
    tester,
  ) async {
    // The splash starts with a connectivity check. Park that platform call
    // forever so the test never sees a MissingPluginException (or a retry timer).
    const connectivityChannel = MethodChannel(
      'dev.fluttercommunity.plus/connectivity',
    );
    tester.binding.defaultBinaryMessenger.setMockMethodCallHandler(
      connectivityChannel,
      (call) => Completer<Object?>().future,
    );
    addTearDown(
      () => tester.binding.defaultBinaryMessenger.setMockMethodCallHandler(
        connectivityChannel,
        null,
      ),
    );

    await tester.pumpWidget(const BimyouClientApp());
    // Pump with an explicit zero duration (not a bare `pump()`, which never
    // advances the fake test clock) so flutter_animate's zero-duration timer
    // for the logo fade/scale fires and doesn't leak past the test. We still
    // avoid pumpAndSettle: the splash sequence kicks off async platform-
    // channel calls (connectivity, secure storage) that aren't mocked here,
    // and pumpAndSettle would hang waiting for them to settle.
    await tester.pump(Duration.zero);
    expect(find.byType(BrandLogo), findsOneWidget);
  });
}

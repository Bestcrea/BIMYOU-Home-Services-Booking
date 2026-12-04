import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';

import '../../l10n/l10n.dart';
import '../../themes/spacing.dart';

/// Shown instead of the app when a release build was produced without a valid
/// API_BASE_URL. It is a build-time mistake, never something end users see.
///
/// [messageKey] is a translation key (see `ApiUrls.configErrorKey`); the
/// language follows the device (Arabic if the device language is unsupported).
class ConfigErrorApp extends StatelessWidget {
  const ConfigErrorApp({super.key, required this.messageKey});

  final String messageKey;

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      debugShowCheckedModeBanner: false,
      supportedLocales: L10n.supportedLocales,
      localizationsDelegates: const [
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],
      home: Builder(
        builder: (context) => Scaffold(
          body: SafeArea(
            child: Center(
              child: Padding(
                padding: const EdgeInsets.all(AppSpacing.xl),
                child: Text(
                  context.tr(messageKey),
                  textAlign: TextAlign.center,
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}

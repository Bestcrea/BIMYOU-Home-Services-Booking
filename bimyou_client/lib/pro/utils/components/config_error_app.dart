import 'package:flutter/material.dart';

import '../../l10n/l10n.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';

/// Shown instead of the app when a release build was produced without a valid
/// API_BASE_URL. It is a build-time mistake, never something end users see:
/// the heading is translated, the technical [message] is shown as is.
class ConfigErrorApp extends StatelessWidget {
  const ConfigErrorApp({super.key, required this.message});

  final String message;

  @override
  Widget build(BuildContext context) {
    final locale = Locale(L10n.code);
    return MaterialApp(
      debugShowCheckedModeBanner: false,
      theme: AppTheme.forLocale(locale),
      locale: locale,
      supportedLocales: L10n.supportedLocales,
      localizationsDelegates: L10n.delegates,
      home: Scaffold(
        body: SafeArea(
          child: Center(
            child: Padding(
              padding: const EdgeInsets.all(AppSpacing.xl),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Text(
                    L10n.tr('errors.config.title'),
                    textAlign: TextAlign.center,
                    style: const TextStyle(
                      fontSize: 18,
                      fontWeight: FontWeight.w700,
                    ),
                  ),
                  const SizedBox(height: AppSpacing.md),
                  Text(
                    message,
                    textAlign: TextAlign.center,
                    textDirection: TextDirection.ltr,
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

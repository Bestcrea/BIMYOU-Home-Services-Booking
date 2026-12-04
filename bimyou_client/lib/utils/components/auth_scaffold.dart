import 'package:flutter/material.dart';

import '../../shared/ui/auth_layout.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import 'language_switcher.dart';

/// Layout of the client's sign-in screens (login, password recovery, code
/// confirmation): logo and language switch on top, an optional big headline
/// ([title] / [subtitle]) and the form in a floating white card ([child]),
/// with an optional [footer] below it. The page layout itself is shared with
/// the professional space (`AuthPageLayout`).
///
/// With [showBack] a round back button is shown before the logo (the screens
/// pushed on top of the login need it). [logoSize] is kept for the existing
/// callers and ignored: the logo always has the same size.
class AuthScaffold extends StatelessWidget {
  const AuthScaffold({
    super.key,
    required this.child,
    this.footer,
    this.showBack = false,
    this.logoSize = 170,
    this.title,
    this.subtitle,
  });

  /// Content of the white card.
  final Widget child;

  /// Optional widget below the card.
  final Widget? footer;

  /// Show a back button at the start of the header.
  final bool showBack;

  /// Ignored (kept so existing screens keep compiling).
  final double logoSize;

  /// Headline above the card.
  final String? title;
  final String? subtitle;

  @override
  Widget build(BuildContext context) {
    return AuthPageLayout(
      languageSwitcher: const LanguageSwitcher(),
      showBack: showBack,
      title: title,
      subtitle: subtitle,
      footer: footer,
      child: child,
    );
  }
}

/// Title + subtitle at the top of an auth card.
class AuthHeading extends StatelessWidget {
  const AuthHeading({super.key, required this.title, this.subtitle});

  final String title;
  final String? subtitle;

  @override
  Widget build(BuildContext context) {
    final sub = subtitle;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Text(
          title,
          textAlign: TextAlign.start,
          style: AppTheme.textStyle(
            context,
            fontSize: 24,
            fontWeight: FontWeight.w800,
            color: AppColors.navy,
          ),
        ),
        if (sub != null) ...[
          const SizedBox(height: AppSpacing.xs),
          Text(
            sub,
            textAlign: TextAlign.start,
            style: AppTheme.textStyle(
              context,
              color: AppColors.textSecondary,
              height: 1.4,
            ),
          ),
        ],
        const SizedBox(height: AppSpacing.xl),
      ],
    );
  }
}

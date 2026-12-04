import 'package:flutter/material.dart';

import '../../../shared/ui/auth_layout.dart';
import 'language_switcher.dart';

/// Layout shared by every sign-in screen of the professional and agent spaces
/// (login, password recovery, code confirmation): logo and language switch on
/// top, the big headline ([title] / [subtitle]) and the form in a floating
/// white card ([child]), with an optional [footer] below it. The page layout
/// itself is shared with the client space (`AuthPageLayout`).
///
/// [headerHeight] and [logoSize] are kept for the existing callers and ignored.
class AuthScaffold extends StatelessWidget {
  const AuthScaffold({
    super.key,
    required this.title,
    required this.child,
    this.subtitle,
    this.footer,
    this.showBack = true,
    this.showLanguageSwitcher = true,
    this.headerHeight = 188,
    this.logoSize = 64,
  });

  final String title;
  final String? subtitle;

  /// The form.
  final Widget child;

  /// Shown under the card (links, notes).
  final Widget? footer;

  final bool showBack;
  final bool showLanguageSwitcher;

  /// Ignored (kept so existing screens keep compiling).
  final double headerHeight;

  /// Ignored (kept so existing screens keep compiling).
  final double logoSize;

  @override
  Widget build(BuildContext context) {
    return AuthPageLayout(
      languageSwitcher: showLanguageSwitcher
          ? const LanguageSwitcher()
          : const SizedBox.shrink(),
      showBack: showBack,
      title: title,
      subtitle: subtitle,
      footer: footer,
      child: child,
    );
  }
}

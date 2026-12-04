import 'package:flutter/material.dart';

/// BIMYON brand tokens — shared with bimyou_provider / web admin.
///
/// Premium, calm look: white screens, deep imperial blue structure, gold
/// accents, navy text. See docs/DESIGN_SPEC.md.
class AppColors {
  AppColors._();

  /// Imperial blue: primary buttons, links, nav bar, selected states.
  static const Color primary = Color(0xFF021F94);

  /// Gradient end of the nav bar / hero panels, pressed state.
  static const Color primaryDark = Color(0xFF0A1A6B);

  /// Accent: active nav item, badges, stars, highlights.
  static const Color gold = Color(0xFFC5A059);

  /// Soft gold chips / tags.
  static const Color goldSoft = Color(0xFFF6EEDB);

  /// Headings and body text.
  static const Color navy = Color(0xFF0B1F3A);

  /// Scaffold background.
  static const Color background = Color(0xFFF5F7FC);

  /// Soft panels, trust strip, input fill.
  static const Color surfaceSoft = Color(0xFFEEF2FB);

  /// Brand neutral (White Convolvulus) — alternate section background.
  static const Color convolvulus = Color(0xFFF5F2F3);

  static const Color success = Color(0xFF1F7A4D);
  static const Color warning = Color(0xFF9C6218);
  static const Color danger = Color(0xFFAC271F);

  /// Light blue tint: selected states, icon badges, soft highlights.
  static const Color blueTint = Color(0xFFE7ECFB);

  /// Soft status backgrounds (badges, banners).
  static const Color successSoft = Color(0xFFE5F4EC);
  static const Color warningSoft = Color(0xFFFBF0DC);
  static const Color dangerSoft = Color(0xFFFBE7E5);

  static const Color white = Color(0xFFFFFFFF);
  static const Color textPrimary = navy;
  static const Color textSecondary = Color(0xFF5E6A82);
  static const Color border = Color(0xFFE4E9F4);

  /// primary -> primaryDark (nav bar, hero panels).
  static const LinearGradient primaryGradient = LinearGradient(
    begin: AlignmentDirectional.topStart,
    end: AlignmentDirectional.bottomEnd,
    colors: [primary, primaryDark],
  );
}

import 'package:flutter/painting.dart';

/// Spacing scale (logical pixels). Use these instead of ad-hoc numbers so
/// every screen keeps the same rhythm.
class AppSpacing {
  AppSpacing._();

  static const double xs = 4;
  static const double sm = 8;
  static const double md = 12;
  static const double lg = 16;
  static const double xl = 24;
  static const double xxl = 32;

  /// Horizontal padding of a full-screen page.
  static const double page = 20;

  /// Height of primary buttons and text fields (also the minimum tap target).
  static const double buttonHeight = 54;
}

/// Corner radii.
class AppRadius {
  AppRadius._();

  static const double sm = 8;
  static const double md = 12;
  static const double lg = 16;
  static const double pill = 999;

  /// Cards and panels.
  static const double card = 20;

  /// Buttons, text fields and chips.
  static const double control = 16;

  /// Floating bottom navigation bar.
  static const double bar = 28;
}

/// Shadows.
class AppShadows {
  AppShadows._();

  /// Soft shadow under cards: 0 8 24 primary @ 8%.
  static const List<BoxShadow> card = [
    BoxShadow(color: Color(0x0F0B1F3A), blurRadius: 20, offset: Offset(0, 6)),
  ];

  /// Stronger shadow for the floating nav bar.
  static const List<BoxShadow> bar = [
    BoxShadow(color: Color(0x1A0B1F3A), blurRadius: 24, offset: Offset(0, -4)),
  ];
}

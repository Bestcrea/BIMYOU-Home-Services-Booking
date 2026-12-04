import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:google_fonts/google_fonts.dart';

import '../l10n/l10n.dart';
import 'colors.dart';
import 'spacing.dart';

/// Single source of truth for the look of the app. Screens should rely on this
/// theme (and AppColors / AppSpacing / AppRadius) instead of styling widgets
/// one by one.
///
/// Typography: Figtree for French/English, Tajawal for Arabic (weights 400,
/// 500 and 700 only — a requested w600 is rendered as w700 in Arabic). Build
/// with `--dart-define=BUNDLED_FONTS=true` to use the files in
/// assets/google_fonts instead of downloading (see its README).
class AppTheme {
  AppTheme._();

  static final Map<bool, ThemeData> _cache = <bool, ThemeData>{};

  /// Latin (Figtree) theme, kept for tests and non-localised screens.
  static ThemeData get light => _cache.putIfAbsent(false, () => _build(false));

  /// Theme for the UI language of [locale] (Tajawal for `ar`, Figtree otherwise).
  static ThemeData forLocale(Locale locale) {
    final arabic = locale.languageCode == 'ar';
    return _cache.putIfAbsent(arabic, () => _build(arabic));
  }

  /// Text style in the app font for the current UI language, with the exact
  /// weight mapped to a file that exists (use this instead of
  /// `TextStyle(fontWeight: ...)` when you need a bold or medium look).
  static TextStyle textStyle(
    BuildContext context, {
    double? fontSize,
    FontWeight fontWeight = FontWeight.w400,
    Color? color,
    double? height,
  }) {
    return _font(
      context.isArabic,
      fontSize: fontSize,
      fontWeight: fontWeight,
      color: color,
      height: height,
    );
  }

  static FontWeight _arabicWeight(FontWeight weight) {
    if (weight.value >= 600) return FontWeight.w700;
    if (weight.value >= 500) return FontWeight.w500;
    return FontWeight.w400;
  }

  static TextStyle _font(
    bool arabic, {
    double? fontSize,
    FontWeight fontWeight = FontWeight.w400,
    Color? color,
    double? height,
  }) {
    if (arabic) {
      return GoogleFonts.tajawal(
        fontSize: fontSize,
        fontWeight: _arabicWeight(fontWeight),
        color: color,
        height: height,
      );
    }
    return GoogleFonts.figtree(
      fontSize: fontSize,
      fontWeight: fontWeight,
      color: color,
      height: height,
    );
  }

  static ThemeData _build(bool arabic) {
    final base = ThemeData(
      useMaterial3: true,
      brightness: Brightness.light,
      colorScheme: ColorScheme.fromSeed(
        seedColor: AppColors.primary,
        primary: AppColors.primary,
        onPrimary: AppColors.white,
        secondary: AppColors.gold,
        surface: AppColors.white,
        onSurface: AppColors.navy,
        error: AppColors.danger,
        brightness: Brightness.light,
      ).copyWith(surfaceTint: Colors.transparent, outline: AppColors.border),
      scaffoldBackgroundColor: AppColors.background,
    );

    final textTheme =
        (arabic
                ? GoogleFonts.tajawalTextTheme(base.textTheme)
                : GoogleFonts.figtreeTextTheme(base.textTheme))
            .apply(
              bodyColor: AppColors.textPrimary,
              displayColor: AppColors.textPrimary,
            );

    final controlShape = RoundedRectangleBorder(
      borderRadius: BorderRadius.circular(AppRadius.control),
    );
    const buttonSize = Size.fromHeight(AppSpacing.buttonHeight);
    final buttonText = _font(arabic, fontSize: 16, fontWeight: FontWeight.w700);

    OutlineInputBorder fieldBorder(Color color, [double width = 1]) =>
        OutlineInputBorder(
          borderRadius: BorderRadius.circular(AppRadius.control),
          borderSide: BorderSide(color: color, width: width),
        );

    return base.copyWith(
      textTheme: textTheme,
      primaryTextTheme: textTheme,
      appBarTheme: AppBarTheme(
        backgroundColor: AppColors.background,
        foregroundColor: AppColors.navy,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        scrolledUnderElevation: 0,
        centerTitle: false,
        titleSpacing: AppSpacing.sm,
        iconTheme: const IconThemeData(color: AppColors.navy),
        titleTextStyle: _font(
          arabic,
          fontSize: 21,
          fontWeight: FontWeight.w800,
          color: AppColors.navy,
        ),
        // Dark status-bar icons on the white app bar.
        systemOverlayStyle: SystemUiOverlayStyle.dark.copyWith(
          statusBarColor: Colors.transparent,
        ),
      ),
      elevatedButtonTheme: ElevatedButtonThemeData(
        style: ElevatedButton.styleFrom(
          backgroundColor: AppColors.primary,
          foregroundColor: AppColors.white,
          disabledBackgroundColor: AppColors.primary.withValues(alpha: 0.45),
          disabledForegroundColor: AppColors.white,
          overlayColor: AppColors.primaryDark.withValues(alpha: 0.3),
          elevation: 0,
          minimumSize: buttonSize,
          shape: controlShape,
          textStyle: buttonText,
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: AppColors.primary,
          minimumSize: buttonSize,
          shape: controlShape,
          side: const BorderSide(color: AppColors.primary),
          textStyle: buttonText,
        ),
      ),
      textButtonTheme: TextButtonThemeData(
        style: TextButton.styleFrom(
          foregroundColor: AppColors.primary,
          minimumSize: const Size(48, 48),
          shape: controlShape,
          textStyle: _font(arabic, fontWeight: FontWeight.w600),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: AppColors.white,
        contentPadding: const EdgeInsets.symmetric(
          horizontal: AppSpacing.lg,
          vertical: AppSpacing.md,
        ),
        labelStyle: const TextStyle(color: AppColors.textSecondary),
        floatingLabelStyle: const TextStyle(color: AppColors.primary),
        hintStyle: const TextStyle(color: AppColors.textSecondary),
        border: fieldBorder(AppColors.border),
        enabledBorder: fieldBorder(AppColors.border),
        disabledBorder: fieldBorder(AppColors.border),
        focusedBorder: fieldBorder(AppColors.primary, 1.5),
        errorBorder: fieldBorder(AppColors.danger),
        focusedErrorBorder: fieldBorder(AppColors.danger, 1.5),
      ),
      chipTheme: ChipThemeData(
        backgroundColor: AppColors.white,
        selectedColor: AppColors.blueTint,
        disabledColor: AppColors.surfaceSoft,
        checkmarkColor: AppColors.primary,
        side: const BorderSide(color: AppColors.border),
        shape: const StadiumBorder(),
        labelStyle: _font(
          arabic,
          fontSize: 14,
          fontWeight: FontWeight.w500,
          color: AppColors.navy,
        ),
        secondaryLabelStyle: _font(
          arabic,
          fontSize: 14,
          fontWeight: FontWeight.w500,
          color: AppColors.navy,
        ),
        padding: const EdgeInsets.symmetric(horizontal: AppSpacing.xs),
      ),
      cardTheme: CardThemeData(
        color: AppColors.white,
        elevation: 0,
        margin: EdgeInsets.zero,
        surfaceTintColor: Colors.transparent,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(AppRadius.card),
          side: const BorderSide(color: AppColors.border),
        ),
      ),
      dialogTheme: DialogThemeData(
        backgroundColor: AppColors.white,
        surfaceTintColor: Colors.transparent,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(AppRadius.card),
        ),
      ),
      bottomSheetTheme: const BottomSheetThemeData(
        backgroundColor: AppColors.white,
        surfaceTintColor: Colors.transparent,
        showDragHandle: true,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.vertical(
            top: Radius.circular(AppRadius.card),
          ),
        ),
      ),
      snackBarTheme: SnackBarThemeData(
        behavior: SnackBarBehavior.floating,
        backgroundColor: AppColors.navy,
        contentTextStyle: _font(arabic, fontSize: 14, color: AppColors.white),
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(AppRadius.control),
        ),
      ),
      listTileTheme: const ListTileThemeData(iconColor: AppColors.navy),
      progressIndicatorTheme: const ProgressIndicatorThemeData(
        color: AppColors.primary,
      ),
      dividerTheme: const DividerThemeData(color: AppColors.border, space: 1),
    );
  }
}

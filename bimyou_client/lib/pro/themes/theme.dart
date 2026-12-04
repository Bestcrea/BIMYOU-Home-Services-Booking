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
/// Fonts: Figtree for French/English, Tajawal for Arabic. Tajawal only ships
/// weights 400, 500 and 700, so a "semi-bold" must be requested through
/// [AppTheme.semiBold], which gives w700 for Arabic and w600 otherwise.
class AppTheme {
  AppTheme._();

  /// Theme for the language currently applied (see LocaleController).
  static ThemeData get light => forLocale(Locale(L10n.code));

  /// The semi-bold weight that exists in the font of the current language
  /// (Tajawal has no w600).
  static FontWeight semiBold(BuildContext context) =>
      Localizations.localeOf(context).languageCode == 'ar'
      ? FontWeight.w700
      : FontWeight.w600;

  /// Text style in the app font for the current UI language, with the exact
  /// weight mapped to a bundled file (mirror of the client `AppTheme`).
  static TextStyle textStyle(
    BuildContext context, {
    double? fontSize,
    FontWeight fontWeight = FontWeight.w400,
    Color? color,
    double? height,
  }) {
    if (Localizations.localeOf(context).languageCode == 'ar') {
      final weight = fontWeight.value >= 600
          ? FontWeight.w700
          : (fontWeight.value >= 500 ? FontWeight.w500 : FontWeight.w400);
      return GoogleFonts.tajawal(
        fontSize: fontSize,
        fontWeight: weight,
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

  static ThemeData forLocale(Locale locale) {
    final arabic = locale.languageCode == 'ar';
    final semi = FontWeight.w700;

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
      ).copyWith(surfaceTint: Colors.transparent),
      scaffoldBackgroundColor: AppColors.background,
    );

    final controlShape = RoundedRectangleBorder(
      borderRadius: BorderRadius.circular(AppRadius.control),
    );
    const buttonSize = Size.fromHeight(AppSpacing.buttonHeight);
    // Resolves the exact font file (Tajawal / Figtree) for a weight; a plain
    // TextStyle would fall back to the system font inside buttons.
    // Tajawal only ships 400 / 500 / 700 (bundled), so any heavier or
    // semi-bold request is mapped to the nearest bundled weight.
    FontWeight? arabicWeight(FontWeight? w) {
      if (w == null) return null;
      if (w.value >= 600) return FontWeight.w700;
      if (w.value >= 500) return FontWeight.w500;
      return FontWeight.w400;
    }

    TextStyle font(TextStyle style) => arabic
        ? GoogleFonts.tajawal(
            textStyle: style.copyWith(fontWeight: arabicWeight(style.fontWeight)),
          )
        : GoogleFonts.figtree(textStyle: style);
    final buttonText = font(TextStyle(fontWeight: semi, fontSize: 16));

    OutlineInputBorder fieldBorder(Color color, [double width = 1]) =>
        OutlineInputBorder(
          borderRadius: BorderRadius.circular(AppRadius.control),
          borderSide: BorderSide(color: color, width: width),
        );

    final textTheme =
        (arabic
                ? GoogleFonts.tajawalTextTheme(base.textTheme)
                : GoogleFonts.figtreeTextTheme(base.textTheme))
            .apply(
              bodyColor: AppColors.textPrimary,
              displayColor: AppColors.textPrimary,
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
        titleTextStyle: font(
          const TextStyle(
            color: AppColors.navy,
            fontWeight: FontWeight.w800,
            fontSize: 21,
          ),
        ),
        iconTheme: const IconThemeData(color: AppColors.navy),
        // Dark status-bar icons on the white app bar.
        systemOverlayStyle: SystemUiOverlayStyle.dark,
      ),
      elevatedButtonTheme: ElevatedButtonThemeData(
        style: ElevatedButton.styleFrom(
          backgroundColor: AppColors.primary,
          foregroundColor: AppColors.white,
          disabledBackgroundColor: AppColors.primary.withValues(alpha: 0.45),
          disabledForegroundColor: AppColors.white,
          elevation: 0,
          minimumSize: buttonSize,
          shape: controlShape,
          textStyle: buttonText,
        ),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: AppColors.primary,
          foregroundColor: AppColors.white,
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
          textStyle: font(TextStyle(fontWeight: semi)),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: AppColors.white,
        contentPadding: const EdgeInsets.symmetric(
          horizontal: AppSpacing.lg,
          vertical: AppSpacing.md + 2,
        ),
        hintStyle: const TextStyle(color: AppColors.textSecondary),
        labelStyle: const TextStyle(color: AppColors.textSecondary),
        prefixIconColor: AppColors.textSecondary,
        suffixIconColor: AppColors.textSecondary,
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
        checkmarkColor: AppColors.primary,
        side: const BorderSide(color: AppColors.border),
        shape: const StadiumBorder(),
        labelStyle: font(
          const TextStyle(color: AppColors.navy, fontWeight: FontWeight.w500),
        ),
      ),
      cardTheme: CardThemeData(
        color: AppColors.white,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        margin: EdgeInsets.zero,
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
            top: Radius.circular(AppRadius.bar),
          ),
        ),
      ),
      snackBarTheme: SnackBarThemeData(
        behavior: SnackBarBehavior.floating,
        backgroundColor: AppColors.navy,
        contentTextStyle: const TextStyle(color: AppColors.white),
        shape: controlShape,
      ),
      badgeTheme: const BadgeThemeData(
        backgroundColor: AppColors.gold,
        textColor: AppColors.white,
      ),
      progressIndicatorTheme: const ProgressIndicatorThemeData(
        color: AppColors.primary,
      ),
      dividerTheme: const DividerThemeData(color: AppColors.border, space: 1),
    );
  }
}

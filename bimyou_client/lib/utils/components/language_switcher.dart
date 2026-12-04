import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../helper/extension/context_extension.dart';
import '../../l10n/l10n.dart';
import '../../l10n/locale_controller.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';

/// Language switcher.
///
/// * `compact: true` (default): three small pills (ع | FR | EN) for the login
///   and register screens; tapping one switches the language immediately.
/// * `compact: false`: a single pill showing the current language that opens
///   the bottom-sheet picker ([showLanguageSheet]).
///
/// Needs a [LocaleController] above it (provided by the app root).
class LanguageSwitcher extends StatelessWidget {
  const LanguageSwitcher({super.key, this.compact = true});

  final bool compact;

  /// Short label of a language code for the compact pills.
  static String shortLabel(String code) {
    switch (code) {
      case 'ar':
        return 'ع';
      case 'fr':
        return 'FR';
      default:
        return 'EN';
    }
  }

  @override
  Widget build(BuildContext context) {
    final current = context.languageCode;

    if (!compact) {
      return Semantics(
        button: true,
        label: context.tr('common.language'),
        child: InkWell(
          onTap: () => showLanguageSheet(context),
          borderRadius: BorderRadius.circular(AppRadius.pill),
          child: Container(
            padding: const EdgeInsets.symmetric(
              horizontal: AppSpacing.md,
              vertical: AppSpacing.sm,
            ),
            decoration: BoxDecoration(
              color: AppColors.surfaceSoft,
              borderRadius: BorderRadius.circular(AppRadius.pill),
            ),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                const Icon(Icons.language, size: 18, color: AppColors.primary),
                const SizedBox(width: 6),
                Text(
                  L10n.nativeName(current),
                  style: AppTheme.textStyle(
                    context,
                    fontSize: 13,
                    fontWeight: FontWeight.w500,
                    color: AppColors.navy,
                  ),
                ),
                const Icon(
                  Icons.expand_more,
                  size: 18,
                  color: AppColors.textSecondary,
                ),
              ],
            ),
          ),
        ),
      );
    }

    return Container(
      padding: const EdgeInsets.all(3),
      decoration: BoxDecoration(
        color: AppColors.surfaceSoft,
        borderRadius: BorderRadius.circular(AppRadius.pill),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          for (final code in L10n.supportedCodes)
            _Pill(
              code: code,
              selected: code == current,
              onTap: () => context.read<LocaleController>().setLanguage(code),
            ),
        ],
      ),
    );
  }
}

class _Pill extends StatelessWidget {
  const _Pill({
    required this.code,
    required this.selected,
    required this.onTap,
  });

  final String code;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      button: true,
      selected: selected,
      label: L10n.nativeName(code),
      excludeSemantics: true,
      onTap: onTap,
      child: Material(
        color: selected ? AppColors.primary : Colors.transparent,
        shape: const StadiumBorder(),
        child: InkWell(
          onTap: onTap,
          customBorder: const StadiumBorder(),
          child: Container(
            constraints: const BoxConstraints(minWidth: 44, minHeight: 36),
            alignment: Alignment.center,
            padding: const EdgeInsets.symmetric(horizontal: AppSpacing.md),
            child: Text(
              LanguageSwitcher.shortLabel(code),
              style: AppTheme.textStyle(
                context,
                fontSize: 13,
                fontWeight: FontWeight.w700,
                color: selected ? AppColors.white : AppColors.navy,
              ),
            ),
          ),
        ),
      ),
    );
  }
}

/// Opens the language picker (bottom sheet listing the three languages in
/// their own script). Used by the profile/menu "Language" row.
Future<void> showLanguageSheet(BuildContext context) {
  return showModalBottomSheet<void>(
    context: context,
    builder: (_) => const _LanguageSheet(),
  );
}

class _LanguageSheet extends StatelessWidget {
  const _LanguageSheet();

  @override
  Widget build(BuildContext context) {
    final current = context.languageCode;

    return SafeArea(
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.symmetric(
              horizontal: AppSpacing.page,
              vertical: AppSpacing.sm,
            ),
            child: Text(
              context.tr('common.language.choose'),
              style: AppTheme.textStyle(
                context,
                fontSize: 18,
                fontWeight: FontWeight.w700,
                color: AppColors.navy,
              ),
            ),
          ),
          for (final code in L10n.supportedCodes)
            ListTile(
              contentPadding: const EdgeInsets.symmetric(
                horizontal: AppSpacing.page,
              ),
              title: Text(L10n.nativeName(code)),
              selected: code == current,
              selectedColor: AppColors.primary,
              trailing: code == current
                  ? const Icon(Icons.check_circle, color: AppColors.primary)
                  : null,
              onTap: () {
                context.read<LocaleController>().setLanguage(code);
                context.popOnce();
              },
            ),
          const SizedBox(height: AppSpacing.sm),
        ],
      ),
    );
  }
}

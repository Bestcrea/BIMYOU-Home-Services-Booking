import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../l10n/l10n.dart';
import '../../l10n/locale_controller.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../../../shared/ui/ui_kit.dart';

/// Opens the language picker (bottom sheet with Arabic, French and English,
/// each written in its own script). Needs a LocaleController above [context].
Future<void> showLanguagePicker(BuildContext context) {
  final controller = context.read<LocaleController>();
  return showModalBottomSheet<void>(
    context: context,
    builder: (sheetContext) => _LanguageSheet(
      selected: controller.code,
      onSelected: (code) {
        Navigator.of(sheetContext).pop();
        controller.setLanguage(code);
      },
    ),
  );
}

/// Language control. [compact] is a small pill (globe + current language) for
/// the sign-in and registration screens; otherwise it is a "Language" menu row
/// (title + current language) for the profile/menu screen. Both open the same
/// bottom-sheet picker.
class LanguageSwitcher extends StatelessWidget {
  const LanguageSwitcher({super.key, this.compact = true});

  final bool compact;

  @override
  Widget build(BuildContext context) {
    final current = L10n.languageNames[context.watch<LocaleController>().code];
    final title = context.tr('common.language.title');

    if (!compact) {
      return UiMenuTile(
        icon: Icons.language,
        label: title,
        onTap: () => showLanguagePicker(context),
        trailing: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(
              current ?? '',
              style: const TextStyle(color: AppColors.textSecondary),
            ),
            const SizedBox(width: AppSpacing.xs),
            const Icon(Icons.chevron_right, color: AppColors.textSecondary),
          ],
        ),
      );
    }

    return Semantics(
      button: true,
      label: title,
      child: Material(
        color: AppColors.surfaceSoft,
        shape: const StadiumBorder(side: BorderSide(color: AppColors.border)),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: () => showLanguagePicker(context),
          child: ConstrainedBox(
            constraints: const BoxConstraints(minHeight: 40),
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: AppSpacing.md),
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const Icon(
                    Icons.language,
                    size: 18,
                    color: AppColors.primary,
                  ),
                  const SizedBox(width: AppSpacing.xs + 2),
                  Text(
                    current ?? '',
                    style: TextStyle(
                      color: AppColors.navy,
                      fontSize: 13,
                      fontWeight: AppTheme.semiBold(context),
                    ),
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

class _LanguageSheet extends StatelessWidget {
  const _LanguageSheet({required this.selected, required this.onSelected});

  final String selected;
  final ValueChanged<String> onSelected;

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      child: Padding(
        padding: const EdgeInsetsDirectional.fromSTEB(
          AppSpacing.page,
          0,
          AppSpacing.page,
          AppSpacing.lg,
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Semantics(
              header: true,
              child: Text(
                context.tr('common.language.choose'),
                style: Theme.of(
                  context,
                ).textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w700),
              ),
            ),
            const SizedBox(height: AppSpacing.sm),
            for (final code in L10n.supportedCodes)
              ListTile(
                contentPadding: EdgeInsets.zero,
                title: Text(L10n.languageNames[code] ?? code),
                trailing: code == selected
                    ? const Icon(Icons.check_circle, color: AppColors.gold)
                    : null,
                selected: code == selected,
                selectedColor: AppColors.primary,
                onTap: () => onSelected(code),
              ),
          ],
        ),
      ),
    );
  }
}

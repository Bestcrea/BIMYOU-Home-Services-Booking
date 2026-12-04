import 'package:flutter/material.dart';

import '../../l10n/l10n.dart';
import '../../themes/colors.dart';

/// Full-width button (height 52, radius 14) that disables itself and shows a
/// spinner while a request is in flight (`isLoading`), so a second tap can
/// never double-submit.
///
/// Variants: filled (default), [outlined] and [text]. [destructive] switches
/// any of them to the danger colour. An optional leading [icon] sits at the
/// start of the label.
///
/// Must be given a bounded width (a Column, an Expanded, ...). Do not place it
/// directly in a Row without Expanded.
class PrimaryButton extends StatelessWidget {
  const PrimaryButton({
    super.key,
    required this.label,
    required this.onPressed,
    this.isLoading = false,
    this.outlined = false,
    this.text = false,
    this.destructive = false,
    this.icon,
  });

  final String label;
  final VoidCallback? onPressed;
  final bool isLoading;
  final bool outlined;

  /// Borderless text-button variant.
  final bool text;

  /// Red styling for irreversible actions (decline, cancel).
  final bool destructive;

  /// Optional icon shown before the label.
  final IconData? icon;

  @override
  Widget build(BuildContext context) {
    final flat = outlined || text;
    final spinnerColor = flat
        ? (destructive ? AppColors.danger : AppColors.primary)
        : AppColors.white;

    final Widget labelWidget = Text(label, textAlign: TextAlign.center);

    final Widget child = isLoading
        ? Semantics(
            label: context.tr('common.button.inProgress', {'label': label}),
            child: ExcludeSemantics(
              child: SizedBox(
                height: 20,
                width: 20,
                child: CircularProgressIndicator(
                  strokeWidth: 2.4,
                  color: spinnerColor,
                ),
              ),
            ),
          )
        : (icon == null
              ? labelWidget
              : Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Icon(icon, size: 20),
                    const SizedBox(width: 8),
                    Flexible(child: labelWidget),
                  ],
                ));

    final VoidCallback? handler = isLoading ? null : onPressed;

    if (text) {
      return TextButton(
        onPressed: handler,
        style: destructive
            ? TextButton.styleFrom(
                foregroundColor: AppColors.danger,
                disabledForegroundColor: AppColors.danger.withValues(
                  alpha: 0.5,
                ),
              )
            : null,
        child: child,
      );
    }

    if (outlined) {
      return OutlinedButton(
        onPressed: handler,
        style: destructive
            ? OutlinedButton.styleFrom(
                foregroundColor: AppColors.danger,
                disabledForegroundColor: AppColors.danger.withValues(
                  alpha: 0.5,
                ),
                side: BorderSide(
                  color: handler == null
                      ? AppColors.danger.withValues(alpha: 0.4)
                      : AppColors.danger,
                ),
              )
            : null,
        child: child,
      );
    }

    return ElevatedButton(
      onPressed: handler,
      style: destructive
          ? ElevatedButton.styleFrom(
              backgroundColor: AppColors.danger,
              disabledBackgroundColor: AppColors.danger.withValues(alpha: 0.45),
            )
          : null,
      child: child,
    );
  }
}

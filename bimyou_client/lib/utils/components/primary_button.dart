import 'package:flutter/material.dart';

import '../../l10n/l10n.dart';
import '../../themes/colors.dart';

/// Full-width button that shows a spinner and ignores taps while [isLoading]
/// (so a request can never be submitted twice). Styling comes from the theme.
///
/// Variants: filled (default), [outlined] (optionally [destructive]) and
/// [text] (a quiet text button, e.g. "Forgot password?"). With [icon] the
/// label is preceded by an icon (filled and outlined only).
///
/// The theme gives buttons an infinite minimum width, so never put one
/// directly in a [Row]; wrap it in `Expanded`/`SizedBox` or stack it in a Column.
class PrimaryButton extends StatelessWidget {
  const PrimaryButton({
    super.key,
    required this.label,
    required this.onPressed,
    this.isLoading = false,
    this.outlined = false,
    this.destructive = false,
    this.text = false,
    this.icon,
  });

  final String label;
  final VoidCallback? onPressed;
  final bool isLoading;
  final bool outlined;

  /// Red outlined style for irreversible actions (only with [outlined]).
  final bool destructive;

  /// Text-button variant (no fill, no border). Takes precedence over [outlined].
  final bool text;

  /// Optional leading icon.
  final IconData? icon;

  Widget _content(Color spinnerColor) {
    if (isLoading) return _Spinner(color: spinnerColor);
    final textWidget = Flexible(
      child: Text(label, textAlign: TextAlign.center),
    );
    if (icon == null) return Text(label, textAlign: TextAlign.center);
    return Row(
      mainAxisSize: MainAxisSize.min,
      mainAxisAlignment: MainAxisAlignment.center,
      children: [Icon(icon, size: 20), const SizedBox(width: 8), textWidget],
    );
  }

  @override
  Widget build(BuildContext context) {
    final handler = isLoading ? null : onPressed;

    if (text) {
      return TextButton(onPressed: handler, child: _content(AppColors.primary));
    }

    if (outlined) {
      final spinnerColor = destructive ? AppColors.danger : AppColors.primary;
      return OutlinedButton(
        onPressed: handler,
        style: destructive
            ? OutlinedButton.styleFrom(
                foregroundColor: AppColors.danger,
                side: const BorderSide(color: AppColors.danger),
              )
            : null,
        child: _content(spinnerColor),
      );
    }

    return ElevatedButton(onPressed: handler, child: _content(AppColors.white));
  }
}

class _Spinner extends StatelessWidget {
  const _Spinner({required this.color});

  final Color color;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      height: 20,
      width: 20,
      child: CircularProgressIndicator(
        strokeWidth: 2.4,
        color: color,
        semanticsLabel: context.tr('common.loading'),
      ),
    );
  }
}

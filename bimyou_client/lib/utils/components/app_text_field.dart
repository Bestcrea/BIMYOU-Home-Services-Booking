import 'package:flutter/material.dart';

import '../../l10n/l10n.dart';
import '../../themes/colors.dart';

/// Themed text field (filled `surfaceSoft`, radius 14). Set [obscureText] for
/// a password field: it gets a show/hide toggle and has suggestions/autocorrect
/// turned off. [prefixIcon] adds a leading icon (tinted primary).
///
/// Set [forceLtr] for emails, phone numbers, passwords, codes and amounts: the
/// text is then always typed left-to-right even in Arabic (still aligned to
/// the start of the field).
class AppTextField extends StatefulWidget {
  const AppTextField({
    super.key,
    required this.label,
    this.controller,
    this.obscureText = false,
    this.keyboardType,
    this.textInputAction,
    this.autofillHints,
    this.textCapitalization = TextCapitalization.none,
    this.validator,
    this.onFieldSubmitted,
    this.onChanged,
    this.maxLines = 1,
    this.minLines,
    this.enabled = true,
    this.autofocus = false,
    this.suffixIcon,
    this.hintText,
    this.helperText,
    this.prefixIcon,
    this.forceLtr = false,
  });

  final String label;
  final TextEditingController? controller;
  final bool obscureText;
  final TextInputType? keyboardType;
  final TextInputAction? textInputAction;
  final Iterable<String>? autofillHints;
  final TextCapitalization textCapitalization;
  final String? Function(String?)? validator;
  final ValueChanged<String>? onFieldSubmitted;
  final ValueChanged<String>? onChanged;
  final int maxLines;
  final int? minLines;
  final bool enabled;
  final bool autofocus;
  final Widget? suffixIcon;
  final String? hintText;
  final String? helperText;

  /// Leading icon.
  final IconData? prefixIcon;

  /// Force left-to-right text direction (email, phone, password, codes).
  final bool forceLtr;

  @override
  State<AppTextField> createState() => _AppTextFieldState();
}

class _AppTextFieldState extends State<AppTextField> {
  bool _hidden = true;

  @override
  Widget build(BuildContext context) {
    final isPassword = widget.obscureText;
    final icon = widget.prefixIcon;

    return TextFormField(
      controller: widget.controller,
      obscureText: isPassword && _hidden,
      enableSuggestions: !isPassword,
      autocorrect: !isPassword,
      keyboardType: widget.keyboardType,
      textInputAction: widget.textInputAction,
      autofillHints: widget.autofillHints,
      textCapitalization: widget.textCapitalization,
      textDirection: (widget.forceLtr || isPassword) ? TextDirection.ltr : null,
      textAlign: TextAlign.start,
      validator: widget.validator,
      onFieldSubmitted: widget.onFieldSubmitted,
      onChanged: widget.onChanged,
      maxLines: isPassword ? 1 : widget.maxLines,
      minLines: isPassword ? null : widget.minLines,
      enabled: widget.enabled,
      autofocus: widget.autofocus,
      decoration: InputDecoration(
        labelText: widget.label,
        hintText: widget.hintText,
        helperText: widget.helperText,
        helperMaxLines: 2,
        errorMaxLines: 3,
        alignLabelWithHint: widget.maxLines > 1,
        prefixIcon: icon == null
            ? null
            : Icon(icon, color: AppColors.primary, size: 22),
        suffixIcon: isPassword
            ? IconButton(
                tooltip: _hidden
                    ? context.tr('common.password.show')
                    : context.tr('common.password.hide'),
                icon: Icon(
                  _hidden
                      ? Icons.visibility_outlined
                      : Icons.visibility_off_outlined,
                  color: AppColors.textSecondary,
                ),
                onPressed: () => setState(() => _hidden = !_hidden),
              )
            : widget.suffixIcon,
      ),
    );
  }
}

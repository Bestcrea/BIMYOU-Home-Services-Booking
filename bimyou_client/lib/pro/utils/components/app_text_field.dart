import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../l10n/l10n.dart';

/// Themed text field shared by every form: filled with the soft surface
/// colour, radius 14, optional leading [prefixIcon]. Password fields
/// (`obscureText`) get a show/hide toggle automatically.
///
/// Email, phone, password and URL fields are laid out left-to-right even in
/// Arabic (the text still aligns to the start). Force or disable that with
/// [ltr] (use it for codes and amounts).
class AppTextField extends StatefulWidget {
  const AppTextField({
    super.key,
    required this.label,
    this.controller,
    this.obscureText = false,
    this.keyboardType,
    this.textInputAction,
    this.textCapitalization = TextCapitalization.none,
    this.autofillHints,
    this.inputFormatters,
    this.validator,
    this.onChanged,
    this.onFieldSubmitted,
    this.maxLines = 1,
    this.minLines,
    this.enabled = true,
    this.autofocus = false,
    this.prefixIcon,
    this.suffixIcon,
    this.suffixText,
    this.hintText,
    this.helperText,
    this.ltr,
  });

  final String label;
  final TextEditingController? controller;
  final bool obscureText;
  final TextInputType? keyboardType;
  final TextInputAction? textInputAction;
  final TextCapitalization textCapitalization;
  final Iterable<String>? autofillHints;
  final List<TextInputFormatter>? inputFormatters;
  final String? Function(String?)? validator;
  final ValueChanged<String>? onChanged;
  final ValueChanged<String>? onFieldSubmitted;
  final int maxLines;
  final int? minLines;
  final bool enabled;
  final bool autofocus;
  final IconData? prefixIcon;
  final Widget? suffixIcon;
  final String? suffixText;
  final String? hintText;
  final String? helperText;

  /// Force left-to-right text (true) or follow the app direction (false).
  /// Null decides from the field: password, email, phone and URL are LTR.
  final bool? ltr;

  @override
  State<AppTextField> createState() => _AppTextFieldState();
}

class _AppTextFieldState extends State<AppTextField> {
  bool _hidden = true;

  bool get _isLtr {
    final forced = widget.ltr;
    if (forced != null) return forced;
    final type = widget.keyboardType;
    return widget.obscureText ||
        type == TextInputType.emailAddress ||
        type == TextInputType.phone ||
        type == TextInputType.url;
  }

  @override
  Widget build(BuildContext context) {
    final isPassword = widget.obscureText;
    final prefixIcon = widget.prefixIcon;

    return TextFormField(
      controller: widget.controller,
      obscureText: isPassword && _hidden,
      enableSuggestions: !isPassword,
      autocorrect: !isPassword,
      keyboardType: widget.keyboardType,
      textInputAction: widget.textInputAction,
      textCapitalization: widget.textCapitalization,
      textDirection: _isLtr ? TextDirection.ltr : null,
      textAlign: TextAlign.start,
      autofillHints: widget.autofillHints,
      inputFormatters: widget.inputFormatters,
      validator: widget.validator,
      onChanged: widget.onChanged,
      onFieldSubmitted: widget.onFieldSubmitted,
      autovalidateMode: AutovalidateMode.onUserInteraction,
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
        suffixText: widget.suffixText,
        alignLabelWithHint: widget.maxLines > 1,
        prefixIcon: prefixIcon == null ? null : Icon(prefixIcon),
        suffixIcon: isPassword
            ? IconButton(
                tooltip: _hidden
                    ? context.tr('common.password.show')
                    : context.tr('common.password.hide'),
                icon: Icon(
                  _hidden
                      ? Icons.visibility_outlined
                      : Icons.visibility_off_outlined,
                ),
                onPressed: () => setState(() => _hidden = !_hidden),
              )
            : widget.suffixIcon,
      ),
    );
  }
}

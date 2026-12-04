import 'package:flutter/gestures.dart';
import 'package:flutter/material.dart';

import '../../helper/external_links.dart';
import '../../l10n/l10n.dart';
import '../../themes/colors.dart';

/// Required consent checkbox for the sign-up form: "I agree to the processing
/// of my personal data in accordance with the privacy policy and the terms".
///
/// It is a [FormField], so `Form.validate()` blocks the submit and shows
/// [errorText] under the box when it is not ticked. The two links open the
/// privacy policy and the terms of service in the browser; a link whose URL is
/// not configured is shown as plain text. The sentence comes from the
/// `auth.register.consent` template, whose `{privacy}` and `{terms}`
/// placeholders mark where the links go, so word order stays correct in
/// Arabic (RTL), French and English.
class ConsentCheckbox extends FormField<bool> {
  // `enabled` is also read by the builder below, so it stays a plain parameter.
  // ignore: use_super_parameters
  ConsentCheckbox({
    super.key,
    required this.privacyUri,
    required this.termsUri,
    required String errorText,
    bool enabled = true,
    ValueChanged<bool>? onChanged,
  }) : super(
         initialValue: false,
         enabled: enabled,
         validator: (value) => value == true ? null : errorText,
         builder: (state) => _ConsentBody(
           state: state,
           privacyUri: privacyUri,
           termsUri: termsUri,
           enabled: enabled,
           onChanged: onChanged,
         ),
       );

  final Uri? privacyUri;
  final Uri? termsUri;
}

class _ConsentBody extends StatefulWidget {
  const _ConsentBody({
    required this.state,
    required this.privacyUri,
    required this.termsUri,
    required this.enabled,
    required this.onChanged,
  });

  final FormFieldState<bool> state;
  final Uri? privacyUri;
  final Uri? termsUri;
  final bool enabled;
  final ValueChanged<bool>? onChanged;

  @override
  State<_ConsentBody> createState() => _ConsentBodyState();
}

class _ConsentBodyState extends State<_ConsentBody> {
  final _privacyTap = TapGestureRecognizer();
  final _termsTap = TapGestureRecognizer();

  @override
  void dispose() {
    _privacyTap.dispose();
    _termsTap.dispose();
    super.dispose();
  }

  void _toggle(bool? value) {
    if (!widget.enabled) return;
    final next = value ?? false;
    widget.state.didChange(next);
    widget.onChanged?.call(next);
  }

  List<InlineSpan> _sentence(BuildContext context, TextStyle base) {
    final linkStyle = base.copyWith(
      color: AppColors.primary,
      fontWeight: FontWeight.w700,
      decoration: TextDecoration.underline,
      decorationColor: AppColors.primary,
    );

    _privacyTap.onTap = widget.privacyUri == null
        ? null
        : () => openExternal(context, widget.privacyUri!);
    _termsTap.onTap = widget.termsUri == null
        ? null
        : () => openExternal(context, widget.termsUri!);

    // Keep the placeholders in the template, then split on them.
    final template = context.tr('auth.register.consent', {
      'privacy': '{privacy}',
      'terms': '{terms}',
    });

    InlineSpan link(String key, Uri? uri, TapGestureRecognizer tap) => TextSpan(
      text: context.tr(key),
      style: uri == null ? base.copyWith(fontWeight: FontWeight.w700) : linkStyle,
      recognizer: uri == null ? null : tap,
    );

    final spans = <InlineSpan>[];
    var cursor = 0;
    for (final match in RegExp(r'\{(privacy|terms)\}').allMatches(template)) {
      if (match.start > cursor) {
        spans.add(TextSpan(text: template.substring(cursor, match.start)));
      }
      spans.add(
        match.group(1) == 'privacy'
            ? link(
                'auth.register.consent_privacy_link',
                widget.privacyUri,
                _privacyTap,
              )
            : link(
                'auth.register.consent_terms_link',
                widget.termsUri,
                _termsTap,
              ),
      );
      cursor = match.end;
    }
    if (cursor < template.length) {
      spans.add(TextSpan(text: template.substring(cursor)));
    }
    return spans;
  }

  @override
  Widget build(BuildContext context) {
    final checked = widget.state.value ?? false;
    final hasError = widget.state.hasError;
    final base = const TextStyle(
      color: AppColors.textPrimary,
      fontSize: 13.5,
      height: 1.45,
    );

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Semantics(
          container: true,
          checked: checked,
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 6),
            decoration: BoxDecoration(
              color: AppColors.surfaceSoft,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(
                color: hasError ? AppColors.danger : AppColors.border,
                width: hasError ? 1.4 : 1,
              ),
            ),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Checkbox(
                  value: checked,
                  onChanged: widget.enabled ? _toggle : null,
                  activeColor: AppColors.primary,
                  checkColor: AppColors.white,
                  side: BorderSide(
                    color: hasError ? AppColors.danger : AppColors.textSecondary,
                    width: 1.6,
                  ),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(5),
                  ),
                ),
                Expanded(
                  child: Padding(
                    padding: const EdgeInsets.only(top: 12, bottom: 8, right: 6, left: 2),
                    child: Text.rich(
                      TextSpan(style: base, children: _sentence(context, base)),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
        if (hasError)
          Padding(
            padding: const EdgeInsets.only(top: 6, left: 14, right: 14),
            child: Text(
              widget.state.errorText ?? '',
              style: const TextStyle(color: AppColors.danger, fontSize: 12.5),
            ),
          ),
      ],
    );
  }
}

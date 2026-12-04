import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import 'countries.dart';

/// Phone-number input with a country picker (flag + dial code).
///
/// It takes its look from the surrounding [Theme] (same filled style as the
/// other text fields) and has no dependency, so the client and the
/// professional sides of the app share it. The parent keeps the selected
/// [Country] and builds the number to send with [PhoneNumbers.compose].
class PhoneField extends StatelessWidget {
  const PhoneField({
    super.key,
    required this.controller,
    required this.country,
    required this.onCountryChanged,
    required this.label,
    required this.searchHint,
    required this.requiredMessage,
    required this.invalidMessage,
    required this.languageCode,
    this.enabled = true,
    this.textInputAction,
    this.onFieldSubmitted,
  });

  final TextEditingController controller;
  final Country country;
  final ValueChanged<Country> onCountryChanged;

  /// Already translated texts.
  final String label;
  final String searchHint;
  final String requiredMessage;
  final String invalidMessage;

  /// `ar`, `fr` or `en`: language of the country names.
  final String languageCode;

  final bool enabled;
  final TextInputAction? textInputAction;
  final ValueChanged<String>? onFieldSubmitted;

  Future<void> _pick(BuildContext context) async {
    FocusScope.of(context).unfocus();
    final picked = await showModalBottomSheet<Country>(
      context: context,
      isScrollControlled: true,
      useSafeArea: true,
      showDragHandle: true,
      builder: (_) => _CountrySheet(
        selected: country,
        searchHint: searchHint,
        languageCode: languageCode,
      ),
    );
    if (picked != null) onCountryChanged(picked);
  }

  String? _validate(String? value) {
    final problem = PhoneNumbers.check(country, value ?? '');
    if (problem == null) return null;
    return problem == 'empty' ? requiredMessage : invalidMessage;
  }

  @override
  Widget build(BuildContext context) {
    return TextFormField(
      controller: controller,
      enabled: enabled,
      keyboardType: TextInputType.phone,
      textInputAction: textInputAction,
      autofillHints: const [AutofillHints.telephoneNumberNational],
      textDirection: TextDirection.ltr,
      textAlign: TextAlign.start,
      inputFormatters: [
        FilteringTextInputFormatter.allow(RegExp(r'[0-9 +\-().]')),
        LengthLimitingTextInputFormatter(20),
      ],
      validator: _validate,
      onFieldSubmitted: onFieldSubmitted,
      decoration: InputDecoration(
        labelText: label,
        errorMaxLines: 3,
        prefixIconConstraints: const BoxConstraints(minWidth: 0, minHeight: 0),
        prefixIcon: Padding(
          padding: const EdgeInsetsDirectional.only(start: 8, end: 4),
          child: Directionality(
            textDirection: TextDirection.ltr,
            child: InkWell(
              borderRadius: BorderRadius.circular(8),
              onTap: enabled ? () => _pick(context) : null,
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 8),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(country.flag, style: const TextStyle(fontSize: 22)),
                    const SizedBox(width: 6),
                    Text(
                      country.dialCode,
                      style: const TextStyle(fontWeight: FontWeight.w600),
                    ),
                    const Icon(Icons.arrow_drop_down, size: 20),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class _CountrySheet extends StatefulWidget {
  const _CountrySheet({
    required this.selected,
    required this.searchHint,
    required this.languageCode,
  });

  final Country selected;
  final String searchHint;
  final String languageCode;

  @override
  State<_CountrySheet> createState() => _CountrySheetState();
}

class _CountrySheetState extends State<_CountrySheet> {
  String _query = '';

  @override
  Widget build(BuildContext context) {
    final items = Countries.all.where((c) => c.matches(_query)).toList();
    final height = MediaQuery.sizeOf(context).height * 0.75;

    return SizedBox(
      height: height,
      child: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
            child: TextField(
              autofocus: false,
              onChanged: (value) => setState(() => _query = value),
              decoration: InputDecoration(
                hintText: widget.searchHint,
                prefixIcon: const Icon(Icons.search),
              ),
            ),
          ),
          Expanded(
            child: ListView.builder(
              padding: const EdgeInsets.only(bottom: 16),
              itemCount: items.length,
              itemBuilder: (context, index) {
                final country = items[index];
                final isSelected =
                    country.iso == widget.selected.iso;
                return ListTile(
                  leading: Text(
                    country.flag,
                    style: const TextStyle(fontSize: 26),
                  ),
                  title: Text(country.name(widget.languageCode)),
                  trailing: Directionality(
                    textDirection: TextDirection.ltr,
                    child: Text(
                      country.dialCode,
                      style: TextStyle(
                        fontWeight:
                            isSelected ? FontWeight.w700 : FontWeight.w500,
                      ),
                    ),
                  ),
                  selected: isSelected,
                  onTap: () => Navigator.of(context).pop(country),
                );
              },
            ),
          ),
        ],
      ),
    );
  }
}

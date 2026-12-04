import 'package:flutter/material.dart';

import '../../l10n/l10n.dart';
import '../../shared/ui/ui_kit.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../../utils/components/app_text_field.dart';
import '../../utils/components/primary_button.dart';

/// Filters chosen in the sheet. Prices are typed in major units (dirhams) and
/// sent to the API in minor units (centimes).
class PropertyFilters {
  const PropertyFilters({
    this.city,
    this.minPrice,
    this.maxPrice,
    this.minSurface,
    this.bedrooms,
    this.sort,
  });

  final String? city;
  final int? minPrice;
  final int? maxPrice;
  final int? minSurface;
  final int? bedrooms;
  final String? sort;

  int? get minPriceMinor => minPrice == null ? null : minPrice! * 100;
  int? get maxPriceMinor => maxPrice == null ? null : maxPrice! * 100;

  bool get isActive =>
      city != null ||
      minPrice != null ||
      maxPrice != null ||
      minSurface != null ||
      bedrooms != null ||
      (sort != null && sort != 'newest');
}

/// Opens the filter sheet. Resolves the new filters, or null when dismissed.
Future<PropertyFilters?> showPropertyFiltersSheet(
  BuildContext context,
  PropertyFilters current,
) {
  return showModalBottomSheet<PropertyFilters>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    showDragHandle: true,
    backgroundColor: AppColors.white,
    builder: (_) => _FiltersSheet(initial: current),
  );
}

class _FiltersSheet extends StatefulWidget {
  const _FiltersSheet({required this.initial});

  final PropertyFilters initial;

  @override
  State<_FiltersSheet> createState() => _FiltersSheetState();
}

class _FiltersSheetState extends State<_FiltersSheet> {
  static const List<String> _sorts = [
    'newest',
    'price_asc',
    'price_desc',
    'surface_desc',
  ];

  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _city;
  late final TextEditingController _minPrice;
  late final TextEditingController _maxPrice;
  late final TextEditingController _minSurface;
  int? _bedrooms;
  late String _sort;

  @override
  void initState() {
    super.initState();
    final f = widget.initial;
    _city = TextEditingController(text: f.city ?? '');
    _minPrice = TextEditingController(text: f.minPrice?.toString() ?? '');
    _maxPrice = TextEditingController(text: f.maxPrice?.toString() ?? '');
    _minSurface = TextEditingController(text: f.minSurface?.toString() ?? '');
    _bedrooms = f.bedrooms;
    _sort = f.sort ?? 'newest';
  }

  @override
  void dispose() {
    _city.dispose();
    _minPrice.dispose();
    _maxPrice.dispose();
    _minSurface.dispose();
    super.dispose();
  }

  /// Empty is fine; otherwise a whole number.
  String? _wholeNumber(String? value) {
    final text = (value ?? '').trim();
    if (text.isEmpty) return null;
    return RegExp(r'^\d{1,10}$').hasMatch(text)
        ? null
        : L10n.tr('properties.filters.number_invalid');
  }

  int? _parse(TextEditingController controller) {
    final text = controller.text.trim();
    return text.isEmpty ? null : int.tryParse(text);
  }

  void _apply() {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    final city = _city.text.trim();
    Navigator.of(context).pop(
      PropertyFilters(
        city: city.isEmpty ? null : city,
        minPrice: _parse(_minPrice),
        maxPrice: _parse(_maxPrice),
        minSurface: _parse(_minSurface),
        bedrooms: _bedrooms,
        sort: _sort == 'newest' ? null : _sort,
      ),
    );
  }

  void _reset() {
    Navigator.of(context).pop(const PropertyFilters());
  }

  Widget _heading(BuildContext context, String key) {
    return Padding(
      padding: const EdgeInsets.only(
        top: AppSpacing.lg,
        bottom: AppSpacing.sm,
      ),
      child: Text(
        context.tr(key),
        style: AppTheme.textStyle(
          context,
          fontSize: 14.5,
          fontWeight: FontWeight.w800,
          color: AppColors.navy,
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final bottomInset = MediaQuery.of(context).viewInsets.bottom;

    return Padding(
      padding: EdgeInsets.only(bottom: bottomInset),
      child: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(
          AppSpacing.page,
          0,
          AppSpacing.page,
          AppSpacing.xl,
        ),
        child: Form(
          key: _formKey,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(
                context.tr('properties.filters.title'),
                style: AppTheme.textStyle(
                  context,
                  fontSize: 20,
                  fontWeight: FontWeight.w800,
                  color: AppColors.navy,
                ),
              ),
              _heading(context, 'properties.filters.sort'),
              Wrap(
                spacing: AppSpacing.sm,
                runSpacing: AppSpacing.sm,
                children: [
                  for (final s in _sorts)
                    UiChoicePill(
                      label: context.tr('properties.filters.sort.$s'),
                      selected: _sort == s,
                      onTap: () => setState(() => _sort = s),
                    ),
                ],
              ),
              const SizedBox(height: AppSpacing.lg),
              AppTextField(
                label: context.tr('properties.filters.city'),
                controller: _city,
                prefixIcon: Icons.place_outlined,
                textCapitalization: TextCapitalization.words,
                textInputAction: TextInputAction.next,
              ),
              const SizedBox(height: AppSpacing.md),
              Row(
                children: [
                  Expanded(
                    child: AppTextField(
                      label: context.tr('properties.filters.min_price'),
                      controller: _minPrice,
                      keyboardType: TextInputType.number,
                      textInputAction: TextInputAction.next,
                      forceLtr: true,
                      validator: _wholeNumber,
                    ),
                  ),
                  const SizedBox(width: AppSpacing.md),
                  Expanded(
                    child: AppTextField(
                      label: context.tr('properties.filters.max_price'),
                      controller: _maxPrice,
                      keyboardType: TextInputType.number,
                      textInputAction: TextInputAction.next,
                      forceLtr: true,
                      validator: _wholeNumber,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: AppSpacing.md),
              AppTextField(
                label: context.tr('properties.filters.min_surface'),
                controller: _minSurface,
                keyboardType: TextInputType.number,
                textInputAction: TextInputAction.done,
                forceLtr: true,
                validator: _wholeNumber,
              ),
              _heading(context, 'properties.filters.bedrooms'),
              Wrap(
                spacing: AppSpacing.sm,
                runSpacing: AppSpacing.sm,
                children: [
                  UiChoicePill(
                    label: context.tr('properties.filters.any'),
                    selected: _bedrooms == null,
                    onTap: () => setState(() => _bedrooms = null),
                  ),
                  for (final n in const [1, 2, 3, 4, 5])
                    UiChoicePill(
                      label: '$n+',
                      selected: _bedrooms == n,
                      onTap: () => setState(() => _bedrooms = n),
                    ),
                ],
              ),
              const SizedBox(height: AppSpacing.xl),
              PrimaryButton(
                label: context.tr('properties.filters.apply'),
                onPressed: _apply,
              ),
              const SizedBox(height: AppSpacing.sm),
              PrimaryButton(
                label: context.tr('properties.filters.reset'),
                text: true,
                onPressed: _reset,
              ),
            ],
          ),
        ),
      ),
    );
  }
}

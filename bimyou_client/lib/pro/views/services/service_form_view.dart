import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:image_picker/image_picker.dart';
import 'package:provider/provider.dart';

import '../../../shared/shared_api.dart';
import '../../../shared/shared_nav.dart';
import '../../../shared/shared_strings.dart';
import '../../helper/money.dart';
import '../../l10n/l10n.dart';
import '../../models/service_category.dart';
import '../../models/tradesperson_service.dart';
import '../../services/category_service.dart';
import '../../services/profile_service.dart';
import '../../../shared/ui/category_glyph.dart';
import '../../../shared/ui/ui_kit.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../utils/components/app_snack.dart';
import '../../utils/components/app_text_field.dart';
import '../../utils/components/primary_button.dart';
import '../../utils/components/state_views.dart';

/// Add/edit a single tradesperson_service row. [existing] null = create.
class ServiceFormView extends StatefulWidget {
  const ServiceFormView({super.key, this.existing});

  final TradespersonService? existing;

  @override
  State<ServiceFormView> createState() => _ServiceFormViewState();
}

class _ServiceFormViewState extends State<ServiceFormView> {
  static const _maxPrice = 100000.0;

  final _formKey = GlobalKey<FormState>();
  final _titleController = TextEditingController();
  final _priceController = TextEditingController();
  final _descriptionController = TextEditingController();
  final _addressController = TextEditingController();
  final _cityController = TextEditingController();
  final _phoneController = TextEditingController();
  final _whatsappController = TextEditingController();
  final _availabilityController = TextEditingController();
  final List<File> _newPhotos = <File>[];
  final Set<int> _removedPhotoIds = <int>{};

  /// Commission added on top of the price typed (read from `GET pricing`, so
  /// the preview always matches what the server charges; 10 % until loaded).
  double _commissionPct = 10;
  int? _categoryId;
  String _priceType = 'fixed';
  bool _categoryMissing = false;
  File? _cover;
  bool _removeCover = false;
  bool _categoriesChecked = false;

  @override
  void initState() {
    super.initState();
    final existing = widget.existing;
    _categoryId = existing?.categoryId;
    _priceType = existing?.priceType ?? 'fixed';
    _titleController.text = existing?.title ?? '';
    _descriptionController.text = existing?.description ?? '';
    _addressController.text = existing?.address ?? '';
    _cityController.text = existing?.city ?? '';
    _phoneController.text = existing?.phone ?? '';
    _whatsappController.text = existing?.whatsapp ?? '';
    _availabilityController.text = existing?.availability ?? '';
    _loadCommission();
    if (existing != null && existing.priceType != 'quote') {
      _priceController.text = existing.basePriceInUnits.toStringAsFixed(2);
    }
    WidgetsBinding.instance.addPostFrameCallback((_) async {
      if (!mounted) return;
      final categories = context.read<CategoryService>();
      if (categories.items.isEmpty) await categories.load();
      if (!mounted) return;
      setState(() => _categoriesChecked = true);
    });
  }

  Future<void> _loadCommission() async {
    try {
      final body = await SharedApi.get('pricing');
      final data = body['data'];
      final pct = data is Map<String, dynamic> ? data['commission_pct'] : null;
      if (!mounted || pct is! num) return;
      setState(() => _commissionPct = pct.toDouble());
    } catch (_) {
      // The default percentage stays; the server computes the real amounts.
    }
  }

  Future<void> _pickPhotos() async {
    try {
      final picked = await ImagePicker().pickMultiImage(
        imageQuality: 85,
        maxWidth: 1600,
      );
      if (picked.isEmpty || !mounted) return;
      setState(() => _newPhotos.addAll(picked.map((x) => File(x.path))));
    } catch (_) {
      if (!mounted) return;
      showAppSnackBar(context, context.tr('services.form.coverFailed'));
    }
  }

  @override
  void dispose() {
    _phoneController.dispose();
    _whatsappController.dispose();
    _availabilityController.dispose();
    _titleController.dispose();
    _priceController.dispose();
    _descriptionController.dispose();
    _addressController.dispose();
    _cityController.dispose();
    super.dispose();
  }

  /// Parses a price typed in whole units ("45", "45.5" or "45,50"); null when
  /// it is not a number.
  double? _parsePrice(String? raw) {
    final text = (raw ?? '').trim().replaceAll(',', '.');
    if (text.isEmpty) return null;
    return double.tryParse(text);
  }

  String? _validatePrice(String? value) {
    if (_priceType == 'quote') return null;
    if ((value ?? '').trim().isEmpty) {
      return context.tr('services.form.price.empty');
    }
    final price = _parsePrice(value);
    if (price == null || price.isNaN || price.isInfinite) {
      return context.tr('services.form.price.invalid');
    }
    if (price < 0) return context.tr('services.form.price.negative');
    if (price == 0) return context.tr('services.form.price.zero');
    if (price > _maxPrice) return context.tr('services.form.price.high');
    return null;
  }

  Future<void> _pickCover() async {
    try {
      final picked = await ImagePicker().pickImage(
        source: ImageSource.gallery,
        imageQuality: 85,
        maxWidth: 1600,
      );
      if (picked == null || !mounted) return;
      setState(() {
        _cover = File(picked.path);
        _removeCover = false;
      });
    } catch (_) {
      if (!mounted) return;
      showAppSnackBar(context, context.tr('services.form.coverFailed'));
    }
  }

  Widget _coverPreview() {
    final existingUrl = widget.existing?.coverUrl;
    final Widget image;
    if (_cover != null) {
      image = Image.file(_cover!, fit: BoxFit.cover);
    } else if (!_removeCover && existingUrl != null && existingUrl.isNotEmpty) {
      image = Image.network(
        existingUrl,
        fit: BoxFit.cover,
        errorBuilder: (_, _, _) => const Icon(Icons.image_outlined, size: 40),
      );
    } else {
      image = Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          const Icon(
            Icons.add_photo_alternate_outlined,
            size: 40,
            color: AppColors.primary,
          ),
          const SizedBox(height: AppSpacing.xs),
          Text(
            context.tr('services.form.coverPick'),
            style: const TextStyle(color: AppColors.textSecondary),
          ),
        ],
      );
    }
    return InkWell(
      onTap: _pickCover,
      borderRadius: BorderRadius.circular(AppRadius.control),
      child: Container(
        height: 170,
        width: double.infinity,
        clipBehavior: Clip.antiAlias,
        alignment: Alignment.center,
        decoration: BoxDecoration(
          color: AppColors.surfaceSoft,
          borderRadius: BorderRadius.circular(AppRadius.control),
          border: Border.all(color: AppColors.border),
        ),
        child: image,
      ),
    );
  }

  Future<void> _save() async {
    final categoryChosen = _categoryId != null;
    setState(() => _categoryMissing = !categoryChosen);
    final formValid = _formKey.currentState?.validate() ?? false;
    if (!categoryChosen || !formValid) return;

    final profile = context.read<ProfileService>();
    if (profile.isSavingService) return;

    // The field is typed in units (45.00); the API stores minor units (cents).
    final basePrice = _priceType == 'quote'
        ? 0
        : ((_parsePrice(_priceController.text) ?? 0) * 100).round();

    final existing = widget.existing;
    final ok = existing == null
        ? await profile.createService(
            categoryId: _categoryId!,
            priceType: _priceType,
            basePrice: basePrice,
            title: _titleController.text.trim(),
            cover: _cover,
            description: _descriptionController.text.trim(),
            address: _addressController.text.trim(),
            city: _cityController.text.trim(),
            phone: _phoneController.text.trim(),
            whatsapp: _whatsappController.text.trim(),
            availability: _availabilityController.text.trim(),
            images: _newPhotos,
          )
        : await profile.updateService(
            existing,
            categoryId: _categoryId,
            priceType: _priceType,
            basePrice: basePrice,
            title: _titleController.text.trim(),
            cover: _cover,
            removeCover: _removeCover,
            description: _descriptionController.text.trim(),
            address: _addressController.text.trim(),
            city: _cityController.text.trim(),
            phone: _phoneController.text.trim(),
            whatsapp: _whatsappController.text.trim(),
            availability: _availabilityController.text.trim(),
            images: _newPhotos,
            removeImageIds: _removedPhotoIds.toList(),
          );

    if (!mounted) return;

    if (ok) {
      showAppSnackBar(context, context.tr('services.form.saved'));
      Navigator.of(context).pop();
    } else {
      showAppSnackBar(
        context,
        profile.serviceError ?? context.tr('services.form.saveFailed'),
      );
    }
  }

  /// What the professional receives, the commission added on top, and what the
  /// client will see. The server applies the same rule once (100 -> 110).
  Widget _commissionPreview(double price, bool hourly) {
    final base = (price * 100).round();
    final commission = (base * _commissionPct / 100).round();
    final total = base + commission;
    final unit = hourly ? ' ${st(context, 'svc.perHour')}' : '';
    TextStyle? bold(bool on) =>
        on ? const TextStyle(fontWeight: FontWeight.w800) : null;
    Widget row(String label, String value, {bool strong = false}) => Padding(
      padding: const EdgeInsets.symmetric(vertical: 2),
      child: Row(
        children: [
          Expanded(child: Text(label, style: bold(strong))),
          Text('$value$unit', textDirection: TextDirection.ltr, style: bold(strong)),
        ],
      ),
    );
    final pct = _commissionPct % 1 == 0
        ? _commissionPct.toInt().toString()
        : _commissionPct.toStringAsFixed(1);
    return Container(
      margin: const EdgeInsets.only(top: AppSpacing.md),
      padding: const EdgeInsets.all(AppSpacing.md),
      decoration: BoxDecoration(
        color: AppColors.goldSoft,
        borderRadius: BorderRadius.circular(AppRadius.control),
        border: Border.all(color: AppColors.gold.withValues(alpha: 0.5)),
      ),
      child: Column(
        children: [
          row(st(context, 'svc.youReceive'), sharedMoney(base, null)),
          row(
            st(context, 'svc.commission', {'pct': pct}),
            '+ ${sharedMoney(commission, null)}',
          ),
          const Divider(height: AppSpacing.md),
          row(st(context, 'svc.clientSees'), sharedMoney(total, null), strong: true),
        ],
      ),
    );
  }

  /// Gallery: photos already saved (removable) and new ones picked here.
  Widget _gallery() {
    final saved = [
      for (final image in widget.existing?.images ?? const <ServiceImage>[])
        if (!_removedPhotoIds.contains(image.id)) image,
    ];

    Widget thumb(Widget image, VoidCallback onRemove) => Stack(
      children: [
        ClipRRect(
          borderRadius: BorderRadius.circular(AppRadius.control),
          child: SizedBox(width: 84, height: 84, child: image),
        ),
        PositionedDirectional(
          top: 2,
          end: 2,
          child: InkWell(
            onTap: onRemove,
            child: const CircleAvatar(
              radius: 11,
              backgroundColor: Colors.black54,
              child: Icon(Icons.close, size: 14, color: Colors.white),
            ),
          ),
        ),
      ],
    );

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          st(context, 'svc.photos'),
          style: const TextStyle(fontWeight: FontWeight.w700),
        ),
        const SizedBox(height: AppSpacing.sm),
        Wrap(
          spacing: AppSpacing.sm,
          runSpacing: AppSpacing.sm,
          children: [
            for (final image in saved)
              thumb(
                Image.network(
                  image.url,
                  fit: BoxFit.cover,
                  errorBuilder: (_, _, _) => const Icon(Icons.image_outlined),
                ),
                () => setState(() => _removedPhotoIds.add(image.id)),
              ),
            for (final file in _newPhotos)
              thumb(
                Image.file(file, fit: BoxFit.cover),
                () => setState(() => _newPhotos.remove(file)),
              ),
            InkWell(
              onTap: _pickPhotos,
              borderRadius: BorderRadius.circular(AppRadius.control),
              child: Container(
                width: 84,
                height: 84,
                decoration: BoxDecoration(
                  color: AppColors.surfaceSoft,
                  borderRadius: BorderRadius.circular(AppRadius.control),
                  border: Border.all(color: AppColors.border),
                ),
                child: const Icon(
                  Icons.add_photo_alternate_outlined,
                  color: AppColors.primary,
                ),
              ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _chipGroup<T>({
    required List<(T, String)> options,
    required T? selected,
    required ValueChanged<T> onSelected,
  }) {
    return Wrap(
      spacing: AppSpacing.sm,
      runSpacing: AppSpacing.sm,
      children: [
        for (final (value, label) in options)
          UiChoicePill(
            label: label,
            selected: selected == value,
            onTap: () => onSelected(value),
          ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final categories = context.watch<CategoryService>();
    final saving = context.watch<ProfileService>().isSavingService;

    final Widget body;
    if (categories.isLoading ||
        (!_categoriesChecked && categories.items.isEmpty)) {
      body = const LoadingView();
    } else if (categories.error != null) {
      body = ErrorRetryView(
        message: categories.error!,
        onRetry: categories.load,
      );
    } else if (categories.items.isEmpty) {
      body = ErrorRetryView(
        message: context.tr('services.form.noCategories'),
        onRetry: categories.load,
      );
    } else {
      body = _buildForm(categories.items, saving);
    }

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: Text(
          context.tr(
            widget.existing == null
                ? 'services.form.add'
                : 'services.form.edit',
          ),
        ),
      ),
      body: SafeArea(child: body),
    );
  }

  Widget _buildForm(List<ServiceCategory> categories, bool saving) {
    final isHourly = _priceType == 'hourly';
    final previewPrice = _parsePrice(_priceController.text);

    return Form(
      key: _formKey,
      child: ListView(
        keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
        padding: const EdgeInsets.all(AppSpacing.page),
        children: [
          UiFormSection(
            number: 1,
            title: context.tr('services.form.details'),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                AppTextField(
                  label: context.tr('services.form.title'),
                  hintText: context.tr('services.form.titleHint'),
                  prefixIcon: Icons.title_outlined,
                  controller: _titleController,
                  textCapitalization: TextCapitalization.sentences,
                  textInputAction: TextInputAction.next,
                ),
              ],
            ),
          ),
          const SizedBox(height: AppSpacing.lg),
          UiFormSection(
            number: 2,
            title: context.tr('services.form.cover'),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                _coverPreview(),
                const SizedBox(height: AppSpacing.sm),
                Text(
                  context.tr('services.form.coverHint'),
                  style: const TextStyle(
                    color: AppColors.textSecondary,
                    fontSize: 12,
                  ),
                ),
                if (_cover != null ||
                    (widget.existing?.coverUrl != null && !_removeCover))
                  Align(
                    alignment: AlignmentDirectional.centerStart,
                    child: TextButton.icon(
                      onPressed: () => setState(() {
                        if (_cover != null) {
                          _cover = null;
                        } else {
                          _removeCover = true;
                        }
                      }),
                      icon: const Icon(Icons.delete_outline),
                      label: Text(context.tr('services.form.coverRemove')),
                    ),
                  ),
              ],
            ),
          ),
          const SizedBox(height: AppSpacing.lg),
          UiFormSection(
            number: 3,
            title: context.tr('services.form.category'),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Wrap(
                  spacing: AppSpacing.sm,
                  runSpacing: AppSpacing.sm,
                  children: [
                    for (final c in categories)
                      UiChoicePill(
                        label: c.name,
                        kind: categoryIconKind(c.slug, c.name),
                        selected: _categoryId == c.id,
                        onTap: () => setState(() {
                          _categoryId = c.id;
                          _categoryMissing = false;
                        }),
                      ),
                  ],
                ),
                if (_categoryMissing) ...[
                  const SizedBox(height: AppSpacing.sm),
                  Text(
                    context.tr('services.form.categoryRequired'),
                    style: const TextStyle(color: AppColors.danger),
                  ),
                ],
              ],
            ),
          ),
          const SizedBox(height: AppSpacing.lg),
          UiFormSection(
            number: 4,
            title: context.tr('services.form.pricing'),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                _chipGroup<String>(
                  options: [
                    ('fixed', context.tr('services.type.fixed')),
                    ('hourly', context.tr('services.type.hourly')),
                    ('quote', context.tr('services.type.quote')),
                  ],
                  selected: _priceType,
                  onSelected: (type) => setState(() => _priceType = type),
                ),
                if (_priceType != 'quote') ...[
                  const SizedBox(height: AppSpacing.lg),
                  AppTextField(
                    label: context.tr(
                      isHourly
                          ? 'services.form.rateHourly'
                          : 'services.form.rateFixed',
                    ),
                    hintText: '45.00',
                    prefixIcon: Icons.payments_outlined,
                    suffixText: Money.symbol,
                    ltr: true,
                    controller: _priceController,
                    keyboardType: const TextInputType.numberWithOptions(
                      decimal: true,
                    ),
                    textInputAction: TextInputAction.next,
                    inputFormatters: [
                      FilteringTextInputFormatter.allow(RegExp(r'[0-9.,-]')),
                    ],
                    onChanged: (_) => setState(() {}),
                    validator: _validatePrice,
                  ),
                  if (previewPrice != null &&
                      previewPrice > 0 &&
                      previewPrice <= _maxPrice)
                    _commissionPreview(previewPrice, isHourly),
                ] else ...[
                  const SizedBox(height: AppSpacing.md),
                  Text(
                    context.tr('services.form.quoteNote'),
                    style: const TextStyle(color: AppColors.textSecondary),
                  ),
                ],
              ],
            ),
          ),
          const SizedBox(height: AppSpacing.lg),
          UiFormSection(
            number: 5,
            title: context.tr('services.form.description'),
            child: AppTextField(
              label: context.tr('services.form.description'),
              prefixIcon: Icons.notes_outlined,
              controller: _descriptionController,
              maxLines: 5,
              minLines: 3,
              textCapitalization: TextCapitalization.sentences,
              textInputAction: TextInputAction.newline,
              keyboardType: TextInputType.multiline,
              validator: (value) => (value ?? '').trim().isEmpty
                  ? context.tr('services.form.descriptionRequired')
                  : null,
            ),
          ),
          const SizedBox(height: AppSpacing.lg),
          UiFormSection(
            number: 6,
            title: context.tr('services.form.location'),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                AppTextField(
                  label: context.tr('services.form.address'),
                  prefixIcon: Icons.location_on_outlined,
                  controller: _addressController,
                  keyboardType: TextInputType.streetAddress,
                  textCapitalization: TextCapitalization.words,
                  textInputAction: TextInputAction.next,
                  validator: (value) => (value ?? '').trim().isEmpty
                      ? context.tr('services.form.addressRequired')
                      : null,
                ),
                const SizedBox(height: AppSpacing.lg),
                AppTextField(
                  label: context.tr('services.form.city'),
                  prefixIcon: Icons.location_city_outlined,
                  controller: _cityController,
                  textCapitalization: TextCapitalization.words,
                  textInputAction: TextInputAction.done,
                  validator: (value) => (value ?? '').trim().isEmpty
                      ? context.tr('services.form.cityRequired')
                      : null,
                ),
              ],
            ),
          ),
          const SizedBox(height: AppSpacing.lg),
          UiFormSection(
            number: 7,
            title: st(context, 'svc.contact'),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                AppTextField(
                  label: st(context, 'svc.phone'),
                  prefixIcon: Icons.phone_outlined,
                  controller: _phoneController,
                  keyboardType: TextInputType.phone,
                  textInputAction: TextInputAction.next,
                  ltr: true,
                ),
                const SizedBox(height: AppSpacing.lg),
                AppTextField(
                  label: st(context, 'svc.whatsapp'),
                  prefixIcon: Icons.chat_outlined,
                  controller: _whatsappController,
                  keyboardType: TextInputType.phone,
                  textInputAction: TextInputAction.next,
                  ltr: true,
                ),
                const SizedBox(height: AppSpacing.lg),
                AppTextField(
                  label: st(context, 'svc.availability'),
                  prefixIcon: Icons.schedule_outlined,
                  controller: _availabilityController,
                  textInputAction: TextInputAction.done,
                ),
              ],
            ),
          ),
          const SizedBox(height: AppSpacing.lg),
          UiFormSection(
            number: 8,
            title: st(context, 'svc.photos'),
            child: _gallery(),
          ),
          const SizedBox(height: AppSpacing.xl),
          PrimaryButton(
            label: context.tr('services.form.save'),
            isLoading: saving,
            onPressed: _save,
          ),
        ],
      ),
    );
  }
}

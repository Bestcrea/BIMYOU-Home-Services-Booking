import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:geolocator/geolocator.dart';
import 'package:image_picker/image_picker.dart';
import 'package:provider/provider.dart';

import '../../../shared/ui/ui_kit.dart';
import '../../helper/money.dart';
import '../../l10n/l10n.dart';
import '../../models/property.dart';
import '../../services/property_service.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../utils/components/app_snack.dart';
import '../../utils/components/app_text_field.dart';
import '../../utils/components/primary_button.dart';

/// Create ([existing] null) or edit a real-estate listing, with its photos.
/// The price is typed in whole units (dirhams) and sent in minor units.
class PropertyFormView extends StatefulWidget {
  const PropertyFormView({super.key, this.existing});

  final Property? existing;

  @override
  State<PropertyFormView> createState() => _PropertyFormViewState();
}

class _PropertyFormViewState extends State<PropertyFormView> {
  static const double _maxPrice = 99999999;

  final _formKey = GlobalKey<FormState>();
  final _title = TextEditingController();
  final _description = TextEditingController();
  final _price = TextEditingController();
  final _city = TextEditingController();
  final _district = TextEditingController();
  final _address = TextEditingController();
  final _surface = TextEditingController();
  final _landArea = TextEditingController();
  final _bedrooms = TextEditingController();
  final _bathrooms = TextEditingController();
  final _floor = TextEditingController();
  final _yearBuilt = TextEditingController();

  // Buildings (apartment, house, shop…)
  final _livingArea = TextEditingController();
  final _livingRooms = TextEditingController();
  final _floorsTotal = TextEditingController();
  final _parking = TextEditingController();
  String? _condition;
  DateTime? _availableFrom;

  // Land and farms
  final _frontage = TextEditingController();
  final _urbanInfo = TextEditingController();
  String? _landUse;
  bool _roadAccess = false;

  // Map position (GPS)
  double? _lat;
  double? _lng;
  bool _locating = false;

  String _listingType = PropertyKinds.sale;
  String _propertyType = 'apartment';
  final Set<String> _amenities = <String>{};

  /// Photos already on the listing that are kept / marked for removal.
  late List<PropertyImage> _existingImages;
  final Set<int> _removedIds = <int>{};

  /// Photos picked in this session, uploaded on save.
  final List<File> _newImages = <File>[];

  bool _picking = false;

  bool get _hasRooms => PropertyKinds.hasRooms(_propertyType);

  int get _keptCount =>
      _existingImages.where((i) => !_removedIds.contains(i.id)).length;

  int get _photoCount => _keptCount + _newImages.length;

  @override
  void initState() {
    super.initState();
    final p = widget.existing;
    _existingImages = p?.images ?? <PropertyImage>[];
    if (p != null) {
      _listingType = p.listingType;
      _propertyType = p.propertyType;
      _title.text = p.title;
      _description.text = p.description;
      _price.text = _unitsText(p.price);
      _city.text = p.city;
      _district.text = p.district ?? '';
      _address.text = p.address ?? '';
      _surface.text = p.surfaceM2?.toString() ?? '';
      _landArea.text = p.landAreaM2?.toString() ?? '';
      _bedrooms.text = p.bedrooms?.toString() ?? '';
      _bathrooms.text = p.bathrooms?.toString() ?? '';
      _floor.text = p.floor?.toString() ?? '';
      _yearBuilt.text = p.yearBuilt?.toString() ?? '';
      _livingArea.text = p.livingAreaM2?.toString() ?? '';
      _livingRooms.text = p.livingRooms?.toString() ?? '';
      _floorsTotal.text = p.floorsTotal?.toString() ?? '';
      _parking.text = p.parkingSpaces?.toString() ?? '';
      _condition = PropertyKinds.conditions.contains(p.condition)
          ? p.condition
          : null;
      _availableFrom = p.availableFrom == null
          ? null
          : DateTime.tryParse(p.availableFrom!);
      _frontage.text = p.frontageM?.toString() ?? '';
      _urbanInfo.text = p.urbanInfo ?? '';
      _landUse = PropertyKinds.landUses.contains(p.landUse) ? p.landUse : null;
      _roadAccess = p.roadAccess ?? false;
      _lat = p.lat;
      _lng = p.lng;
      _amenities.addAll(p.amenities);
    }
  }

  @override
  void dispose() {
    _title.dispose();
    _description.dispose();
    _price.dispose();
    _city.dispose();
    _district.dispose();
    _address.dispose();
    _surface.dispose();
    _landArea.dispose();
    _bedrooms.dispose();
    _bathrooms.dispose();
    _floor.dispose();
    _yearBuilt.dispose();
    _livingArea.dispose();
    _livingRooms.dispose();
    _floorsTotal.dispose();
    _parking.dispose();
    _frontage.dispose();
    _urbanInfo.dispose();
    super.dispose();
  }

  /// 120000 or 1250.5 (minor units -> text in whole units).
  String _unitsText(int minor) {
    if (minor % 100 == 0) return '${minor ~/ 100}';
    return (minor / 100).toStringAsFixed(2);
  }

  double? _parsePrice(String? raw) {
    final text = (raw ?? '').trim().replaceAll(',', '.').replaceAll(' ', '');
    if (text.isEmpty) return null;
    return double.tryParse(text);
  }

  String? _validatePrice(String? value) {
    final price = _parsePrice(value);
    if (price == null ||
        price.isNaN ||
        price.isInfinite ||
        price < 1 ||
        price > _maxPrice) {
      return context.tr('properties.form.error.price');
    }
    return null;
  }

  /// Optional whole number within [min]..[max].
  String? Function(String?) _optionalInt(int min, int max) {
    return (value) {
      final text = (value ?? '').trim();
      if (text.isEmpty) return null;
      final number = int.tryParse(text);
      if (number == null || number < min || number > max) {
        return context.tr('properties.form.error.range', {
          'min': min,
          'max': max,
        });
      }
      return null;
    };
  }

  String? _validateLandArea(String? value) {
    final text = (value ?? '').trim();
    // Land and farms are described by their area.
    if (!_hasRooms && text.isEmpty && _surface.text.trim().isEmpty) {
      return context.tr('properties.form.error.landArea');
    }
    return _optionalInt(1, 100000000)(value);
  }

  String _isoDate(DateTime date) =>
      '${date.year}-${date.month.toString().padLeft(2, '0')}-${date.day.toString().padLeft(2, '0')}';

  Future<void> _pickAvailableFrom() async {
    final now = DateTime.now();
    final picked = await showDatePicker(
      context: context,
      initialDate: _availableFrom ?? now,
      firstDate: DateTime(now.year - 1),
      lastDate: DateTime(now.year + 5),
    );
    if (picked != null && mounted) setState(() => _availableFrom = picked);
  }

  Future<void> _useCurrentLocation() async {
    if (_locating) return;
    setState(() => _locating = true);
    try {
      var permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission();
      }
      if (permission == LocationPermission.denied ||
          permission == LocationPermission.deniedForever) {
        if (mounted) {
          showAppSnackBar(context, context.tr('properties.form.gps.denied'));
        }
        return;
      }
      final position = await Geolocator.getCurrentPosition().timeout(
        const Duration(seconds: 20),
      );
      if (!mounted) return;
      setState(() {
        _lat = position.latitude;
        _lng = position.longitude;
      });
    } catch (_) {
      if (mounted) {
        showAppSnackBar(context, context.tr('properties.form.gps.failed'));
      }
    } finally {
      if (mounted) setState(() => _locating = false);
    }
  }

  Future<void> _pickPhotos() async {
    if (_picking) return;
    final room = PropertyKinds.maxImages - _photoCount;
    if (room <= 0) {
      showAppSnackBar(
        context,
        context.tr('properties.form.tooManyPhotos', {
          'max': PropertyKinds.maxImages,
        }),
      );
      return;
    }

    setState(() => _picking = true);
    List<XFile> picked = const <XFile>[];
    try {
      picked = await ImagePicker().pickMultiImage(
        imageQuality: 85,
        maxWidth: 2400,
      );
    } catch (_) {
      if (!mounted) return;
      showAppSnackBar(context, context.tr('properties.form.pickerFailed'));
    } finally {
      if (mounted) setState(() => _picking = false);
    }
    if (picked.isEmpty || !mounted) return;

    var skippedLarge = false;
    var skippedExtra = false;
    final added = <File>[];
    for (final photo in picked) {
      if (added.length >= room) {
        skippedExtra = true;
        break;
      }
      final file = File(photo.path);
      int bytes;
      try {
        bytes = await file.length();
      } catch (_) {
        continue;
      }
      if (bytes > PropertyKinds.maxImageBytes) {
        skippedLarge = true;
        continue;
      }
      added.add(file);
    }
    if (!mounted) return;

    setState(() => _newImages.addAll(added));
    if (skippedLarge) {
      showAppSnackBar(context, context.tr('properties.form.photoTooLarge'));
    } else if (skippedExtra) {
      showAppSnackBar(
        context,
        context.tr('properties.form.tooManyPhotos', {
          'max': PropertyKinds.maxImages,
        }),
      );
    }
  }

  Future<void> _save() async {
    final service = context.read<PropertyService>();
    if (service.isSaving) return;
    if (!(_formKey.currentState?.validate() ?? false)) return;

    final existing = widget.existing;
    final priceMinor = ((_parsePrice(_price.text) ?? 0) * 100).round();
    final rooms = _hasRooms;

    final fields = <String, String>{
      'title': _title.text.trim(),
      'description': _description.text.trim(),
      'listing_type': _listingType,
      'property_type': _propertyType,
      'price': '$priceMinor',
      'city': _city.text.trim(),
      'district': _district.text.trim(),
      'address': _address.text.trim(),
      'surface_m2': _surface.text.trim(),
      'land_area_m2': _landArea.text.trim(),
      'bedrooms': rooms ? _bedrooms.text.trim() : '',
      'bathrooms': rooms ? _bathrooms.text.trim() : '',
      'floor': rooms ? _floor.text.trim() : '',
      'year_built': rooms ? _yearBuilt.text.trim() : '',
      // Building-only details (cleared for land) and land-only details.
      'living_area_m2': rooms ? _livingArea.text.trim() : '',
      'living_rooms': rooms ? _livingRooms.text.trim() : '',
      'floors_total': rooms ? _floorsTotal.text.trim() : '',
      'parking_spaces': rooms ? _parking.text.trim() : '',
      'condition': rooms ? (_condition ?? '') : '',
      'available_from': _availableFrom == null ? '' : _isoDate(_availableFrom!),
      'land_use': rooms ? '' : (_landUse ?? ''),
      'frontage_m': rooms ? '' : _frontage.text.trim(),
      'road_access': rooms ? '' : (_roadAccess ? '1' : '0'),
      'urban_info': rooms ? '' : _urbanInfo.text.trim(),
      // GPS position of the listing (empty clears it).
      'lat': _lat == null || _lng == null ? '' : '$_lat',
      'lng': _lat == null || _lng == null ? '' : '$_lng',
    };

    final ok = await service.save(
      id: existing?.id,
      fields: fields,
      amenities: [
        for (final a in PropertyKinds.amenities)
          if (_amenities.contains(a)) a,
      ],
      newImages: List<File>.of(_newImages),
      removeImageIds: _removedIds.toList(),
    );
    if (!mounted) return;

    if (ok) {
      showAppSnackBar(context, context.tr('properties.form.saved'));
      Navigator.of(context).pop();
    } else {
      showAppSnackBar(
        context,
        service.saveError ?? context.tr('properties.form.saveFailed'),
      );
    }
  }

  Widget _chipGroup({
    required List<String> values,
    required String selected,
    required String Function(String) label,
    required ValueChanged<String> onSelected,
    required bool enabled,
  }) {
    return Wrap(
      spacing: AppSpacing.sm,
      runSpacing: AppSpacing.sm,
      children: [
        for (final value in values)
          UiChoicePill(
            label: label(value),
            selected: selected == value,
            onTap: enabled ? () => onSelected(value) : null,
          ),
      ],
    );
  }

  Widget _numberField({
    required String labelKey,
    required TextEditingController controller,
    required String? Function(String?) validator,
    required bool enabled,
    TextInputAction action = TextInputAction.next,
  }) {
    return AppTextField(
      label: context.tr(labelKey),
      controller: controller,
      keyboardType: TextInputType.number,
      textInputAction: action,
      ltr: true,
      enabled: enabled,
      inputFormatters: [FilteringTextInputFormatter.digitsOnly],
      validator: validator,
    );
  }

  Widget _photoTile({
    required Widget image,
    required String tooltip,
    required VoidCallback? onRemove,
  }) {
    return SizedBox(
      height: 88,
      width: 88,
      child: Stack(
        children: [
          Positioned.fill(
            child: ClipRRect(
              borderRadius: BorderRadius.circular(AppRadius.md),
              child: image,
            ),
          ),
          PositionedDirectional(
            top: 2,
            end: 2,
            child: Material(
              color: Colors.black54,
              shape: const CircleBorder(),
              child: InkWell(
                customBorder: const CircleBorder(),
                onTap: onRemove,
                child: Tooltip(
                  message: tooltip,
                  child: const Padding(
                    padding: EdgeInsets.all(4),
                    child: Icon(Icons.close, size: 16, color: Colors.white),
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final service = context.watch<PropertyService>();
    final saving = service.isSaving;
    final isRent = _listingType == PropertyKinds.rent;
    final rooms = _hasRooms;
    final currency =
        widget.existing?.currency.isNotEmpty == true
        ? widget.existing!.currency
        : (service.currency ?? Money.currencyCode);
    final removeLabel = context.tr('properties.form.removePhoto');

    final placeholder = Container(
      color: AppColors.surfaceSoft,
      child: const Icon(
        Icons.broken_image_outlined,
        color: AppColors.textSecondary,
      ),
    );

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: Text(
          context.tr(
            widget.existing == null
                ? 'properties.form.addTitle'
                : 'properties.form.editTitle',
          ),
        ),
      ),
      body: SafeArea(
        child: Form(
          key: _formKey,
          child: ListView(
            keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
            padding: const EdgeInsets.all(AppSpacing.page),
            children: [
              UiFormSection(
                number: 1,
                title: context.tr('properties.form.section.offer'),
                child: _chipGroup(
                  values: PropertyKinds.listingTypes,
                  selected: _listingType,
                  label: (v) => context.tr('properties.listing.$v'),
                  onSelected: (v) => setState(() => _listingType = v),
                  enabled: !saving,
                ),
              ),
              const SizedBox(height: AppSpacing.lg),
              UiFormSection(
                number: 2,
                title: context.tr('properties.form.section.property'),
                child: _chipGroup(
                  values: PropertyKinds.types,
                  selected: _propertyType,
                  label: (v) => context.tr('properties.type.$v'),
                  onSelected: (v) => setState(() => _propertyType = v),
                  enabled: !saving,
                ),
              ),
              const SizedBox(height: AppSpacing.lg),
              UiFormSection(
                number: 3,
                title: context.tr('properties.form.section.details'),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    AppTextField(
                      label: context.tr('properties.form.title'),
                      controller: _title,
                      textCapitalization: TextCapitalization.sentences,
                      textInputAction: TextInputAction.next,
                      enabled: !saving,
                      validator: (value) => (value ?? '').trim().length < 5
                          ? context.tr('properties.form.error.title')
                          : null,
                    ),
                    const SizedBox(height: AppSpacing.md),
                    AppTextField(
                      label: context.tr('properties.form.description'),
                      controller: _description,
                      textCapitalization: TextCapitalization.sentences,
                      keyboardType: TextInputType.multiline,
                      minLines: 4,
                      maxLines: 10,
                      enabled: !saving,
                      validator: (value) => (value ?? '').trim().length < 20
                          ? context.tr('properties.form.error.description')
                          : null,
                    ),
                    const SizedBox(height: AppSpacing.md),
                    AppTextField(
                      label: context.tr(
                        isRent
                            ? 'properties.form.priceRent'
                            : 'properties.form.price',
                      ),
                      controller: _price,
                      prefixIcon: Icons.payments_outlined,
                      suffixText: currency.toUpperCase() == 'MAD' ? 'DH' : currency,
                      ltr: true,
                      keyboardType: const TextInputType.numberWithOptions(
                        decimal: true,
                      ),
                      textInputAction: TextInputAction.next,
                      inputFormatters: [
                        FilteringTextInputFormatter.allow(RegExp(r'[0-9.,]')),
                      ],
                      enabled: !saving,
                      validator: _validatePrice,
                    ),
                  ],
                ),
              ),
              const SizedBox(height: AppSpacing.lg),
              UiFormSection(
                number: 4,
                title: context.tr('properties.form.section.location'),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    AppTextField(
                      label: context.tr('properties.form.city'),
                      controller: _city,
                      prefixIcon: Icons.place_outlined,
                      textCapitalization: TextCapitalization.words,
                      textInputAction: TextInputAction.next,
                      enabled: !saving,
                      validator: (value) => (value ?? '').trim().isEmpty
                          ? context.tr('validators.required')
                          : null,
                    ),
                    const SizedBox(height: AppSpacing.md),
                    AppTextField(
                      label: context.tr('properties.form.district'),
                      controller: _district,
                      textCapitalization: TextCapitalization.words,
                      textInputAction: TextInputAction.next,
                      enabled: !saving,
                    ),
                    const SizedBox(height: AppSpacing.md),
                    AppTextField(
                      label: context.tr('properties.form.address'),
                      controller: _address,
                      textCapitalization: TextCapitalization.sentences,
                      textInputAction: TextInputAction.next,
                      enabled: !saving,
                    ),
                  ],
                ),
              ),
              const SizedBox(height: AppSpacing.lg),
              UiFormSection(
                number: 5,
                title: context.tr('properties.form.section.features'),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    _numberField(
                      labelKey: 'properties.form.surface',
                      controller: _surface,
                      validator: _optionalInt(1, 1000000),
                      enabled: !saving,
                    ),
                    const SizedBox(height: AppSpacing.md),
                    _numberField(
                      labelKey: 'properties.form.landArea',
                      controller: _landArea,
                      validator: _validateLandArea,
                      enabled: !saving,
                    ),
                    if (rooms) ...[
                      const SizedBox(height: AppSpacing.md),
                      _numberField(
                        labelKey: 'properties.form.livingArea',
                        controller: _livingArea,
                        validator: _optionalInt(1, 1000000),
                        enabled: !saving,
                      ),
                      const SizedBox(height: AppSpacing.md),
                      _numberField(
                        labelKey: 'properties.form.livingRooms',
                        controller: _livingRooms,
                        validator: _optionalInt(0, 50),
                        enabled: !saving,
                      ),
                      const SizedBox(height: AppSpacing.md),
                      _numberField(
                        labelKey: 'properties.form.bedrooms',
                        controller: _bedrooms,
                        validator: _optionalInt(0, 50),
                        enabled: !saving,
                      ),
                      const SizedBox(height: AppSpacing.md),
                      _numberField(
                        labelKey: 'properties.form.bathrooms',
                        controller: _bathrooms,
                        validator: _optionalInt(0, 50),
                        enabled: !saving,
                      ),
                      const SizedBox(height: AppSpacing.md),
                      _numberField(
                        labelKey: 'properties.form.floor',
                        controller: _floor,
                        validator: _optionalInt(0, 200),
                        enabled: !saving,
                      ),
                      const SizedBox(height: AppSpacing.md),
                      _numberField(
                        labelKey: 'properties.form.floorsTotal',
                        controller: _floorsTotal,
                        validator: _optionalInt(0, 200),
                        enabled: !saving,
                      ),
                      const SizedBox(height: AppSpacing.md),
                      _numberField(
                        labelKey: 'properties.form.parking',
                        controller: _parking,
                        validator: _optionalInt(0, 100),
                        enabled: !saving,
                      ),
                      const SizedBox(height: AppSpacing.md),
                      _numberField(
                        labelKey: 'properties.form.yearBuilt',
                        controller: _yearBuilt,
                        validator: _optionalInt(1800, DateTime.now().year + 5),
                        enabled: !saving,
                        action: TextInputAction.done,
                      ),
                      const SizedBox(height: AppSpacing.md),
                      Text(
                        context.tr('properties.form.condition'),
                        style: const TextStyle(color: AppColors.textSecondary),
                      ),
                      const SizedBox(height: AppSpacing.sm),
                      Wrap(
                        spacing: AppSpacing.sm,
                        runSpacing: AppSpacing.sm,
                        children: [
                          for (final c in PropertyKinds.conditions)
                            UiChoicePill(
                              label: context.tr('properties.condition.$c'),
                              selected: _condition == c,
                              onTap: saving
                                  ? null
                                  : () => setState(
                                      () => _condition = _condition == c ? null : c,
                                    ),
                            ),
                        ],
                      ),
                    ] else ...[
                      const SizedBox(height: AppSpacing.md),
                      Text(
                        context.tr('properties.form.landUse'),
                        style: const TextStyle(color: AppColors.textSecondary),
                      ),
                      const SizedBox(height: AppSpacing.sm),
                      Wrap(
                        spacing: AppSpacing.sm,
                        runSpacing: AppSpacing.sm,
                        children: [
                          for (final u in PropertyKinds.landUses)
                            UiChoicePill(
                              label: context.tr('properties.landUse.$u'),
                              selected: _landUse == u,
                              onTap: saving
                                  ? null
                                  : () => setState(
                                      () => _landUse = _landUse == u ? null : u,
                                    ),
                            ),
                        ],
                      ),
                      const SizedBox(height: AppSpacing.md),
                      _numberField(
                        labelKey: 'properties.form.frontage',
                        controller: _frontage,
                        validator: _optionalInt(1, 100000),
                        enabled: !saving,
                      ),
                      SwitchListTile(
                        contentPadding: EdgeInsets.zero,
                        title: Text(context.tr('properties.form.roadAccess')),
                        value: _roadAccess,
                        onChanged: saving
                            ? null
                            : (on) => setState(() => _roadAccess = on),
                      ),
                      AppTextField(
                        label: context.tr('properties.form.urbanInfo'),
                        controller: _urbanInfo,
                        textCapitalization: TextCapitalization.sentences,
                        keyboardType: TextInputType.multiline,
                        minLines: 2,
                        maxLines: 5,
                        enabled: !saving,
                      ),
                    ],
                    const SizedBox(height: AppSpacing.md),
                    OutlinedButton.icon(
                      onPressed: saving ? null : _pickAvailableFrom,
                      icon: const Icon(Icons.event_outlined),
                      label: Text(
                        _availableFrom == null
                            ? context.tr('properties.form.availableFrom')
                            : '${context.tr('properties.form.availableFrom')}: ${_isoDate(_availableFrom!)}',
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: AppSpacing.lg),
              UiFormSection(
                number: 6,
                title: context.tr('properties.form.section.gps'),
                child: Row(
                  children: [
                    const Icon(Icons.my_location, color: AppColors.primary),
                    const SizedBox(width: AppSpacing.md),
                    Expanded(
                      child: Text(
                        _lat != null && _lng != null
                            ? '${_lat!.toStringAsFixed(5)}, ${_lng!.toStringAsFixed(5)}'
                            : context.tr('properties.form.gps.none'),
                      ),
                    ),
                    TextButton(
                      onPressed: (saving || _locating) ? null : _useCurrentLocation,
                      child: _locating
                          ? const SizedBox(
                              width: 18,
                              height: 18,
                              child: CircularProgressIndicator(strokeWidth: 2),
                            )
                          : Text(context.tr('properties.form.gps.use')),
                    ),
                    if (_lat != null)
                      IconButton(
                        tooltip: context.tr('properties.form.gps.clear'),
                        icon: const Icon(Icons.close),
                        onPressed: saving
                            ? null
                            : () => setState(() {
                                _lat = null;
                                _lng = null;
                              }),
                      ),
                  ],
                ),
              ),
              const SizedBox(height: AppSpacing.lg),
              UiFormSection(
                number: 7,
                title: context.tr('properties.form.section.amenities'),
                child: Wrap(
                  spacing: AppSpacing.sm,
                  runSpacing: AppSpacing.sm,
                  children: [
                    for (final a in PropertyKinds.amenities)
                      UiChoicePill(
                        label: context.tr('properties.amenity.$a'),
                        selected: _amenities.contains(a),
                        icon: _amenities.contains(a) ? Icons.check : null,
                        onTap: saving
                            ? null
                            : () => setState(() {
                                if (_amenities.contains(a)) {
                                  _amenities.remove(a);
                                } else {
                                  _amenities.add(a);
                                }
                              }),
                      ),
                  ],
                ),
              ),
              const SizedBox(height: AppSpacing.lg),
              UiFormSection(
                number: 8,
                title: context.tr('properties.form.section.photos'),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      context.tr('properties.form.photosHint', {
                        'n': _photoCount,
                        'max': PropertyKinds.maxImages,
                      }),
                      style: const TextStyle(color: AppColors.textSecondary),
                    ),
                    const SizedBox(height: AppSpacing.md),
                    Wrap(
                      spacing: AppSpacing.sm,
                      runSpacing: AppSpacing.sm,
                      children: [
                        for (final image in _existingImages)
                          if (!_removedIds.contains(image.id))
                            _photoTile(
                              image: Image.network(
                                image.url,
                                fit: BoxFit.cover,
                                errorBuilder: (_, _, _) => placeholder,
                              ),
                              tooltip: removeLabel,
                              onRemove: saving
                                  ? null
                                  : () => setState(
                                      () => _removedIds.add(image.id),
                                    ),
                            ),
                        for (final file in _newImages)
                          _photoTile(
                            image: Image.file(
                              file,
                              fit: BoxFit.cover,
                              errorBuilder: (_, _, _) => placeholder,
                            ),
                            tooltip: removeLabel,
                            onRemove: saving
                                ? null
                                : () => setState(() => _newImages.remove(file)),
                          ),
                      ],
                    ),
                    const SizedBox(height: AppSpacing.md),
                    PrimaryButton(
                      label: context.tr('properties.form.addPhotos'),
                      icon: Icons.add_photo_alternate_outlined,
                      outlined: true,
                      isLoading: _picking,
                      onPressed: saving ? null : _pickPhotos,
                    ),
                  ],
                ),
              ),
              const SizedBox(height: AppSpacing.xl),
              PrimaryButton(
                label: context.tr('properties.form.save'),
                isLoading: saving,
                onPressed: _save,
              ),
            ],
          ),
        ),
      ),
    );
  }
}

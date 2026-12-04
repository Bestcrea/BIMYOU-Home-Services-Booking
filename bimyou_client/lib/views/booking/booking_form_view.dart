import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../helper/auth_gate.dart';
import '../../helper/extension/context_extension.dart';
import '../../helper/money.dart';
import '../../l10n/l10n.dart';
import '../../models/booking.dart';
import '../../models/tradesperson_service.dart';
import '../../services/booking_service.dart';
import '../../services/profile_service.dart';
import '../../shared/ui/category_glyph.dart';
import '../../shared/ui/ui_kit.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../../utils/components/app_text_field.dart';
import '../../utils/components/form_validators.dart';
import '../../utils/components/location_field.dart';
import '../../utils/components/primary_button.dart';
import '../../utils/components/user_avatar.dart';
import '../bookings/booking_detail_view.dart';

/// Request a specific tradesperson for one of their listed services.
/// No map picker for the job address — same "use current location" via
/// geolocator as the rest of this app; the address text field is what
/// actually reaches the pro, lat/lng are best-effort for distance/routing.
class BookingFormView extends StatefulWidget {
  const BookingFormView({
    super.key,
    required this.tradespersonId,
    required this.tradespersonName,
    required this.services,
  });

  final int tradespersonId;
  final String tradespersonName;
  final List<TradespersonService> services;

  /// Opens the booking form for this professional. Requesting a booking needs
  /// an account: a guest is taken through the sign-in gate first and, once
  /// signed in, lands straight in the form (no second tap).
  static Future<void> open(
    BuildContext context, {
    required int tradespersonId,
    required String tradespersonName,
    required List<TradespersonService> services,
  }) async {
    final signedIn = await AuthGate.require(
      context,
      reasonKey: 'auth.gate.book',
    );
    if (!signedIn || !context.mounted) return;
    await context.toPage<void>(
      BookingFormView(
        tradespersonId: tradespersonId,
        tradespersonName: tradespersonName,
        services: services,
      ),
    );
  }

  @override
  State<BookingFormView> createState() => _BookingFormViewState();
}

class _BookingFormViewState extends State<BookingFormView> {
  final _formKey = GlobalKey<FormState>();
  final _descriptionController = TextEditingController();
  late final TextEditingController _addressController;

  int? _categoryId;
  double? _lat;
  double? _lng;
  bool _showLocationError = false;
  DateTime _scheduledAt = DateTime.now().add(const Duration(days: 1));

  late final ProfileService _profileService;

  @override
  void initState() {
    super.initState();
    _categoryId = widget.services.isNotEmpty
        ? widget.services.first.categoryId
        : null;
    _profileService = context.read<ProfileService>();
    final profile = _profileService.profile;
    _addressController = TextEditingController(
      text: profile?.defaultAddress ?? '',
    );
    _lat = profile?.defaultLat;
    _lng = profile?.defaultLng;
    // Right after a guest signed in to book, the saved address is still being
    // loaded: fill it in when it arrives (never over what the user typed).
    _profileService.addListener(_applyProfileDefaults);
  }

  void _applyProfileDefaults() {
    final profile = _profileService.profile;
    if (profile == null || !mounted) return;
    final untouched =
        _addressController.text.trim().isEmpty && _lat == null && _lng == null;
    if (!untouched) return;
    setState(() {
      _addressController.text = profile.defaultAddress ?? '';
      _lat = profile.defaultLat;
      _lng = profile.defaultLng;
    });
  }

  @override
  void dispose() {
    _profileService.removeListener(_applyProfileDefaults);
    _descriptionController.dispose();
    _addressController.dispose();
    super.dispose();
  }

  Future<void> _pickDate() async {
    final now = DateTime.now();
    final date = await showDatePicker(
      context: context,
      initialDate: _scheduledAt.isBefore(now) ? now : _scheduledAt,
      firstDate: now,
      lastDate: now.add(const Duration(days: 180)),
    );
    if (date == null || !mounted) return;

    setState(() {
      _scheduledAt = DateTime(
        date.year,
        date.month,
        date.day,
        _scheduledAt.hour,
        _scheduledAt.minute,
      );
    });
  }

  Future<void> _pickTime() async {
    final time = await showTimePicker(
      context: context,
      initialTime: TimeOfDay.fromDateTime(_scheduledAt),
    );
    if (time == null || !mounted) return;

    setState(() {
      _scheduledAt = DateTime(
        _scheduledAt.year,
        _scheduledAt.month,
        _scheduledAt.day,
        time.hour,
        time.minute,
      );
    });
  }

  void _showMessage(String message) {
    ScaffoldMessenger.of(
      context,
    ).showSnackBar(SnackBar(content: Text(message)));
  }

  Future<void> _submit() async {
    final bookings = context.read<BookingService>();
    if (bookings.isCreating) return;

    final formOk = _formKey.currentState?.validate() ?? false;
    final hasLocation = _lat != null && _lng != null;
    setState(() => _showLocationError = !hasLocation);
    if (!formOk || !hasLocation) return;

    final categoryId = _categoryId;
    if (categoryId == null) {
      _showMessage(context.tr('booking.form.choose_service'));
      return;
    }
    if (!_scheduledAt.isAfter(DateTime.now())) {
      _showMessage(context.tr('booking.form.choose_future'));
      return;
    }

    final booking = await bookings.createBooking(
      categoryId: categoryId,
      tradespersonId: widget.tradespersonId,
      description: _descriptionController.text.trim(),
      address: _addressController.text.trim(),
      lat: _lat!,
      lng: _lng!,
      scheduledAt: _scheduledAt,
    );

    if (!mounted) return;

    if (booking != null) {
      context.replacePage<void, void>(BookingDetailView(bookingId: booking.id));
    } else if (bookings.createError != null) {
      _showMessage(bookings.createError!);
    }
  }

  /// Price of [s] for the summary: amount (always left-to-right) plus a
  /// translated unit, or "quote on request".
  Widget _priceView(BuildContext context, TradespersonService s) {
    final style = AppTheme.textStyle(
      context,
      fontSize: 15,
      fontWeight: FontWeight.w700,
      color: AppColors.primary,
    );
    final String? suffixKey;
    switch (s.priceType) {
      case 'hourly':
        suffixKey = 'booking.price.per_hour';
      case 'fixed':
        suffixKey = 'booking.price.fixed';
      default:
        suffixKey = null;
    }
    if (suffixKey == null) {
      return Text(
        context.tr('booking.price.quote'),
        textAlign: TextAlign.end,
        style: style,
      );
    }
    return Wrap(
      alignment: WrapAlignment.end,
      crossAxisAlignment: WrapCrossAlignment.center,
      spacing: AppSpacing.xs,
      children: [
        Text(
          Money.format(s.basePrice),
          textDirection: TextDirection.ltr,
          style: style,
        ),
        Text(
          context.tr(suffixKey),
          style: AppTheme.textStyle(
            context,
            fontSize: 13,
            color: AppColors.textSecondary,
          ),
        ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final creating = context.watch<BookingService>().isCreating;
    final selectedServices = widget.services
        .where((s) => s.categoryId == _categoryId)
        .toList();
    final TradespersonService? selected = selectedServices.isEmpty
        ? null
        : selectedServices.first;
    final serviceFallback = context.tr('booking.form.service');

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(title: Text(context.tr('booking.form.title'))),
      body: SafeArea(
        child: Form(
          key: _formKey,
          child: ListView(
            keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
            padding: const EdgeInsets.all(AppSpacing.page),
            children: [
              UiCard(
                shadow: true,
                padding: const EdgeInsets.all(AppSpacing.md),
                child: Row(
                  children: [
                    UserAvatar(name: widget.tradespersonName, radius: 28),
                    const SizedBox(width: AppSpacing.md),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            context.tr('booking.form.with_pro', {
                              'name': widget.tradespersonName,
                            }),
                            maxLines: 2,
                            overflow: TextOverflow.ellipsis,
                            style: AppTheme.textStyle(
                              context,
                              fontSize: 18,
                              fontWeight: FontWeight.w800,
                              color: AppColors.navy,
                              height: 1.25,
                            ),
                          ),
                          const SizedBox(height: 3),
                          Text(
                            context.tr('booking.form.subtitle'),
                            style: AppTheme.textStyle(
                              context,
                              fontSize: 13,
                              color: AppColors.textSecondary,
                              height: 1.35,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: AppSpacing.xl),
              UiFormSection(
                number: 1,
                title: context.tr('booking.form.service'),
                child: Wrap(
                  spacing: AppSpacing.sm,
                  runSpacing: AppSpacing.sm,
                  children: [
                    for (final s in widget.services)
                      UiChoicePill(
                        label: s.category?.name ?? serviceFallback,
                        kind: categoryIconKind(
                          s.category?.slug ?? '',
                          s.category?.name ?? '',
                        ),
                        selected: _categoryId == s.categoryId,
                        onTap: creating
                            ? null
                            : () => setState(() => _categoryId = s.categoryId),
                      ),
                  ],
                ),
              ),
              const SizedBox(height: AppSpacing.lg),
              UiFormSection(
                number: 2,
                title: context.tr('booking.form.details'),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    AppTextField(
                      label: context.tr('booking.form.description'),
                      controller: _descriptionController,
                      prefixIcon: Icons.notes_outlined,
                      maxLines: 5,
                      minLines: 3,
                      keyboardType: TextInputType.multiline,
                      textCapitalization: TextCapitalization.sentences,
                      enabled: !creating,
                      validator: FormValidators.notEmpty(
                        context.tr('booking.form.description_required'),
                      ),
                    ),
                    const SizedBox(height: AppSpacing.lg),
                    AppTextField(
                      label: context.tr('booking.form.address'),
                      controller: _addressController,
                      prefixIcon: Icons.location_on_outlined,
                      maxLines: 3,
                      minLines: 2,
                      keyboardType: TextInputType.streetAddress,
                      textCapitalization: TextCapitalization.words,
                      autofillHints: const [AutofillHints.fullStreetAddress],
                      enabled: !creating,
                      validator: FormValidators.notEmpty(
                        context.tr('booking.form.address_required'),
                      ),
                    ),
                    const SizedBox(height: AppSpacing.md),
                    CurrentLocationField(
                      hasLocation: _lat != null && _lng != null,
                      errorText:
                          _showLocationError && (_lat == null || _lng == null)
                          ? context.tr('booking.form.location_required')
                          : null,
                      onLocated: (lat, lng) => setState(() {
                        _lat = lat;
                        _lng = lng;
                        _showLocationError = false;
                      }),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: AppSpacing.lg),
              UiFormSection(
                number: 3,
                title: context.tr('booking.form.when'),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Expanded(
                      child: _PickerTile(
                        icon: Icons.event_outlined,
                        label: context.tr('booking.form.date'),
                        value: formatBookingDay(_scheduledAt),
                        onTap: creating ? null : _pickDate,
                      ),
                    ),
                    const SizedBox(width: AppSpacing.md),
                    Expanded(
                      child: _PickerTile(
                        icon: Icons.schedule_outlined,
                        label: context.tr('booking.form.time'),
                        value: formatBookingTime(_scheduledAt),
                        onTap: creating ? null : _pickTime,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: AppSpacing.lg),
              UiFormSection(
                number: 4,
                title: context.tr('booking.form.summary'),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    _SummaryRow(
                      label: context.tr('booking.form.summary.pro'),
                      child: Text(
                        widget.tradespersonName,
                        textAlign: TextAlign.end,
                        style: AppTheme.textStyle(
                          context,
                          fontSize: 14,
                          fontWeight: FontWeight.w500,
                          color: AppColors.navy,
                        ),
                      ),
                    ),
                    if (selected != null) ...[
                      _SummaryRow(
                        label: context.tr('booking.form.service'),
                        child: Text(
                          selected.category?.name ?? serviceFallback,
                          textAlign: TextAlign.end,
                          style: AppTheme.textStyle(
                            context,
                            fontSize: 14,
                            fontWeight: FontWeight.w500,
                            color: AppColors.navy,
                          ),
                        ),
                      ),
                    ],
                    _SummaryRow(
                      label: context.tr('booking.form.when'),
                      child: Text(
                        formatBookingDate(_scheduledAt),
                        textAlign: TextAlign.end,
                        style: AppTheme.textStyle(
                          context,
                          fontSize: 14,
                          fontWeight: FontWeight.w500,
                          color: AppColors.navy,
                        ),
                      ),
                    ),
                    if (selected != null)
                      _SummaryRow(
                        label: context.tr('booking.form.summary.price'),
                        child: _priceView(context, selected),
                      ),
                    const SizedBox(height: AppSpacing.xs),
                    Row(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Icon(
                          Icons.lock_outline_rounded,
                          size: 18,
                          color: AppColors.gold,
                        ),
                        const SizedBox(width: AppSpacing.sm),
                        Expanded(
                          child: Text(
                            context.tr('booking.form.summary.note'),
                            style: AppTheme.textStyle(
                              context,
                              fontSize: 12,
                              color: AppColors.textSecondary,
                              height: 1.4,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
              const SizedBox(height: AppSpacing.xl),
              PrimaryButton(
                label: context.tr('booking.form.send'),
                isLoading: creating,
                onPressed: _submit,
              ),
            ],
          ),
        ),
      ),
    );
  }
}

/// Rounded, field-like tile that opens a date or time picker.
class _PickerTile extends StatelessWidget {
  const _PickerTile({
    required this.icon,
    required this.label,
    required this.value,
    required this.onTap,
  });

  final IconData icon;
  final String label;
  final String value;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final radius = BorderRadius.circular(AppRadius.control);
    return Semantics(
      button: true,
      label: '$label: $value',
      excludeSemantics: true,
      onTap: onTap,
      child: Container(
        decoration: BoxDecoration(
          color: AppColors.surfaceSoft,
          borderRadius: radius,
          border: Border.all(color: AppColors.border),
        ),
        child: Material(
          color: Colors.transparent,
          borderRadius: radius,
          clipBehavior: Clip.antiAlias,
          child: InkWell(
            onTap: onTap,
            child: Padding(
              padding: const EdgeInsets.symmetric(
                horizontal: AppSpacing.md,
                vertical: AppSpacing.md,
              ),
              child: Row(
                children: [
                  Icon(icon, size: 22, color: AppColors.primary),
                  const SizedBox(width: AppSpacing.sm),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          label,
                          style: AppTheme.textStyle(
                            context,
                            fontSize: 12,
                            color: AppColors.textSecondary,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          uiBidi(value),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: AppTheme.textStyle(
                            context,
                            fontSize: 14,
                            fontWeight: FontWeight.w700,
                            color: AppColors.navy,
                          ),
                        ),
                      ],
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

/// "Label ........ value" line of the summary card.
class _SummaryRow extends StatelessWidget {
  const _SummaryRow({required this.label, required this.child});

  final String label;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: AppSpacing.md),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label,
            style: AppTheme.textStyle(
              context,
              fontSize: 13,
              color: AppColors.textSecondary,
            ),
          ),
          const SizedBox(width: AppSpacing.md),
          Expanded(
            child: Align(
              alignment: AlignmentDirectional.centerEnd,
              child: child,
            ),
          ),
        ],
      ),
    );
  }
}

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:geolocator/geolocator.dart';
import 'package:provider/provider.dart';

import '../../l10n/l10n.dart';
import '../../models/tradesperson_profile.dart';
import '../../services/profile_service.dart';
import '../../themes/colors.dart';
import '../../../shared/ui/ui_kit.dart';
import '../../themes/spacing.dart';
import '../../utils/components/app_snack.dart';
import '../../utils/components/app_text_field.dart';
import '../../utils/components/confirm_dialog.dart';
import '../../utils/components/primary_button.dart';
import '../../utils/components/state_views.dart';

/// Edits bio / years of experience / service radius / location. The location
/// comes from the device GPS ("use my current location").
class EditProfileView extends StatefulWidget {
  const EditProfileView({super.key});

  @override
  State<EditProfileView> createState() => _EditProfileViewState();
}

class _EditProfileViewState extends State<EditProfileView> {
  bool _started = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) async {
      if (!mounted) return;
      final service = context.read<ProfileService>();
      if (service.profile == null) await service.load();
      if (!mounted) return;
      setState(() => _started = true);
    });
  }

  @override
  Widget build(BuildContext context) {
    final service = context.watch<ProfileService>();
    final profile = service.profile;

    final Widget body;
    if (profile != null) {
      body = _EditProfileForm(profile: profile);
    } else if (!_started || service.isLoading) {
      body = const LoadingView();
    } else {
      body = ErrorRetryView(
        message: service.error ?? context.tr('profile.edit.loadFailed'),
        onRetry: service.load,
        refreshable: true,
      );
    }

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(title: Text(context.tr('profile.edit.title'))),
      body: SafeArea(child: body),
    );
  }
}

class _EditProfileForm extends StatefulWidget {
  const _EditProfileForm({required this.profile});

  final TradespersonProfile profile;

  @override
  State<_EditProfileForm> createState() => _EditProfileFormState();
}

class _EditProfileFormState extends State<_EditProfileForm> {
  static const _minRadiusKm = 1.0;
  static const _maxRadiusKm = 100.0;

  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _bioController;
  late final TextEditingController _experienceController;
  late double _radiusKm;
  double? _lat;
  double? _lng;
  bool _locationChanged = false;
  bool _locating = false;

  /// True when something differs from the profile this form was opened with.
  bool get _hasUnsavedChanges {
    final profile = widget.profile;
    return _bioController.text.trim() != (profile.bio ?? '').trim() ||
        _experienceController.text.trim() !=
            profile.yearsExperience.toString() ||
        _radiusKm.round() != profile.serviceRadiusKm ||
        _locationChanged;
  }

  Future<void> _confirmDiscard() async {
    final discard = await showConfirmDialog(
      context,
      title: context.tr('profile.edit.discardTitle'),
      message: context.tr('profile.edit.discardMessage'),
      confirmLabel: context.tr('profile.edit.discardConfirm'),
      cancelLabel: context.tr('profile.edit.keepEditing'),
      destructive: true,
    );
    if (discard && mounted) Navigator.of(context).pop();
  }

  @override
  void initState() {
    super.initState();
    final profile = widget.profile;
    _bioController = TextEditingController(text: profile.bio ?? '');
    _experienceController = TextEditingController(
      text: profile.yearsExperience.toString(),
    );
    _radiusKm = profile.serviceRadiusKm
        .toDouble()
        .clamp(_minRadiusKm, _maxRadiusKm)
        .toDouble();
    _lat = profile.lat;
    _lng = profile.lng;
  }

  @override
  void dispose() {
    _bioController.dispose();
    _experienceController.dispose();
    super.dispose();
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
          showAppSnackBar(context, context.tr('profile.edit.locationDenied'));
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
        _locationChanged = true;
      });
    } catch (_) {
      if (mounted) {
        showAppSnackBar(context, context.tr('profile.edit.locationFailed'));
      }
    } finally {
      if (mounted) setState(() => _locating = false);
    }
  }

  Future<void> _save() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;

    final service = context.read<ProfileService>();
    if (service.isSavingProfile) return;

    final ok = await service.updateProfile(
      bio: _bioController.text.trim(),
      yearsExperience: int.tryParse(_experienceController.text.trim()),
      serviceRadiusKm: _radiusKm.round(),
      lat: _lat,
      lng: _lng,
    );

    if (!mounted) return;

    if (ok) {
      showAppSnackBar(context, context.tr('profile.edit.saved'));
      Navigator.of(context).pop();
    } else {
      showAppSnackBar(
        context,
        service.saveError ?? context.tr('profile.edit.saveFailed'),
      );
    }
  }

  String? _validateYears(String? value) {
    final text = value?.trim() ?? '';
    if (text.isEmpty) return context.tr('profile.edit.yearsRequired');
    final years = int.tryParse(text);
    if (years == null || years < 0 || years > 70) {
      return context.tr('profile.edit.yearsRange');
    }
    return null;
  }

  @override
  Widget build(BuildContext context) {
    final saving = context.watch<ProfileService>().isSavingProfile;
    final hasLocation = _lat != null && _lng != null;

    return PopScope(
      // Back with unsaved edits asks first; saving pops the screen directly.
      canPop: !_hasUnsavedChanges || saving,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop) _confirmDiscard();
      },
      child: Form(
        key: _formKey,
        onChanged: () => setState(() {}),
        child: ListView(
          keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
          padding: const EdgeInsets.all(AppSpacing.page),
          children: [
            UiFormSection(
              number: 1,
              title: context.tr('profile.edit.about'),
              child: Column(
                children: [
                  AppTextField(
                    label: context.tr('profile.edit.about'),
                    hintText: context.tr('profile.edit.aboutHint'),
                    controller: _bioController,
                    keyboardType: TextInputType.multiline,
                    textCapitalization: TextCapitalization.sentences,
                    minLines: 3,
                    maxLines: 6,
                  ),
                  const SizedBox(height: AppSpacing.lg),
                  AppTextField(
                    label: context.tr('profile.edit.years'),
                    controller: _experienceController,
                    keyboardType: TextInputType.number,
                    textInputAction: TextInputAction.done,
                    inputFormatters: [FilteringTextInputFormatter.digitsOnly],
                    validator: _validateYears,
                  ),
                ],
              ),
            ),
            const SizedBox(height: AppSpacing.lg),
            UiFormSection(
              number: 2,
              title: context.tr('profile.edit.radius', {'n': _radiusKm.round()}),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    context.tr('profile.edit.radiusHint'),
                    style: const TextStyle(color: AppColors.textSecondary),
                  ),
                  Slider(
                    value: _radiusKm,
                    min: _minRadiusKm,
                    max: _maxRadiusKm,
                    divisions: (_maxRadiusKm - _minRadiusKm).round(),
                    label: context.tr('profile.edit.radiusLabel', {
                      'n': _radiusKm.round(),
                    }),
                    semanticFormatterCallback: (v) => context.tr(
                      'profile.edit.radiusSemantic',
                      {'n': v.round()},
                    ),
                    onChanged: saving
                        ? null
                        : (v) => setState(() => _radiusKm = v),
                  ),
                ],
              ),
            ),
            const SizedBox(height: AppSpacing.lg),
            UiFormSection(
              number: 3,
              title: context.tr('profile.edit.location'),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    hasLocation
                        ? (_locationChanged
                              ? context.tr('profile.edit.locationUpdated')
                              : context.tr('profile.edit.locationSet'))
                        : context.tr('profile.edit.locationNone'),
                    style: const TextStyle(color: AppColors.textSecondary),
                  ),
                  const SizedBox(height: AppSpacing.md),
                  OutlinedButton.icon(
                    onPressed: (_locating || saving)
                        ? null
                        : _useCurrentLocation,
                    icon: _locating
                        ? const SizedBox(
                            height: 18,
                            width: 18,
                            child: CircularProgressIndicator(strokeWidth: 2),
                          )
                        : const Icon(Icons.my_location),
                    label: Text(
                      hasLocation
                          ? context.tr('profile.edit.locationUpdate')
                          : context.tr('profile.edit.locationUse'),
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: AppSpacing.xl),
            PrimaryButton(
              label: context.tr('profile.edit.save'),
              isLoading: saving,
              onPressed: _save,
            ),
          ],
        ),
      ),
    );
  }
}

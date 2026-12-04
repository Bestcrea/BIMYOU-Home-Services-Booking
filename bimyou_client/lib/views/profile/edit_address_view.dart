import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../l10n/l10n.dart';
import '../../services/profile_service.dart';
import '../../themes/colors.dart';
import '../../shared/ui/ui_kit.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../../utils/components/app_text_field.dart';
import '../../utils/components/form_validators.dart';
import '../../utils/components/location_field.dart';
import '../../utils/components/primary_button.dart';

/// Edits the client's default address/location, used to prefill new booking
/// requests. Same "use current location" via geolocator as the rest of this
/// app — no map picker (no Google Maps API key configured yet).
class EditAddressView extends StatefulWidget {
  const EditAddressView({super.key});

  @override
  State<EditAddressView> createState() => _EditAddressViewState();
}

class _EditAddressViewState extends State<EditAddressView> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _addressController;
  late final TextEditingController _cityController;
  double? _lat;
  double? _lng;

  @override
  void initState() {
    super.initState();
    final profile = context.read<ProfileService>().profile;
    _addressController = TextEditingController(
      text: profile?.defaultAddress ?? '',
    );
    _cityController = TextEditingController(text: profile?.defaultCity ?? '');
    _lat = profile?.defaultLat;
    _lng = profile?.defaultLng;
  }

  @override
  void dispose() {
    _addressController.dispose();
    _cityController.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    final service = context.read<ProfileService>();
    if (service.isSaving) return;
    if (!(_formKey.currentState?.validate() ?? false)) return;

    final ok = await service.update(
      defaultAddress: _addressController.text.trim(),
      defaultCity: _cityController.text.trim(),
      defaultLat: _lat,
      defaultLng: _lng,
    );

    if (!mounted) return;

    if (ok) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(context.tr('profile.address.success'))),
      );
      Navigator.of(context).pop();
    } else if (service.saveError != null) {
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(service.saveError!)));
    }
  }

  @override
  Widget build(BuildContext context) {
    final saving = context.watch<ProfileService>().isSaving;

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(title: Text(context.tr('profile.address.title'))),
      body: SafeArea(
        child: Form(
          key: _formKey,
          child: ListView(
            keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
            padding: const EdgeInsets.all(AppSpacing.page),
            children: [
              Text(
                context.tr('profile.address.intro'),
                style: AppTheme.textStyle(
                  context,
                  fontSize: 14,
                  color: AppColors.textSecondary,
                  height: 1.4,
                ),
              ),
              const SizedBox(height: AppSpacing.lg),
              UiFormSection(
                number: 1,
                title: context.tr('profile.address.title'),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    AppTextField(
                      label: context.tr('profile.address.label'),
                      prefixIcon: Icons.location_on_outlined,
                      controller: _addressController,
                      maxLines: 3,
                      minLines: 2,
                      keyboardType: TextInputType.streetAddress,
                      textCapitalization: TextCapitalization.words,
                      autofillHints: const [AutofillHints.fullStreetAddress],
                      enabled: !saving,
                      validator: FormValidators.notEmpty(
                        context.tr('profile.address.required'),
                      ),
                    ),
                    const SizedBox(height: AppSpacing.md),
                    AppTextField(
                      label: context.tr('auth.register.city'),
                      prefixIcon: Icons.location_city_outlined,
                      controller: _cityController,
                      textCapitalization: TextCapitalization.words,
                      autofillHints: const [AutofillHints.addressCity],
                      enabled: !saving,
                      validator: FormValidators.notEmpty(
                        context.tr('auth.register.city_required'),
                      ),
                    ),
                    const SizedBox(height: AppSpacing.md),
                    CurrentLocationField(
                      hasLocation: _lat != null && _lng != null,
                      onLocated: (lat, lng) => setState(() {
                        _lat = lat;
                        _lng = lng;
                      }),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: AppSpacing.xl),
              PrimaryButton(
                label: context.tr('common.save'),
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

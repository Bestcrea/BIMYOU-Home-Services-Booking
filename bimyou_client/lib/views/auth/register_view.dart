import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../app/app_mode.dart';
import '../../app/countries.dart';
import '../../app/phone_field.dart';
import '../../helper/app_config.dart';
import '../../helper/auth_gate.dart';
import '../../helper/extension/context_extension.dart';
import '../../l10n/l10n.dart';
import '../../services/auth_service.dart';
import '../../shared/ui/auth_layout.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../utils/components/app_text_field.dart';
import '../../utils/components/consent_checkbox.dart';
import '../../utils/components/form_validators.dart';
import '../../utils/components/language_switcher.dart';
import '../../utils/components/primary_button.dart';
import '../shell/landing_view.dart';

/// Client sign-up in three short steps, same fields and rules as the website:
///  1. you: last and first name, phone number (country picker), e-mail;
///  2. where: address and city;
///  3. security: password, confirmation and the privacy consent.
///
/// Each step is validated before moving on. There is no code to confirm: the
/// account is created and signed in as soon as the last step is submitted.
class RegisterView extends StatefulWidget {
  const RegisterView({super.key});

  @override
  State<RegisterView> createState() => _RegisterViewState();
}

class _RegisterViewState extends State<RegisterView> {
  static const int _stepCount = 3;

  final _formKeys = List.generate(_stepCount, (_) => GlobalKey<FormState>());
  final _nameController = TextEditingController();
  final _phoneController = TextEditingController();
  final _emailController = TextEditingController();
  final _addressController = TextEditingController();
  final _cityController = TextEditingController();
  final _passwordController = TextEditingController();
  final _confirmController = TextEditingController();

  Country _country = Countries.morocco;
  bool _consent = false;
  int _step = 0;

  @override
  void dispose() {
    _nameController.dispose();
    _phoneController.dispose();
    _emailController.dispose();
    _addressController.dispose();
    _cityController.dispose();
    _passwordController.dispose();
    _confirmController.dispose();
    super.dispose();
  }

  void _back() {
    if (_step == 0) return;
    setState(() {
      // The consent box is rebuilt unticked when step 3 is shown again.
      if (_step == _stepCount - 1) _consent = false;
      _step--;
    });
  }

  Future<void> _next() async {
    final auth = context.read<AuthService>();
    if (auth.isLoading) return;
    if (!(_formKeys[_step].currentState?.validate() ?? false)) return;

    if (_step < _stepCount - 1) {
      FocusScope.of(context).unfocus();
      setState(() => _step++);
      return;
    }
    await _submit(auth);
  }

  Future<void> _submit(AuthService auth) async {
    final ok = await auth.registerClient(
      name: _nameController.text.trim(),
      email: _emailController.text.trim(),
      phone: PhoneNumbers.compose(_country, _phoneController.text),
      address: _addressController.text.trim(),
      city: _cityController.text.trim(),
      password: _passwordController.text,
      passwordConfirmation: _confirmController.text,
      privacyConsent: _consent,
    );

    if (!mounted) return;

    if (ok) {
      // The account is created and signed in (no code to confirm). Opened
      // from a gated action: pop back to it and let it continue; otherwise
      // start at Home.
      if (!AuthGate.complete(context)) {
        context.replacePage<void, void>(const LandingView());
      }
    } else if (auth.error != null) {
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(auth.error!)));
    }
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthService>();
    final enabled = !auth.isLoading;
    final last = _step == _stepCount - 1;

    return PopScope(
      canPop: _step == 0,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop) _back();
      },
      child: RegisterPageLayout(
        languageSwitcher: const LanguageSwitcher(),
        onBack: _step == 0 ? null : _back,
        roleTabs: AuthRoleTabs(
          current: AppMode.client,
          onChanged: (mode) =>
              AppModeController.instance.choose(mode, openRegister: true),
        ),
        stepBar: UiStepBar(
          step: _step,
          total: _stepCount,
          label: context.tr('auth.register.step${_step + 1}.label'),
        ),
        title: context.tr('auth.register.title'),
        subtitle: context.tr('auth.register.step${_step + 1}.subtitle'),
        body: AnimatedSwitcher(
          duration: const Duration(milliseconds: 250),
          transitionBuilder: (child, animation) => FadeTransition(
            opacity: animation,
            child: SlideTransition(
              position: Tween<Offset>(
                begin: const Offset(0.06, 0),
                end: Offset.zero,
              ).animate(animation),
              child: child,
            ),
          ),
          child: KeyedSubtree(
            key: ValueKey<int>(_step),
            child: _stepBody(context, enabled),
          ),
        ),
        footer: _step == 0
            ? Wrap(
                alignment: WrapAlignment.center,
                crossAxisAlignment: WrapCrossAlignment.center,
                children: [
                  Text(
                    context.tr('auth.register.have_account'),
                    style: const TextStyle(color: AppColors.textSecondary),
                  ),
                  TextButton(
                    onPressed: auth.isLoading ? null : () => context.popOnce(),
                    child: Text(context.tr('auth.register.sign_in')),
                  ),
                ],
              )
            : null,
        actions: Row(
          children: [
            if (_step > 0) ...[
              Expanded(
                child: PrimaryButton(
                  label: context.tr('common.back'),
                  outlined: true,
                  onPressed: enabled ? _back : null,
                ),
              ),
              const SizedBox(width: AppSpacing.md),
            ],
            Expanded(
              flex: 2,
              child: PrimaryButton(
                label: context.tr(
                  last ? 'auth.register.submit' : 'common.continue',
                ),
                isLoading: auth.isLoading,
                onPressed: _next,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _stepBody(BuildContext context, bool enabled) {
    switch (_step) {
      case 0:
        return _identityStep(context, enabled);
      case 1:
        return _locationStep(context, enabled);
      default:
        return _securityStep(context, enabled);
    }
  }

  Widget _identityStep(BuildContext context, bool enabled) {
    return Form(
      key: _formKeys[0],
      child: AutofillGroup(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            AppTextField(
              label: context.tr('auth.register.fullname'),
              prefixIcon: Icons.person_outline,
              controller: _nameController,
              textCapitalization: TextCapitalization.words,
              textInputAction: TextInputAction.next,
              autofillHints: const [AutofillHints.name],
              enabled: enabled,
              validator: FormValidators.notEmpty(
                context.tr('auth.register.name_required'),
              ),
            ),
            const SizedBox(height: AppSpacing.lg),
            PhoneField(
              controller: _phoneController,
              country: _country,
              onCountryChanged: (c) => setState(() => _country = c),
              label: context.tr('phone.label'),
              searchHint: context.tr('phone.search'),
              requiredMessage: context.tr('phone.required'),
              invalidMessage: context.tr('phone.invalid'),
              languageCode: context.languageCode,
              enabled: enabled,
              textInputAction: TextInputAction.next,
            ),
            const SizedBox(height: AppSpacing.lg),
            AppTextField(
              label: context.tr('auth.register.email'),
              prefixIcon: Icons.mail_outline,
              forceLtr: true,
              controller: _emailController,
              keyboardType: TextInputType.emailAddress,
              textInputAction: TextInputAction.done,
              autofillHints: const [AutofillHints.email],
              enabled: enabled,
              onFieldSubmitted: (_) => _next(),
              validator: _validateEmail,
            ),
          ],
        ),
      ),
    );
  }

  Widget _locationStep(BuildContext context, bool enabled) {
    return Form(
      key: _formKeys[1],
      child: AutofillGroup(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            AppTextField(
              label: context.tr('auth.register.address'),
              prefixIcon: Icons.location_on_outlined,
              controller: _addressController,
              keyboardType: TextInputType.streetAddress,
              textCapitalization: TextCapitalization.words,
              textInputAction: TextInputAction.next,
              autofillHints: const [AutofillHints.streetAddressLine1],
              enabled: enabled,
              validator: FormValidators.notEmpty(
                context.tr('auth.register.address_required'),
              ),
            ),
            const SizedBox(height: AppSpacing.lg),
            AppTextField(
              label: context.tr('auth.register.city'),
              prefixIcon: Icons.location_city_outlined,
              controller: _cityController,
              textCapitalization: TextCapitalization.words,
              textInputAction: TextInputAction.done,
              autofillHints: const [AutofillHints.addressCity],
              enabled: enabled,
              onFieldSubmitted: (_) => _next(),
              validator: FormValidators.notEmpty(
                context.tr('auth.register.city_required'),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _securityStep(BuildContext context, bool enabled) {
    return Form(
      key: _formKeys[2],
      child: AutofillGroup(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            AppTextField(
              label: context.tr('auth.register.password'),
              prefixIcon: Icons.lock_outline,
              forceLtr: true,
              controller: _passwordController,
              obscureText: true,
              textInputAction: TextInputAction.next,
              autofillHints: const [AutofillHints.newPassword],
              enabled: enabled,
              helperText: context.tr('auth.register.password_helper', {
                'n': FormValidators.minPasswordLength,
              }),
              validator: FormValidators.newPassword,
            ),
            const SizedBox(height: AppSpacing.lg),
            AppTextField(
              label: context.tr('auth.register.confirm_password'),
              prefixIcon: Icons.lock_outline,
              forceLtr: true,
              controller: _confirmController,
              obscureText: true,
              textInputAction: TextInputAction.done,
              enabled: enabled,
              onFieldSubmitted: (_) => _next(),
              validator: _validateConfirmation,
            ),
            const SizedBox(height: AppSpacing.lg),
            ConsentCheckbox(
              privacyUri: AppConfig.privacyPolicyUri,
              termsUri: AppConfig.termsUri,
              enabled: enabled,
              errorText: context.tr('auth.register.consent_required'),
              onChanged: (value) => _consent = value,
            ),
          ],
        ),
      ),
    );
  }

  String? _validateEmail(String? value) {
    final text = (value ?? '').trim();
    if (text.isEmpty) return context.tr('auth.register.email_required');
    return RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$').hasMatch(text)
        ? null
        : L10n.tr('validators.email_invalid');
  }

  String? _validateConfirmation(String? value) {
    if (value == null || value.isEmpty) {
      return context.tr('auth.register.confirm_required');
    }
    return value == _passwordController.text
        ? null
        : context.tr('auth.register.confirm_mismatch');
  }
}

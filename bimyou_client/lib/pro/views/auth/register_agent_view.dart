import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../../app/app_mode.dart';
import '../../../shared/ui/auth_layout.dart';
import '../../l10n/l10n.dart';
import '../../services/auth_service.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../utils/components/app_snack.dart';
import '../../utils/components/app_text_field.dart';
import '../../utils/components/form_validators.dart';
import '../../utils/components/language_switcher.dart';
import '../../utils/components/primary_button.dart';
import '../shell/space_home.dart';

/// Real-estate agent sign-up, in two short steps with the same fields as the
/// website: (1) name, agency (optional), address, city, WhatsApp (optional);
/// (2) e-mail and password. Creating the account signs the person in and opens
/// the agent space.
class RegisterAgentView extends StatefulWidget {
  const RegisterAgentView({super.key});

  @override
  State<RegisterAgentView> createState() => _RegisterAgentViewState();
}

class _RegisterAgentViewState extends State<RegisterAgentView> {
  static const _stepCount = 2;

  int _step = 0;
  final _step1Key = GlobalKey<FormState>();
  final _step2Key = GlobalKey<FormState>();
  final _name = TextEditingController();
  final _agency = TextEditingController();
  final _address = TextEditingController();
  final _city = TextEditingController();
  final _whatsapp = TextEditingController();
  final _email = TextEditingController();
  final _password = TextEditingController();
  final _confirm = TextEditingController();

  @override
  void dispose() {
    _name.dispose();
    _agency.dispose();
    _address.dispose();
    _city.dispose();
    _whatsapp.dispose();
    _email.dispose();
    _password.dispose();
    _confirm.dispose();
    super.dispose();
  }

  String? _required(String? value, String messageKey) =>
      (value ?? '').trim().isEmpty ? context.tr(messageKey) : null;

  Future<void> _submit() async {
    final auth = context.read<AuthService>();
    if (auth.isLoading) return;
    if (!(_step2Key.currentState?.validate() ?? false)) return;

    final ok = await auth.registerAgent(
      name: _name.text.trim(),
      agencyName: _agency.text.trim(),
      address: _address.text.trim(),
      city: _city.text.trim(),
      whatsapp: _whatsapp.text.trim(),
      email: _email.text.trim(),
      password: _password.text,
      passwordConfirmation: _confirm.text,
    );
    if (!mounted) return;

    if (ok) {
      Navigator.of(context).pushAndRemoveUntil(
        MaterialPageRoute<void>(builder: (_) => spaceHome()),
        (route) => false,
      );
    } else if (auth.error != null) {
      showAppSnackBar(context, auth.error!);
    }
  }

  void _goTo(int step) {
    FocusScope.of(context).unfocus();
    setState(() => _step = step);
  }

  void _continue() {
    if (_step1Key.currentState?.validate() ?? false) _goTo(1);
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthService>();
    final last = _step == _stepCount - 1;

    return PopScope(
      // From step 2 the back gesture returns to step 1 instead of throwing
      // away what was typed.
      canPop: _step == 0,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop) setState(() => _step = 0);
      },
      child: RegisterPageLayout(
        languageSwitcher: const LanguageSwitcher(),
        onBack: _step == 0 ? null : () => _goTo(0),
        roleTabs: AuthRoleTabs(
          current: AppMode.agent,
          onChanged: (mode) =>
              AppModeController.instance.choose(mode, openRegister: true),
        ),
        stepBar: UiStepBar(
          step: _step,
          total: _stepCount,
          label: context.tr(last ? 'auth.flow.stepShort3' : 'auth.flow.stepShort1'),
        ),
        title: context.tr('auth.register.title.agent'),
        subtitle: context.tr('auth.register.subtitle.agent'),
        body: last ? _accountStep() : _profileStep(),
        footer: _step == 0
            ? Wrap(
                alignment: WrapAlignment.center,
                crossAxisAlignment: WrapCrossAlignment.center,
                children: [
                  Text(
                    context.tr('auth.register.haveAccount'),
                    style: const TextStyle(color: AppColors.textSecondary),
                  ),
                  TextButton(
                    onPressed: () => Navigator.of(context).maybePop(),
                    child: Text(context.tr('auth.login.submit')),
                  ),
                ],
              )
            : null,
        actions: Row(
          children: [
            if (_step > 0) ...[
              Expanded(
                child: PrimaryButton(
                  label: context.tr('auth.register.back'),
                  outlined: true,
                  onPressed: auth.isLoading ? null : () => _goTo(0),
                ),
              ),
              const SizedBox(width: AppSpacing.md),
            ],
            Expanded(
              flex: 2,
              child: PrimaryButton(
                label: context.tr(
                  last ? 'auth.flow.submit' : 'auth.register.continue',
                ),
                isLoading: auth.isLoading,
                onPressed: last ? _submit : _continue,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _profileStep() {
    return Form(
      key: _step1Key,
      child: AutofillGroup(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            AppTextField(
              label: context.tr('auth.register.fullname'),
              prefixIcon: Icons.person_outline,
              controller: _name,
              textCapitalization: TextCapitalization.words,
              textInputAction: TextInputAction.next,
              autofillHints: const [AutofillHints.name],
              validator: (v) => Validators.notEmpty(
                v,
                context.tr('auth.register.nameRequired'),
              ),
            ),
            const SizedBox(height: AppSpacing.lg),
            AppTextField(
              label: context.tr('auth.register.agency'),
              prefixIcon: Icons.apartment_outlined,
              controller: _agency,
              textCapitalization: TextCapitalization.words,
              textInputAction: TextInputAction.next,
            ),
            const SizedBox(height: AppSpacing.lg),
            AppTextField(
              label: context.tr('auth.register.address'),
              prefixIcon: Icons.location_on_outlined,
              controller: _address,
              keyboardType: TextInputType.streetAddress,
              textCapitalization: TextCapitalization.words,
              textInputAction: TextInputAction.next,
              autofillHints: const [AutofillHints.streetAddressLine1],
              validator: (v) => _required(v, 'auth.register.addressRequired'),
            ),
            const SizedBox(height: AppSpacing.lg),
            AppTextField(
              label: context.tr('auth.register.city'),
              prefixIcon: Icons.location_city_outlined,
              controller: _city,
              textCapitalization: TextCapitalization.words,
              textInputAction: TextInputAction.next,
              autofillHints: const [AutofillHints.addressCity],
              validator: (v) => _required(v, 'auth.register.cityRequired'),
            ),
            const SizedBox(height: AppSpacing.lg),
            AppTextField(
              label: context.tr('auth.register.whatsapp'),
              prefixIcon: Icons.chat_outlined,
              controller: _whatsapp,
              keyboardType: TextInputType.phone,
              ltr: true,
              textInputAction: TextInputAction.done,
              onFieldSubmitted: (_) => _continue(),
            ),
          ],
        ),
      ),
    );
  }

  Widget _accountStep() {
    return Form(
      key: _step2Key,
      child: AutofillGroup(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            AppTextField(
              label: context.tr('auth.register.email'),
              prefixIcon: Icons.mail_outline,
              controller: _email,
              keyboardType: TextInputType.emailAddress,
              textInputAction: TextInputAction.next,
              autofillHints: const [AutofillHints.email],
              validator: Validators.email,
            ),
            const SizedBox(height: AppSpacing.lg),
            AppTextField(
              label: context.tr('auth.register.password'),
              prefixIcon: Icons.lock_outline,
              controller: _password,
              obscureText: true,
              textInputAction: TextInputAction.next,
              autofillHints: const [AutofillHints.newPassword],
              helperText: context.tr('auth.register.passwordHint'),
              validator: Validators.newPassword,
            ),
            const SizedBox(height: AppSpacing.lg),
            AppTextField(
              label: context.tr('auth.register.confirmPassword'),
              prefixIcon: Icons.lock_outline,
              controller: _confirm,
              obscureText: true,
              textInputAction: TextInputAction.done,
              onFieldSubmitted: (_) => _submit(),
              validator: (v) => Validators.confirmPassword(v, _password.text),
            ),
          ],
        ),
      ),
    );
  }
}

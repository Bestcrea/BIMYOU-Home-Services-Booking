import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';

import '../../../app/app_mode.dart';
import '../../../shared/ui/auth_layout.dart';
import '../../helper/app_config.dart';
import '../../helper/external_links.dart';
import '../../l10n/l10n.dart';
import '../../services/auth_service.dart';
import '../../services/category_service.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../utils/components/app_snack.dart';
import '../../utils/components/app_text_field.dart';
import '../../utils/components/form_validators.dart';
import '../../utils/components/language_switcher.dart';
import '../../utils/components/primary_button.dart';
import '../../utils/components/state_views.dart';
import '../shell/landing_view.dart';

/// Professional sign-up, the same three steps as the website:
///
/// 1. Your information: full name, address, city.
/// 2. Your activity: primary trade (ONE drop-down fed by the same list as the
///    website) and years of experience.
/// 3. Your account: e-mail, password and its confirmation.
///
/// Creating the account signs the person in and opens the dashboard at once:
/// there is no document to upload and nothing to wait for.
class RegisterProView extends StatefulWidget {
  const RegisterProView({super.key});

  @override
  State<RegisterProView> createState() => _RegisterProViewState();
}

class _RegisterProViewState extends State<RegisterProView> {
  static const _stepCount = 3;

  int _step = 0;

  final _step1Key = GlobalKey<FormState>();
  final _step2Key = GlobalKey<FormState>();
  final _step3Key = GlobalKey<FormState>();

  final _nameController = TextEditingController();
  final _addressController = TextEditingController();
  final _cityController = TextEditingController();

  int? _categoryId;
  final _experienceController = TextEditingController(text: '1');

  final _emailController = TextEditingController();
  final _passwordController = TextEditingController();
  final _confirmController = TextEditingController();

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      final categories = context.read<CategoryService>();
      if (categories.items.isEmpty && !categories.isLoading) {
        categories.load();
      }
    });
  }

  @override
  void dispose() {
    _nameController.dispose();
    _addressController.dispose();
    _cityController.dispose();
    _experienceController.dispose();
    _emailController.dispose();
    _passwordController.dispose();
    _confirmController.dispose();
    super.dispose();
  }

  void _goTo(int step) {
    FocusScope.of(context).unfocus();
    setState(() => _step = step);
  }

  void _continueFromInfo() {
    if (_step1Key.currentState?.validate() ?? false) _goTo(1);
  }

  void _continueFromActivity() {
    if (_step2Key.currentState?.validate() ?? false) _goTo(2);
  }

  String? _required(String? value, String messageKey) =>
      (value ?? '').trim().isEmpty ? context.tr(messageKey) : null;

  String? _validateYears(String? value) {
    final text = value?.trim() ?? '';
    if (text.isEmpty) return context.tr('auth.register.yearsRequired');
    final years = int.tryParse(text);
    if (years == null || years < 0 || years > 70) {
      return context.tr('auth.register.yearsRange');
    }
    return null;
  }

  Future<void> _submit() async {
    final auth = context.read<AuthService>();
    if (auth.isLoading) return;
    if (!(_step3Key.currentState?.validate() ?? false)) return;

    final categoryId = _categoryId;
    if (categoryId == null) {
      // Cannot happen through the UI (step 2 requires a trade); stay safe.
      _goTo(1);
      return;
    }

    final ok = await auth.registerTradesperson(
      name: _nameController.text.trim(),
      address: _addressController.text.trim(),
      city: _cityController.text.trim(),
      categoryId: categoryId,
      yearsExperience: int.tryParse(_experienceController.text.trim()) ?? 0,
      email: _emailController.text.trim(),
      password: _passwordController.text,
      passwordConfirmation: _confirmController.text,
    );

    if (!mounted) return;

    if (ok) {
      // Account created and signed in: straight to the professional space.
      Navigator.of(context).pushAndRemoveUntil(
        MaterialPageRoute<void>(builder: (_) => const LandingView()),
        (route) => false,
      );
    } else if (auth.error != null) {
      showAppSnackBar(context, auth.error!);
    }
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthService>();

    final subtitleKey = switch (_step) {
      0 => 'auth.register.subtitle.step1',
      1 => 'auth.register.subtitle.step2',
      _ => 'auth.register.subtitle.step3',
    };

    return PopScope(
      // From step 2 or 3 the back gesture returns to the previous step instead
      // of throwing away what was typed.
      canPop: _step == 0,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop) setState(() => _step -= 1);
      },
      child: RegisterPageLayout(
        languageSwitcher: const LanguageSwitcher(),
        onBack: _step == 0 ? null : () => _goTo(_step - 1),
        roleTabs: AuthRoleTabs(
          current: AppMode.pro,
          onChanged: (mode) =>
              AppModeController.instance.choose(mode, openRegister: true),
        ),
        stepBar: UiStepBar(
          step: _step,
          total: _stepCount,
          label: context.tr('auth.flow.stepShort${_step + 1}'),
        ),
        title: context.tr('auth.register.title'),
        subtitle: context.tr(subtitleKey),
        body: switch (_step) {
          0 => _buildInfoStep(),
          1 => _buildActivityStep(),
          _ => _buildAccountStep(auth),
        },
        footer: _step == 1 ? null : _buildFooter(),
        actions: _buildActions(auth),
      ),
    );
  }

  Widget _buildActions(AuthService auth) {
    final last = _step == _stepCount - 1;
    return Row(
      children: [
        if (_step > 0) ...[
          Expanded(
            child: PrimaryButton(
              label: context.tr('auth.register.back'),
              outlined: true,
              onPressed: auth.isLoading ? null : () => _goTo(_step - 1),
            ),
          ),
          const SizedBox(width: AppSpacing.md),
        ],
        Expanded(
          flex: 2,
          child: PrimaryButton(
            label: context.tr(last ? 'auth.flow.submit' : 'auth.register.continue'),
            isLoading: auth.isLoading,
            onPressed: last
                ? _submit
                : (_step == 0 ? _continueFromInfo : _continueFromActivity),
          ),
        ),
      ],
    );
  }

  Widget _buildFooter() {
    if (_step == 0) {
      return Wrap(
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
      );
    }
    if (_step == 2) {
      return Column(
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.center,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Icon(
                Icons.check_circle_outline,
                size: 18,
                color: AppColors.success,
              ),
              const SizedBox(width: AppSpacing.sm),
              Flexible(
                child: Text(
                  context.tr('auth.flow.submitNote'),
                  style: const TextStyle(
                    color: AppColors.textSecondary,
                    fontSize: 13,
                    height: 1.35,
                  ),
                ),
              ),
            ],
          ),
          if (AppConfig.termsUri != null ||
              AppConfig.privacyPolicyUri != null) ...[
            const SizedBox(height: AppSpacing.md),
            const _LegalNote(),
          ],
        ],
      );
    }
    return const SizedBox.shrink();
  }

  // ---------------------------------------------------------------- step 1

  Widget _buildInfoStep() {
    return Form(
      key: _step1Key,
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
              validator: (v) => Validators.notEmpty(
                v,
                context.tr('auth.register.nameRequired'),
              ),
            ),
            const SizedBox(height: AppSpacing.lg),
            AppTextField(
              label: context.tr('auth.register.address'),
              prefixIcon: Icons.location_on_outlined,
              controller: _addressController,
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
              controller: _cityController,
              textCapitalization: TextCapitalization.words,
              textInputAction: TextInputAction.done,
              autofillHints: const [AutofillHints.addressCity],
              onFieldSubmitted: (_) => _continueFromInfo(),
              validator: (v) => _required(v, 'auth.register.cityRequired'),
            ),
          ],
        ),
      ),
    );
  }

  // ---------------------------------------------------------------- step 2

  Widget _buildActivityStep() {
    final categories = context.watch<CategoryService>();

    final Widget tradeField;
    if (categories.isLoading) {
      tradeField = const Padding(
        padding: EdgeInsets.symmetric(vertical: AppSpacing.lg),
        child: LoadingView(),
      );
    } else if (categories.error != null || categories.items.isEmpty) {
      tradeField = ErrorRetryView(
        message: categories.error ?? context.tr('auth.register.tradesEmpty'),
        onRetry: categories.load,
      );
    } else {
      // The website's list: one drop-down, the trades in alphabetical order.
      tradeField = DropdownButtonFormField<int>(
        initialValue: _categoryId,
        isExpanded: true,
        icon: const Icon(Icons.keyboard_arrow_down_rounded),
        decoration: InputDecoration(
          labelText: context.tr('auth.flow.trade.label'),
          hintText: context.tr('auth.flow.trade.hint'),
          helperText: context.tr('auth.flow.trade.helper'),
          helperMaxLines: 2,
          prefixIcon: const Icon(Icons.handyman_outlined),
        ),
        items: [
          for (final c in categories.items)
            DropdownMenuItem<int>(
              value: c.id,
              child: Text(c.name, overflow: TextOverflow.ellipsis),
            ),
        ],
        onChanged: (value) => setState(() => _categoryId = value),
        validator: (value) =>
            value == null ? context.tr('auth.register.tradeRequired') : null,
        autovalidateMode: AutovalidateMode.onUserInteraction,
      );
    }

    return Form(
      key: _step2Key,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          tradeField,
          const SizedBox(height: AppSpacing.lg),
          AppTextField(
            label: context.tr('auth.register.years'),
            prefixIcon: Icons.workspace_premium_outlined,
            controller: _experienceController,
            keyboardType: TextInputType.number,
            ltr: true,
            textInputAction: TextInputAction.done,
            inputFormatters: [FilteringTextInputFormatter.digitsOnly],
            onFieldSubmitted: (_) => _continueFromActivity(),
            validator: _validateYears,
          ),
        ],
      ),
    );
  }

  // ---------------------------------------------------------------- step 3

  Widget _buildAccountStep(AuthService auth) {
    return Form(
      key: _step3Key,
      child: AutofillGroup(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            AppTextField(
              label: context.tr('auth.register.email'),
              prefixIcon: Icons.mail_outline,
              controller: _emailController,
              keyboardType: TextInputType.emailAddress,
              textInputAction: TextInputAction.next,
              autofillHints: const [AutofillHints.email],
              validator: Validators.email,
            ),
            const SizedBox(height: AppSpacing.lg),
            AppTextField(
              label: context.tr('auth.register.password'),
              prefixIcon: Icons.lock_outline,
              controller: _passwordController,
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
              controller: _confirmController,
              obscureText: true,
              textInputAction: TextInputAction.done,
              onFieldSubmitted: (_) => _submit(),
              validator: (v) =>
                  Validators.confirmPassword(v, _passwordController.text),
            ),
          ],
        ),
      ),
    );
  }
}

/// "By creating an account you agree to ..." with the links that are
/// configured for this build.
class _LegalNote extends StatelessWidget {
  const _LegalNote();

  @override
  Widget build(BuildContext context) {
    final terms = AppConfig.termsUri;
    final privacy = AppConfig.privacyPolicyUri;

    return Column(
      children: [
        Text(
          context.tr('auth.register.legal.prefix'),
          textAlign: TextAlign.center,
          style: const TextStyle(color: AppColors.textSecondary, fontSize: 12),
        ),
        Wrap(
          alignment: WrapAlignment.center,
          crossAxisAlignment: WrapCrossAlignment.center,
          children: [
            if (terms != null)
              TextButton(
                onPressed: () => openExternal(context, terms),
                child: Text(context.tr('auth.register.legal.terms')),
              ),
            if (terms != null && privacy != null)
              Text(
                context.tr('auth.register.legal.and'),
                style: const TextStyle(
                  color: AppColors.textSecondary,
                  fontSize: 12,
                ),
              ),
            if (privacy != null)
              TextButton(
                onPressed: () => openExternal(context, privacy),
                child: Text(context.tr('auth.register.legal.privacy')),
              ),
          ],
        ),
      ],
    );
  }
}

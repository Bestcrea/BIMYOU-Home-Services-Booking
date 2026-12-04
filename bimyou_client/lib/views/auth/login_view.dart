import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../app/app_mode.dart';
import '../../helper/auth_gate.dart';
import '../../helper/extension/context_extension.dart';
import '../../l10n/l10n.dart';
import '../../services/auth_service.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../../utils/components/app_text_field.dart';
import '../../utils/components/auth_scaffold.dart';
import '../../utils/components/form_validators.dart';
import '../../utils/components/primary_button.dart';
import '../shell/landing_view.dart';
import 'forgot_password_view.dart';
import 'register_view.dart';

/// Sign-in screen. Opened by `AuthGate.require` (browsing is open to guests),
/// in which case [gateReasonKey] is the l10n key of the sentence explaining
/// what the user is signing in for; the screen then also has a back button to
/// leave the flow.
class LoginView extends StatefulWidget {
  const LoginView({super.key, this.gateReasonKey});

  final String? gateReasonKey;

  @override
  State<LoginView> createState() => _LoginViewState();
}

class _LoginViewState extends State<LoginView> {
  final _formKey = GlobalKey<FormState>();
  final _identifierController = TextEditingController();
  final _passwordController = TextEditingController();

  @override
  void dispose() {
    _identifierController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    final auth = context.read<AuthService>();
    if (auth.isLoading) return;
    if (!(_formKey.currentState?.validate() ?? false)) return;

    final identifier = _identifierController.text.trim();
    final isEmail = identifier.contains('@');
    final ok = await auth.login(
      email: isEmail ? identifier : null,
      phone: isEmail ? null : identifier,
      password: _passwordController.text,
    );

    if (!mounted) return;

    if (ok) {
      // Opened from a gated action: pop back to it and let it continue.
      // Without a gate (not expected any more) start at Home.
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

    return AuthScaffold(
      showBack: widget.gateReasonKey != null,
      title: context.tr('auth.login.title'),
      subtitle: context.tr('auth.login.subtitle'),
      footer: Column(
        children: [
          Wrap(
            alignment: WrapAlignment.center,
            crossAxisAlignment: WrapCrossAlignment.center,
            children: [
              Text(
                context.tr('auth.login.new_to'),
                style: const TextStyle(color: AppColors.textSecondary),
              ),
              TextButton(
                style: TextButton.styleFrom(foregroundColor: AppColors.primary),
                onPressed: auth.isLoading
                    ? null
                    : () => context.toPage(const RegisterView()),
                child: Text(context.tr('auth.login.create_account')),
              ),
            ],
          ),
          Wrap(
            alignment: WrapAlignment.center,
            crossAxisAlignment: WrapCrossAlignment.center,
            children: [
              Text(
                context.tr('app.role.areYouPro'),
                style: const TextStyle(color: AppColors.textSecondary),
              ),
              TextButton(
                style: TextButton.styleFrom(foregroundColor: AppColors.primary),
                onPressed: auth.isLoading
                    ? null
                    : () => AppModeController.instance.choose(AppMode.pro),
                child: Text(context.tr('app.role.openPro')),
              ),
            ],
          ),
        ],
      ),
      child: _buildForm(context, auth),
    );
  }

  Widget _buildForm(BuildContext context, AuthService auth) {
    final reasonKey = widget.gateReasonKey;
    return Form(
        key: _formKey,
        child: AutofillGroup(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              if (reasonKey != null) ...[
                _GateBanner(message: context.tr(reasonKey)),
                const SizedBox(height: AppSpacing.lg),
              ],
              AppTextField(
                label: context.tr('auth.login.identifier'),
                prefixIcon: Icons.person_outline,
                forceLtr: true,
                controller: _identifierController,
                keyboardType: TextInputType.emailAddress,
                textInputAction: TextInputAction.next,
                autofillHints: const [AutofillHints.username],
                enabled: !auth.isLoading,
                validator: FormValidators.notEmpty(
                  context.tr('validators.identifier_required'),
                ),
              ),
              const SizedBox(height: AppSpacing.lg),
              AppTextField(
                label: context.tr('auth.login.password'),
                prefixIcon: Icons.lock_outline,
                forceLtr: true,
                controller: _passwordController,
                obscureText: true,
                textInputAction: TextInputAction.done,
                autofillHints: const [AutofillHints.password],
                enabled: !auth.isLoading,
                onFieldSubmitted: (_) => _submit(),
                validator: FormValidators.notEmpty(
                  context.tr('validators.password_required'),
                ),
              ),
              Align(
                alignment: AlignmentDirectional.centerEnd,
                child: TextButton(
                  onPressed: auth.isLoading
                      ? null
                      : () => context.toPage(const ForgotPasswordView()),
                  child: Text(context.tr('auth.login.forgot')),
                ),
              ),
              const SizedBox(height: AppSpacing.sm),
              PrimaryButton(
                label: context.tr('auth.login.submit'),
                isLoading: auth.isLoading,
                onPressed: _submit,
              ),
            ],
          ),
        ),
    );
  }
}

/// Short "why am I being asked to sign in" note at the top of the sign-in card.
class _GateBanner extends StatelessWidget {
  const _GateBanner({required this.message});

  final String message;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(AppSpacing.md),
      decoration: BoxDecoration(
        color: AppColors.goldSoft,
        borderRadius: BorderRadius.circular(AppRadius.control),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Icon(Icons.lock_outline, size: 20, color: AppColors.gold),
          const SizedBox(width: AppSpacing.sm),
          Expanded(
            child: Text(
              message,
              textAlign: TextAlign.start,
              style: AppTheme.textStyle(
                context,
                fontSize: 14,
                color: AppColors.navy,
                height: 1.35,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

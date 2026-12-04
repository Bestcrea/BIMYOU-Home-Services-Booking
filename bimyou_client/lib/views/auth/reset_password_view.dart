import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../helper/auth_gate.dart';
import '../../l10n/l10n.dart';
import '../../services/auth_service.dart';
import '../../themes/spacing.dart';
import '../../utils/components/app_text_field.dart';
import '../../utils/components/auth_scaffold.dart';
import '../../utils/components/form_validators.dart';
import '../../utils/components/primary_button.dart';
import 'login_view.dart';

class ResetPasswordView extends StatefulWidget {
  const ResetPasswordView({super.key, this.email, this.phone});

  final String? email;
  final String? phone;

  @override
  State<ResetPasswordView> createState() => _ResetPasswordViewState();
}

class _ResetPasswordViewState extends State<ResetPasswordView> {
  final _formKey = GlobalKey<FormState>();
  final _tokenController = TextEditingController();
  final _passwordController = TextEditingController();
  final _confirmController = TextEditingController();

  @override
  void dispose() {
    _tokenController.dispose();
    _passwordController.dispose();
    _confirmController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    final auth = context.read<AuthService>();
    if (auth.isLoading) return;
    if (!(_formKey.currentState?.validate() ?? false)) return;

    final ok = await auth.resetPassword(
      email: widget.email,
      phone: widget.phone,
      token: _tokenController.text.trim(),
      password: _passwordController.text,
    );

    if (!mounted) return;

    if (ok) {
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(context.tr('auth.reset.success'))));
      // Inside the sign-in gate, go back to its sign-in screen (a fresh one
      // would orphan the gate). Otherwise start over at a new sign-in screen.
      if (!AuthGate.returnToLogin(context)) {
        Navigator.of(context).pushAndRemoveUntil(
          MaterialPageRoute<void>(builder: (_) => const LoginView()),
          (route) => false,
        );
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
      showBack: true,
      logoSize: 120,
      child: Form(
        key: _formKey,
        child: AutofillGroup(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              AuthHeading(
                title: context.tr('auth.reset.title'),
                subtitle: context.tr('auth.reset.subtitle'),
              ),
              AppTextField(
                label: context.tr('auth.reset.code'),
                prefixIcon: Icons.vpn_key_outlined,
                forceLtr: true,
                controller: _tokenController,
                textInputAction: TextInputAction.next,
                autofillHints: const [AutofillHints.oneTimeCode],
                enabled: !auth.isLoading,
                validator: FormValidators.notEmpty(
                  context.tr('auth.reset.code_required'),
                ),
              ),
              const SizedBox(height: AppSpacing.lg),
              AppTextField(
                label: context.tr('auth.reset.password'),
                prefixIcon: Icons.lock_outline,
                forceLtr: true,
                controller: _passwordController,
                obscureText: true,
                textInputAction: TextInputAction.next,
                autofillHints: const [AutofillHints.newPassword],
                enabled: !auth.isLoading,
                helperText: context.tr('auth.reset.password_helper', {
                  'n': FormValidators.minPasswordLength,
                }),
                validator: FormValidators.newPassword,
              ),
              const SizedBox(height: AppSpacing.lg),
              AppTextField(
                label: context.tr('auth.reset.confirm'),
                prefixIcon: Icons.lock_outline,
                forceLtr: true,
                controller: _confirmController,
                obscureText: true,
                textInputAction: TextInputAction.done,
                autofillHints: const [AutofillHints.newPassword],
                enabled: !auth.isLoading,
                onFieldSubmitted: (_) => _submit(),
                validator: FormValidators.matches(
                  () => _passwordController.text,
                  context.tr('validators.password_mismatch'),
                ),
              ),
              const SizedBox(height: AppSpacing.xl),
              PrimaryButton(
                label: context.tr('auth.reset.submit'),
                isLoading: auth.isLoading,
                onPressed: _submit,
              ),
            ],
          ),
        ),
      ),
    );
  }
}

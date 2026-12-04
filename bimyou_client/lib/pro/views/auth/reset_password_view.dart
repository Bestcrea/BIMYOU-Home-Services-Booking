import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../l10n/l10n.dart';
import '../../services/auth_service.dart';
import '../../themes/spacing.dart';
import '../../utils/components/app_snack.dart';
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

  @override
  void dispose() {
    _tokenController.dispose();
    _passwordController.dispose();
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
      showAppSnackBar(context, context.tr('auth.reset.success'));
      Navigator.of(context).pushAndRemoveUntil(
        MaterialPageRoute<void>(builder: (_) => const LoginView()),
        (route) => false,
      );
    } else if (auth.error != null) {
      showAppSnackBar(context, auth.error!);
    }
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthService>();

    return AuthScaffold(
      title: context.tr('auth.reset.title'),
      subtitle: context.tr('auth.reset.subtitle'),
      showLanguageSwitcher: false,
      child: Form(
        key: _formKey,
        child: AutofillGroup(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              AppTextField(
                label: context.tr('auth.reset.code'),
                prefixIcon: Icons.pin_outlined,
                controller: _tokenController,
                ltr: true,
                textInputAction: TextInputAction.next,
                autofillHints: const [AutofillHints.oneTimeCode],
                validator: (v) => Validators.notEmpty(
                  v,
                  context.tr('auth.reset.codeRequired'),
                ),
              ),
              const SizedBox(height: AppSpacing.lg),
              AppTextField(
                label: context.tr('auth.reset.password'),
                prefixIcon: Icons.lock_outline,
                controller: _passwordController,
                obscureText: true,
                textInputAction: TextInputAction.done,
                autofillHints: const [AutofillHints.newPassword],
                helperText: context.tr('auth.reset.passwordHint'),
                onFieldSubmitted: (_) => _submit(),
                validator: Validators.newPassword,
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

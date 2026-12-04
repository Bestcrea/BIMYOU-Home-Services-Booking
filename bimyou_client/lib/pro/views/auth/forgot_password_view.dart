import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../l10n/l10n.dart';
import '../../services/auth_service.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../utils/components/app_snack.dart';
import '../../utils/components/app_text_field.dart';
import '../../utils/components/auth_scaffold.dart';
import '../../utils/components/form_validators.dart';
import '../../utils/components/primary_button.dart';
import 'reset_password_view.dart';

class ForgotPasswordView extends StatefulWidget {
  const ForgotPasswordView({super.key});

  @override
  State<ForgotPasswordView> createState() => _ForgotPasswordViewState();
}

class _ForgotPasswordViewState extends State<ForgotPasswordView> {
  final _formKey = GlobalKey<FormState>();
  final _identifierController = TextEditingController();
  bool _sent = false;

  /// The identifier the code was actually sent to; the field may be edited
  /// afterwards, but the reset screen must use the one that received the code.
  String? _sentTo;

  @override
  void dispose() {
    _identifierController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    final auth = context.read<AuthService>();
    if (auth.isLoading) return;
    if (!(_formKey.currentState?.validate() ?? false)) return;

    final identifier = Validators.normalizeIdentifier(
      _identifierController.text,
    );
    final isEmail = Validators.isEmail(identifier);
    final ok = await auth.forgotPassword(
      email: isEmail ? identifier : null,
      phone: isEmail ? null : identifier,
    );

    if (!mounted) return;

    if (ok) {
      setState(() {
        _sent = true;
        _sentTo = identifier;
      });
    } else if (auth.error != null) {
      showAppSnackBar(context, auth.error!);
    }
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthService>();

    return AuthScaffold(
      title: context.tr('auth.forgot.title'),
      subtitle: context.tr('auth.forgot.subtitle'),
      child: Form(
        key: _formKey,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            AppTextField(
              label: context.tr('auth.forgot.identifier'),
              prefixIcon: Icons.person_outline,
              controller: _identifierController,
              keyboardType: TextInputType.emailAddress,
              textInputAction: TextInputAction.done,
              autofillHints: const [
                AutofillHints.username,
                AutofillHints.email,
              ],
              onFieldSubmitted: (_) => _submit(),
              validator: Validators.emailOrPhone,
            ),
            const SizedBox(height: AppSpacing.xl),
            PrimaryButton(
              label: _sent
                  ? context.tr('auth.forgot.sendAgain')
                  : context.tr('auth.forgot.send'),
              isLoading: auth.isLoading,
              onPressed: _submit,
            ),
            if (_sent) ...[
              const SizedBox(height: AppSpacing.xl),
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Icon(
                    Icons.check_circle_outline,
                    color: AppColors.success,
                  ),
                  const SizedBox(width: AppSpacing.sm),
                  Expanded(
                    child: Text(
                      context.tr('auth.forgot.sentNotice'),
                      style: const TextStyle(color: AppColors.success),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: AppSpacing.lg),
              PrimaryButton(
                label: context.tr('auth.forgot.haveCode'),
                outlined: true,
                onPressed: () {
                  final identifier =
                      _sentTo ??
                      Validators.normalizeIdentifier(
                        _identifierController.text,
                      );
                  final isEmail = Validators.isEmail(identifier);
                  Navigator.of(context).push(
                    MaterialPageRoute<void>(
                      builder: (_) => ResetPasswordView(
                        email: isEmail ? identifier : null,
                        phone: isEmail ? null : identifier,
                      ),
                    ),
                  );
                },
              ),
            ],
          ],
        ),
      ),
    );
  }
}

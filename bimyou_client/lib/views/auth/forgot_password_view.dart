import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../helper/extension/context_extension.dart';
import '../../l10n/l10n.dart';
import '../../services/auth_service.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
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

  /// The identifier the code was actually sent to (the field may be edited afterwards).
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

    final identifier = _identifierController.text.trim();
    final isEmail = identifier.contains('@');
    final ok = await auth.forgotPassword(
      email: isEmail ? identifier : null,
      phone: isEmail ? null : identifier,
    );

    if (!mounted) return;

    if (ok) {
      setState(() => _sentTo = identifier);
    } else if (auth.error != null) {
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(auth.error!)));
    }
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthService>();
    final sentTo = _sentTo;

    return AuthScaffold(
      showBack: true,
      logoSize: 120,
      child: Form(
        key: _formKey,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            AuthHeading(
              title: context.tr('auth.forgot.title'),
              subtitle: context.tr('auth.forgot.subtitle'),
            ),
            AppTextField(
              label: context.tr('auth.forgot.identifier'),
              prefixIcon: Icons.person_outline,
              forceLtr: true,
              controller: _identifierController,
              keyboardType: TextInputType.emailAddress,
              textInputAction: TextInputAction.done,
              autofillHints: const [AutofillHints.username],
              enabled: !auth.isLoading,
              onFieldSubmitted: (_) => _submit(),
              validator: FormValidators.emailOrPhone,
            ),
            const SizedBox(height: AppSpacing.xl),
            PrimaryButton(
              label: sentTo == null
                  ? context.tr('auth.forgot.send')
                  : context.tr('auth.forgot.send_again'),
              outlined: sentTo != null,
              isLoading: auth.isLoading,
              onPressed: _submit,
            ),
            if (sentTo != null) ...[
              const SizedBox(height: AppSpacing.xl),
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Icon(
                    Icons.check_circle_outline,
                    color: AppColors.success,
                    size: 20,
                  ),
                  const SizedBox(width: AppSpacing.sm),
                  Expanded(
                    child: Text(
                      context.tr('auth.forgot.sent'),
                      textAlign: TextAlign.start,
                      style: const TextStyle(color: AppColors.success),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: AppSpacing.lg),
              PrimaryButton(
                label: context.tr('auth.forgot.have_code'),
                onPressed: () {
                  final isEmail = sentTo.contains('@');
                  context.toPage(
                    ResetPasswordView(
                      email: isEmail ? sentTo : null,
                      phone: isEmail ? null : sentTo,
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

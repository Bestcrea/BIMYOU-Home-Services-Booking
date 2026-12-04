import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../l10n/l10n.dart';
import '../../services/auth_service.dart';
import '../../themes/colors.dart';
import '../../shared/ui/ui_kit.dart';
import '../../themes/spacing.dart';
import '../../utils/components/app_text_field.dart';
import '../../utils/components/form_validators.dart';
import '../../utils/components/primary_button.dart';

class ChangePasswordView extends StatefulWidget {
  const ChangePasswordView({super.key});

  @override
  State<ChangePasswordView> createState() => _ChangePasswordViewState();
}

class _ChangePasswordViewState extends State<ChangePasswordView> {
  final _formKey = GlobalKey<FormState>();
  final _currentController = TextEditingController();
  final _newController = TextEditingController();
  final _confirmController = TextEditingController();

  @override
  void dispose() {
    _currentController.dispose();
    _newController.dispose();
    _confirmController.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    final auth = context.read<AuthService>();
    if (auth.isLoading) return;
    if (!(_formKey.currentState?.validate() ?? false)) return;

    final ok = await auth.updatePassword(
      currentPassword: _currentController.text,
      newPassword: _newController.text,
    );

    if (!mounted) return;

    if (ok) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(context.tr('profile.password.success'))),
      );
      Navigator.of(context).pop();
    } else if (auth.error != null) {
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(auth.error!)));
    }
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthService>();

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(title: Text(context.tr('profile.password.title'))),
      body: SafeArea(
        child: SingleChildScrollView(
          keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
          padding: const EdgeInsets.all(AppSpacing.page),
          child: Form(
            key: _formKey,
            child: AutofillGroup(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  UiFormSection(
                    number: 1,
                    title: context.tr('profile.password.title'),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        AppTextField(
                          label: context.tr('profile.password.current'),
                          prefixIcon: Icons.lock_outline,
                          controller: _currentController,
                          obscureText: true,
                          textInputAction: TextInputAction.next,
                          autofillHints: const [AutofillHints.password],
                          enabled: !auth.isLoading,
                          validator: FormValidators.notEmpty(
                            context.tr('profile.password.current_required'),
                          ),
                        ),
                        const SizedBox(height: AppSpacing.lg),
                        AppTextField(
                          label: context.tr('profile.password.new'),
                          prefixIcon: Icons.lock_outline,
                          controller: _newController,
                          obscureText: true,
                          textInputAction: TextInputAction.next,
                          autofillHints: const [AutofillHints.newPassword],
                          enabled: !auth.isLoading,
                          helperText: context.tr('profile.password.helper', {
                            'n': FormValidators.minPasswordLength,
                          }),
                          validator: (value) {
                            final tooShort = FormValidators.newPassword(value);
                            if (tooShort != null) return tooShort;
                            if (value == _currentController.text) {
                              return context.tr('profile.password.same');
                            }
                            return null;
                          },
                        ),
                        const SizedBox(height: AppSpacing.lg),
                        AppTextField(
                          label: context.tr('profile.password.confirm'),
                          prefixIcon: Icons.lock_outline,
                          controller: _confirmController,
                          obscureText: true,
                          textInputAction: TextInputAction.done,
                          autofillHints: const [AutofillHints.newPassword],
                          enabled: !auth.isLoading,
                          onFieldSubmitted: (_) => _submit(),
                          validator: FormValidators.matches(
                            () => _newController.text,
                            context.tr('validators.password_mismatch'),
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: AppSpacing.xl),
                  PrimaryButton(
                    label: context.tr('profile.password.submit'),
                    isLoading: auth.isLoading,
                    onPressed: _submit,
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../l10n/l10n.dart';
import '../../services/auth_service.dart';
import '../../themes/colors.dart';
import '../../../shared/ui/ui_kit.dart';
import '../../themes/spacing.dart';
import '../../utils/components/app_snack.dart';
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
    if (!(_formKey.currentState?.validate() ?? false)) return;

    final auth = context.read<AuthService>();
    if (auth.isLoading) return;

    final ok = await auth.updatePassword(
      currentPassword: _currentController.text,
      newPassword: _newController.text,
    );

    if (!mounted) return;

    if (ok) {
      showAppSnackBar(context, context.tr('profile.password.updated'));
      Navigator.of(context).pop();
    } else if (auth.error != null) {
      showAppSnackBar(context, auth.error!);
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
                        controller: _currentController,
                        obscureText: true,
                        textInputAction: TextInputAction.next,
                        autofillHints: const [AutofillHints.password],
                        validator: (v) => Validators.notEmpty(
                          v,
                          context.tr('profile.password.currentRequired'),
                        ),
                      ),
                      const SizedBox(height: AppSpacing.lg),
                      AppTextField(
                        label: context.tr('profile.password.new'),
                        controller: _newController,
                        obscureText: true,
                        textInputAction: TextInputAction.next,
                        autofillHints: const [AutofillHints.newPassword],
                        helperText: context.tr('profile.password.hint'),
                        validator: Validators.newPassword,
                      ),
                      const SizedBox(height: AppSpacing.lg),
                      AppTextField(
                        label: context.tr('profile.password.confirm'),
                        controller: _confirmController,
                        obscureText: true,
                        textInputAction: TextInputAction.done,
                        autofillHints: const [AutofillHints.newPassword],
                        onFieldSubmitted: (_) => _submit(),
                        validator: (v) => v == _newController.text
                            ? null
                            : context.tr('validators.password.mismatch'),
                      ),
                      ],
                    ),
                  ),
                  const SizedBox(height: AppSpacing.xl),
                  PrimaryButton(
                    label: context.tr('profile.password.update'),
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

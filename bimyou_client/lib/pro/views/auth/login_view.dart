import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../../app/app_mode.dart';
import '../../l10n/l10n.dart';
import '../../services/auth_service.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../utils/components/app_snack.dart';
import '../../utils/components/app_text_field.dart';
import '../../utils/components/auth_scaffold.dart';
import '../../utils/components/form_validators.dart';
import '../../utils/components/primary_button.dart';
import '../shell/space_home.dart';
import 'forgot_password_view.dart';
import 'register_agent_view.dart';
import 'register_pro_view.dart';

/// Sign-in of the professional space: e-mail and password, a clear primary
/// button, a way to create an account, and a short reminder of what the
/// professional gets (listings, prices, clients).
class LoginView extends StatefulWidget {
  const LoginView({super.key});

  @override
  State<LoginView> createState() => _LoginViewState();
}

class _LoginViewState extends State<LoginView> {
  final _formKey = GlobalKey<FormState>();
  final _identifierController = TextEditingController();
  final _passwordController = TextEditingController();

  @override
  void initState() {
    super.initState();
    // Arrived from "Create an account" on the space choice or from the role
    // tabs of another sign-up page: open the matching sign-up straight away.
    if (AppModeController.instance.takeRegisterIntent()) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (!mounted) return;
        Navigator.of(context).push(
          MaterialPageRoute<void>(
            builder: (_) => AppModeController.instance.isAgent
                ? const RegisterAgentView()
                : const RegisterProView(),
          ),
        );
      });
    }
  }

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

    final identifier = Validators.normalizeIdentifier(
      _identifierController.text,
    );
    final isEmail = Validators.isEmail(identifier);
    final ok = await auth.login(
      email: isEmail ? identifier : null,
      phone: isEmail ? null : identifier,
      password: _passwordController.text,
    );

    if (!mounted) return;

    if (ok) {
      // Straight to the signed-in space (professional or agent): no document, no review.
      Navigator.of(context).pushReplacement(
        MaterialPageRoute<void>(builder: (_) => spaceHome()),
      );
    } else if (auth.error != null) {
      showAppSnackBar(context, auth.error!);
    }
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthService>();
    final isAgent = AppModeController.instance.isAgent;

    return AuthScaffold(
      showBack: false,
      title: context.tr(isAgent ? 'auth.login.title.agent' : 'auth.login.title'),
      subtitle: context.tr(
        isAgent ? 'auth.login.subtitle.agent' : 'auth.login.subtitle',
      ),
      footer: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const _Benefits(),
          const SizedBox(height: AppSpacing.lg),
          Wrap(
            alignment: WrapAlignment.center,
            crossAxisAlignment: WrapCrossAlignment.center,
            children: [
              Text(
                context.tr('app.role.areYouClient'),
                style: const TextStyle(color: AppColors.textSecondary),
              ),
              TextButton(
                onPressed: auth.isLoading
                    ? null
                    : () => AppModeController.instance.choose(AppMode.client),
                child: Text(context.tr('app.role.openClient')),
              ),
            ],
          ),
        ],
      ),
      child: Form(
        key: _formKey,
        child: AutofillGroup(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              AppTextField(
                label: context.tr('auth.login.identifier'),
                prefixIcon: Icons.mail_outline,
                controller: _identifierController,
                keyboardType: TextInputType.emailAddress,
                textInputAction: TextInputAction.next,
                autofillHints: const [
                  AutofillHints.username,
                  AutofillHints.email,
                ],
                validator: Validators.emailOrPhone,
              ),
              const SizedBox(height: AppSpacing.lg),
              AppTextField(
                label: context.tr('auth.login.password'),
                prefixIcon: Icons.lock_outline,
                controller: _passwordController,
                obscureText: true,
                textInputAction: TextInputAction.done,
                autofillHints: const [AutofillHints.password],
                onFieldSubmitted: (_) => _submit(),
                validator: (v) => Validators.notEmpty(
                  v,
                  context.tr('auth.login.passwordRequired'),
                ),
              ),
              Align(
                alignment: AlignmentDirectional.centerEnd,
                child: TextButton(
                  onPressed: () => Navigator.of(context).push(
                    MaterialPageRoute<void>(
                      builder: (_) => const ForgotPasswordView(),
                    ),
                  ),
                  child: Text(context.tr('auth.login.forgot')),
                ),
              ),
              const SizedBox(height: AppSpacing.xs),
              PrimaryButton(
                label: context.tr('auth.login.submit'),
                isLoading: auth.isLoading,
                onPressed: _submit,
              ),
              const SizedBox(height: AppSpacing.lg),
              Row(
                children: [
                  const Expanded(child: Divider(color: AppColors.border)),
                  Padding(
                    padding: const EdgeInsets.symmetric(
                      horizontal: AppSpacing.md,
                    ),
                    child: Text(
                      context.tr('auth.login.or'),
                      style: const TextStyle(color: AppColors.textSecondary),
                    ),
                  ),
                  const Expanded(child: Divider(color: AppColors.border)),
                ],
              ),
              const SizedBox(height: AppSpacing.lg),
              PrimaryButton(
                label: context.tr(
                  isAgent ? 'auth.login.createAgent' : 'auth.login.createPro',
                ),
                icon: Icons.person_add_alt_1_outlined,
                outlined: true,
                onPressed: auth.isLoading
                    ? null
                    : () => Navigator.of(context).push(
                        MaterialPageRoute<void>(
                          builder: (_) => isAgent
                              ? const RegisterAgentView()
                              : const RegisterProView(),
                        ),
                      ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

/// Three reminders of what the professional space is for.
class _Benefits extends StatelessWidget {
  const _Benefits();

  @override
  Widget build(BuildContext context) {
    Widget item(IconData icon, String key) => Expanded(
      child: Column(
        children: [
          Container(
            width: 44,
            height: 44,
            decoration: const BoxDecoration(
              color: AppColors.goldSoft,
              shape: BoxShape.circle,
            ),
            child: Icon(icon, size: 22, color: AppColors.navy),
          ),
          const SizedBox(height: AppSpacing.sm),
          Text(
            context.tr(key),
            textAlign: TextAlign.center,
            style: const TextStyle(
              fontSize: 12.5,
              fontWeight: FontWeight.w600,
              color: AppColors.navy,
              height: 1.25,
            ),
          ),
        ],
      ),
    );

    return Container(
      padding: const EdgeInsets.symmetric(
        horizontal: AppSpacing.md,
        vertical: AppSpacing.lg,
      ),
      decoration: BoxDecoration(
        color: AppColors.surfaceSoft,
        borderRadius: BorderRadius.circular(AppRadius.card),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (AppModeController.instance.isAgent) ...[
            item(Icons.home_work_outlined, 'auth.login.benefit.agentListings'),
            item(Icons.event_available_outlined, 'auth.login.benefit.agentVisits'),
            item(Icons.bar_chart_rounded, 'auth.login.benefit.agentStats'),
          ] else ...[
            item(Icons.campaign_outlined, 'auth.login.benefit.listings'),
            item(Icons.payments_outlined, 'auth.login.benefit.prices'),
            item(Icons.people_outline, 'auth.login.benefit.clients'),
          ],
        ],
      ),
    );
  }
}

import 'dart:async';

import 'package:flutter/material.dart';
import 'package:pinput/pinput.dart';
import 'package:provider/provider.dart';

import '../../l10n/l10n.dart';
import '../../services/auth_service.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../../utils/components/app_snack.dart';
import '../../utils/components/auth_scaffold.dart';
import '../../utils/components/primary_button.dart';
import '../shell/landing_view.dart';

class OtpVerifyView extends StatefulWidget {
  const OtpVerifyView({super.key});

  @override
  State<OtpVerifyView> createState() => _OtpVerifyViewState();
}

class _OtpVerifyViewState extends State<OtpVerifyView> {
  static const _codeLength = 6;
  static const _pinGap = 8.0;

  final _codeController = TextEditingController();
  int _cooldown = 60;
  Timer? _timer;

  @override
  void initState() {
    super.initState();
    _startCooldown();
  }

  void _startCooldown() {
    _cooldown = 60;
    _timer?.cancel();
    _timer = Timer.periodic(const Duration(seconds: 1), (t) {
      if (!mounted) return;
      if (_cooldown <= 1) {
        t.cancel();
        setState(() => _cooldown = 0);
      } else {
        setState(() => _cooldown -= 1);
      }
    });
  }

  @override
  void dispose() {
    _timer?.cancel();
    _codeController.dispose();
    super.dispose();
  }

  Future<void> _verify() async {
    final auth = context.read<AuthService>();
    final code = _codeController.text.trim();
    if (auth.isLoading || code.length != _codeLength) return;

    final ok = await auth.verifyOtp(code);
    if (!mounted) return;

    if (ok) {
      // Code confirmed: open the professional space.
      Navigator.of(context).pushAndRemoveUntil(
        MaterialPageRoute<void>(builder: (_) => const LandingView()),
        (route) => false,
      );
    } else {
      // Let the user type the code again from scratch.
      setState(_codeController.clear);
      if (auth.error != null) showAppSnackBar(context, auth.error!);
    }
  }

  Future<void> _resend() async {
    final auth = context.read<AuthService>();
    if (auth.isLoading) return;

    final ok = await auth.resendOtp();
    if (!mounted) return;

    if (ok) {
      _startCooldown();
      showAppSnackBar(context, context.tr('auth.otp.resent'));
    } else if (auth.error != null) {
      showAppSnackBar(context, auth.error!);
    }
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthService>();
    final identifier = auth.pendingEmail ?? auth.pendingPhone ?? '';

    return AuthScaffold(
      title: context.tr('auth.otp.title'),
      subtitle: identifier.isEmpty
          ? context.tr('auth.otp.subtitle.generic')
          // The address or number stays left-to-right inside Arabic text.
          : context.tr('auth.otp.subtitle.to', {
              'identifier': '\u2066$identifier\u2069',
            }),
      showLanguageSwitcher: false,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          LayoutBuilder(
            builder: (context, constraints) {
              // Shrink the boxes on narrow phones so six of them always fit.
              final available =
                  constraints.maxWidth - _pinGap * (_codeLength - 1);
              final boxWidth = (available / _codeLength)
                  .clamp(36.0, 48.0)
                  .toDouble();

              final defaultPinTheme = PinTheme(
                width: boxWidth,
                height: 52,
                textStyle: TextStyle(
                  fontSize: 20,
                  color: AppColors.navy,
                  fontWeight: AppTheme.semiBold(context),
                ),
                decoration: BoxDecoration(
                  color: AppColors.surfaceSoft,
                  borderRadius: BorderRadius.circular(AppRadius.control),
                  border: Border.all(color: AppColors.border),
                ),
              );

              // The code is always entered left to right, also in Arabic.
              return Center(
                child: Directionality(
                  textDirection: TextDirection.ltr,
                  child: Pinput(
                    length: _codeLength,
                    controller: _codeController,
                    autofocus: true,
                    enabled: !auth.isLoading,
                    defaultPinTheme: defaultPinTheme,
                    focusedPinTheme: defaultPinTheme.copyWith(
                      decoration: defaultPinTheme.decoration?.copyWith(
                        color: AppColors.white,
                        border: Border.all(
                          color: AppColors.primary,
                          width: 1.5,
                        ),
                      ),
                    ),
                    onChanged: (_) => setState(() {}),
                    onCompleted: (_) => _verify(),
                  ),
                ),
              );
            },
          ),
          const SizedBox(height: AppSpacing.xl),
          PrimaryButton(
            label: context.tr('auth.otp.verify'),
            isLoading: auth.isLoading,
            onPressed: _codeController.text.trim().length == _codeLength
                ? _verify
                : null,
          ),
          const SizedBox(height: AppSpacing.lg),
          Center(
            child: TextButton(
              onPressed: (_cooldown == 0 && !auth.isLoading) ? _resend : null,
              child: Text(
                _cooldown == 0
                    ? context.tr('auth.otp.resend')
                    : context.tr('auth.otp.resendIn', {'n': _cooldown}),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

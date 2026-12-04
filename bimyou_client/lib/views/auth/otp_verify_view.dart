import 'dart:async';

import 'package:flutter/material.dart';
import 'package:pinput/pinput.dart';
import 'package:provider/provider.dart';

import '../../helper/auth_gate.dart';
import '../../helper/extension/context_extension.dart';
import '../../l10n/l10n.dart';
import '../../services/auth_service.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../../utils/components/auth_scaffold.dart';
import '../../utils/components/primary_button.dart';
import '../shell/landing_view.dart';

class OtpVerifyView extends StatefulWidget {
  const OtpVerifyView({super.key});

  @override
  State<OtpVerifyView> createState() => _OtpVerifyViewState();
}

class _OtpVerifyViewState extends State<OtpVerifyView> {
  static const int _codeLength = 6;
  static const double _pinGap = 8;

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
      if (!mounted) {
        t.cancel();
        return;
      }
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
    if (auth.isLoading) return;

    final code = _codeController.text.trim();
    if (code.length != _codeLength) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(context.tr('auth.otp.code_invalid'))),
      );
      return;
    }

    final ok = await auth.verifyOtp(code);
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

  Future<void> _resend() async {
    final auth = context.read<AuthService>();
    if (auth.isLoading) return;

    final ok = await auth.resendOtp();
    if (!mounted) return;

    if (ok) {
      _startCooldown();
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(context.tr('auth.otp.resent'))));
    } else if (auth.error != null) {
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(auth.error!)));
    }
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthService>();
    final identifier = auth.pendingEmail ?? auth.pendingPhone;

    // The email/phone is wrapped in isolate marks so it keeps its left-to-right
    // order inside Arabic text.
    final subtitle = identifier == null || identifier.isEmpty
        ? context.tr('auth.otp.subtitle')
        : context.tr('auth.otp.subtitle_to', {
            'identifier': '\u2066$identifier\u2069',
          });

    return AuthScaffold(
      showBack: true,
      logoSize: 120,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          AuthHeading(title: context.tr('auth.otp.title'), subtitle: subtitle),
          LayoutBuilder(
            builder: (context, constraints) {
              // Six boxes plus gaps must fit on a 320dp-wide phone.
              final pinWidth =
                  ((constraints.maxWidth - _pinGap * (_codeLength - 1)) /
                          _codeLength)
                      .clamp(36.0, 48.0)
                      .toDouble();
              final pinTheme = PinTheme(
                width: pinWidth,
                height: AppSpacing.buttonHeight,
                textStyle: AppTheme.textStyle(
                  context,
                  fontSize: 20,
                  fontWeight: FontWeight.w700,
                  color: AppColors.navy,
                ),
                decoration: BoxDecoration(
                  color: AppColors.surfaceSoft,
                  borderRadius: BorderRadius.circular(AppRadius.control),
                  border: Border.all(color: AppColors.border),
                ),
              );
              // Digits are always entered left to right, also in Arabic.
              return Directionality(
                textDirection: TextDirection.ltr,
                child: Center(
                  child: Pinput(
                    length: _codeLength,
                    controller: _codeController,
                    autofocus: true,
                    enabled: !auth.isLoading,
                    keyboardType: TextInputType.number,
                    separatorBuilder: (_) => const SizedBox(width: _pinGap),
                    defaultPinTheme: pinTheme,
                    focusedPinTheme: pinTheme.copyWith(
                      decoration: pinTheme.decoration?.copyWith(
                        color: AppColors.white,
                        border: Border.all(
                          color: AppColors.primary,
                          width: 1.5,
                        ),
                      ),
                    ),
                    onCompleted: (_) => _verify(),
                  ),
                ),
              );
            },
          ),
          const SizedBox(height: AppSpacing.xl),
          PrimaryButton(
            label: context.tr('auth.otp.submit'),
            isLoading: auth.isLoading,
            onPressed: _verify,
          ),
          const SizedBox(height: AppSpacing.lg),
          Center(
            child: TextButton(
              onPressed: _cooldown == 0 && !auth.isLoading ? _resend : null,
              child: Text(
                _cooldown == 0
                    ? context.tr('auth.otp.resend')
                    : context.tr('auth.otp.resend_in', {'n': _cooldown}),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

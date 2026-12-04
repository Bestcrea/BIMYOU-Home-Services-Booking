import 'dart:async';

import 'package:flutter/material.dart';

import '../../helper/auth_gate.dart';
import '../../l10n/l10n.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import 'primary_button.dart';

/// Friendly stand-in for a tab that needs an account (Bookings, Messages) when
/// the user is browsing as a guest: an icon, a short explanation and a primary
/// "Sign in / Create account" button that opens the sign-in gate. Once the user
/// has signed in the shell swaps this for the real screen.
class GuestGateView extends StatelessWidget {
  const GuestGateView({
    super.key,
    required this.icon,
    required this.title,
    required this.message,
    required this.reasonKey,
  });

  final IconData icon;

  /// Already translated heading.
  final String title;

  /// Already translated explanation.
  final String message;

  /// l10n key of the sentence shown on the sign-in screen.
  final String reasonKey;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: SingleChildScrollView(
        padding: const EdgeInsets.all(AppSpacing.xl),
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 420),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Center(
                child: Container(
                  height: 72,
                  width: 72,
                  decoration: const BoxDecoration(
                    color: AppColors.surfaceSoft,
                    shape: BoxShape.circle,
                  ),
                  child: Icon(icon, color: AppColors.primary, size: 34),
                ),
              ),
              const SizedBox(height: AppSpacing.lg),
              Text(
                title,
                textAlign: TextAlign.center,
                style: AppTheme.textStyle(
                  context,
                  fontSize: 18,
                  fontWeight: FontWeight.w700,
                  color: AppColors.navy,
                ),
              ),
              const SizedBox(height: AppSpacing.sm),
              Text(
                message,
                textAlign: TextAlign.center,
                style: const TextStyle(
                  color: AppColors.textSecondary,
                  height: 1.4,
                ),
              ),
              const SizedBox(height: AppSpacing.xl),
              PrimaryButton(
                label: context.tr('auth.guest.cta'),
                icon: Icons.login,
                onPressed: () =>
                    unawaited(AuthGate.require(context, reasonKey: reasonKey)),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

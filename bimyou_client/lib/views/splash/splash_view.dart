import 'package:flutter/material.dart';
import 'package:flutter_animate/flutter_animate.dart';
import 'package:provider/provider.dart';

import '../../data/network/network_connectivity.dart';
import '../../helper/extension/context_extension.dart';
import '../../l10n/l10n.dart';
import '../../services/auth_service.dart';
import '../../services/auth_token_service.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../utils/components/brand_logo.dart';
import '../../utils/components/primary_button.dart';
import '../shell/landing_view.dart';

/// Sequence-driven splash: no fixed timer. connectivity check -> token
/// check -> (if token) restore session -> Home. Browsing is open to everyone:
/// without a token, or with one that is no longer valid, the app opens on
/// Home as a guest (see `AuthGate`); the sign-in screens only appear when a
/// guest tries an account action. No verification gate here — that's a
/// bimyou_provider-only concept.
class SplashView extends StatefulWidget {
  const SplashView({super.key});

  @override
  State<SplashView> createState() => _SplashViewState();
}

class _SplashViewState extends State<SplashView> {
  bool _offline = false;
  bool _unavailable = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _run());
  }

  Future<void> _run() async {
    final online = await NetworkConnectivity.instance.hasConnection();
    if (!mounted) return;

    if (!online) {
      setState(() => _offline = true);
      await Future<void>.delayed(const Duration(seconds: 2));
      if (!mounted) return;
      setState(() => _offline = false);
      return _run();
    }

    final tokenService = context.read<AuthTokenService>();
    try {
      await tokenService.load();
    } catch (_) {
      // Secure storage unreadable (for example a keystore that no longer
      // matches after a device restore): start signed out instead of
      // spinning forever.
      try {
        await AuthTokenService.wipeStoredToken();
      } catch (_) {
        // Nothing more can be done; the in-memory token is empty anyway.
      }
    }
    if (!mounted) return;

    if (!tokenService.isLoggedIn) {
      // No account: browse as a guest (no authenticated request is made).
      context.replacePage<void, void>(const LandingView());
      return;
    }

    final auth = context.read<AuthService>();
    final restored = await auth.restoreSession();
    if (!mounted) return;

    if (restored == SessionRestore.unavailable) {
      setState(() => _unavailable = true);
      return;
    }

    if (restored != SessionRestore.restored || auth.currentUser == null) {
      // Expired or revoked session (the stored token is already cleared):
      // continue as a guest.
      context.replacePage<void, void>(const LandingView());
      return;
    }

    context.replacePage<void, void>(const LandingView());
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(AppSpacing.xl),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                const BrandLogo(size: 200, full: true)
                    .animate()
                    .fadeIn(duration: 400.ms)
                    .scale(
                      begin: const Offset(0.9, 0.9),
                      end: const Offset(1, 1),
                      curve: Curves.easeOutBack,
                    ),
                const SizedBox(height: AppSpacing.xxl),
                if (_unavailable)
                  Column(
                    children: [
                      Text(
                        context.tr('common.splash.unavailable'),
                        textAlign: TextAlign.center,
                        style: const TextStyle(color: AppColors.textSecondary),
                      ),
                      const SizedBox(height: AppSpacing.lg),
                      SizedBox(
                        width: 200,
                        child: PrimaryButton(
                          label: context.tr('common.retry'),
                          outlined: true,
                          onPressed: () {
                            setState(() => _unavailable = false);
                            _run();
                          },
                        ),
                      ),
                    ],
                  )
                else if (_offline)
                  Text(
                    context.tr('common.splash.offline'),
                    textAlign: TextAlign.center,
                    style: const TextStyle(color: AppColors.textSecondary),
                  )
                else
                  SizedBox(
                    height: 22,
                    width: 22,
                    child: CircularProgressIndicator(
                      strokeWidth: 2.4,
                      color: AppColors.primary,
                      semanticsLabel: context.tr('common.loading'),
                    ),
                  ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

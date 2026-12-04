import 'package:flutter/material.dart';
import 'package:flutter_animate/flutter_animate.dart';
import 'package:provider/provider.dart';

import '../../data/network/network_connectivity.dart';
import '../../l10n/l10n.dart';
import '../../services/auth_service.dart';
import '../../services/auth_token_service.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../../utils/components/brand_logo.dart';
import '../auth/login_view.dart';
import '../shell/space_home.dart';

/// Sequence-driven splash: no fixed timer. connectivity check -> token
/// check -> (if token) restore session -> dashboard.
/// Mirrors the reference app's splash mechanics, BIMYON-branded.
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
      // Secure storage unreadable (corrupted keystore): treat as signed out
      // instead of spinning on the splash forever.
    }
    if (!mounted) return;

    if (!tokenService.isLoggedIn) {
      Navigator.of(context).pushReplacement(
        MaterialPageRoute<void>(builder: (_) => const LoginView()),
      );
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
      Navigator.of(context).pushReplacement(
        MaterialPageRoute<void>(builder: (_) => const LoginView()),
      );
      return;
    }

    // Straight to the signed-in space (professional or agent): no document, no review.
    Navigator.of(context).pushReplacement(
      MaterialPageRoute<void>(builder: (_) => spaceHome()),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.symmetric(horizontal: AppSpacing.xxl),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                const BrandLogo(size: 180, full: true)
                    .animate()
                    .fadeIn(duration: 400.ms)
                    .scale(
                      begin: const Offset(0.9, 0.9),
                      end: const Offset(1, 1),
                      curve: Curves.easeOutBack,
                    ),
                const SizedBox(height: AppSpacing.md),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: AppSpacing.md + 2,
                    vertical: AppSpacing.xs + 1,
                  ),
                  decoration: BoxDecoration(
                    color: AppColors.goldSoft,
                    borderRadius: BorderRadius.circular(AppRadius.pill),
                  ),
                  child: Text(
                    context.tr('common.appName'),
                    style: TextStyle(
                      color: AppColors.navy,
                      fontSize: 15,
                      fontWeight: AppTheme.semiBold(context),
                    ),
                  ),
                ).animate().fadeIn(delay: 200.ms, duration: 400.ms),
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
                      OutlinedButton(
                        style: OutlinedButton.styleFrom(
                          minimumSize: const Size(160, AppSpacing.buttonHeight),
                        ),
                        onPressed: () {
                          setState(() => _unavailable = false);
                          _run();
                        },
                        child: Text(context.tr('common.retry')),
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
                  const SizedBox(
                    height: 22,
                    width: 22,
                    child: CircularProgressIndicator(strokeWidth: 2.4),
                  ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

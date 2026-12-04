import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:provider/provider.dart';

import '../l10n/l10n.dart';
import '../l10n/locale_controller.dart';
import '../pro/themes/agent_colors.dart';
import '../shared/shared_strings.dart';
import '../shared/ui/ui_kit.dart';
import '../themes/colors.dart';
import '../themes/spacing.dart';
import '../themes/theme.dart';
import '../utils/components/brand_logo.dart';
import '../utils/components/language_switcher.dart';
import 'app_mode.dart';
import 'onboarding_view.dart';

/// Shown at launch until the user says whether they are a client, a
/// professional or a real-estate agent (after a three-page introduction the
/// very first time). Runs in its own tiny app (own theme and language), because
/// no side of the app exists yet at that point.
class RoleChoiceApp extends StatefulWidget {
  const RoleChoiceApp({super.key});

  @override
  State<RoleChoiceApp> createState() => _RoleChoiceAppState();
}

class _RoleChoiceAppState extends State<RoleChoiceApp> {
  final LocaleController _localeController = LocaleController();

  @override
  void initState() {
    super.initState();
    _localeController.load();
  }

  @override
  void dispose() {
    _localeController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return ChangeNotifierProvider<LocaleController>.value(
      value: _localeController,
      child: Consumer<LocaleController>(
        builder: (context, localeController, _) => MaterialApp(
          title: 'BIMYON',
          debugShowCheckedModeBanner: false,
          locale: localeController.locale,
          supportedLocales: L10n.supportedLocales,
          localizationsDelegates: const [
            GlobalMaterialLocalizations.delegate,
            GlobalWidgetsLocalizations.delegate,
            GlobalCupertinoLocalizations.delegate,
          ],
          theme: AppTheme.forLocale(localeController.locale),
          themeMode: ThemeMode.light,
          home: const _OnboardingGate(),
        ),
      ),
    );
  }
}

/// Shows the introduction once (remembered in secure storage), then the choice
/// of space. A storage failure just means the introduction is shown again.
class _OnboardingGate extends StatefulWidget {
  const _OnboardingGate();

  @override
  State<_OnboardingGate> createState() => _OnboardingGateState();
}

class _OnboardingGateState extends State<_OnboardingGate> {
  static const String _storageKey = 'onboarding_done';

  final FlutterSecureStorage _storage = const FlutterSecureStorage();
  bool _loaded = false;
  bool _done = false;

  @override
  void initState() {
    super.initState();
    _read();
  }

  Future<void> _read() async {
    var done = false;
    try {
      done = await _storage.read(key: _storageKey) == '1';
    } catch (_) {
      done = false;
    }
    if (!mounted) return;
    setState(() {
      _done = done;
      _loaded = true;
    });
  }

  Future<void> _finish() async {
    setState(() => _done = true);
    try {
      await _storage.write(key: _storageKey, value: '1');
    } catch (_) {
      // Not remembered: the introduction will simply show again next launch.
    }
  }

  @override
  Widget build(BuildContext context) {
    if (!_loaded) {
      return const Scaffold(backgroundColor: AppColors.background);
    }
    return _done
        ? const RoleChoiceView()
        : OnboardingView(onDone: _finish);
  }
}

class RoleChoiceView extends StatelessWidget {
  const RoleChoiceView({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsetsDirectional.fromSTEB(
            AppSpacing.page,
            AppSpacing.sm,
            AppSpacing.page,
            AppSpacing.xl,
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              const Row(
                children: [
                  BrandLogo(size: 46, full: true),
                  Spacer(),
                  LanguageSwitcher(),
                ],
              ),
              const SizedBox(height: AppSpacing.xl + 4),
              Text(
                context.tr('app.role.title'),
                style: AppTheme.textStyle(
                  context,
                  fontSize: 30,
                  fontWeight: FontWeight.w800,
                  color: AppColors.navy,
                  height: 1.12,
                ),
              ),
              const SizedBox(height: AppSpacing.sm),
              Text(
                context.tr('app.role.subtitle'),
                style: AppTheme.textStyle(
                  context,
                  fontSize: 16,
                  color: AppColors.textSecondary,
                  height: 1.45,
                ),
              ),
              const SizedBox(height: AppSpacing.xl),
              _RoleCard(
                icon: Icons.person_search_rounded,
                accent: AppColors.primary,
                soft: AppColors.blueTint,
                title: context.tr('app.role.client.title'),
                description: context.tr('app.role.client.desc'),
                onTap: () => AppModeController.instance.choose(AppMode.client),
              ),
              const SizedBox(height: AppSpacing.md),
              _RoleCard(
                icon: Icons.handyman_rounded,
                accent: AppColors.gold,
                soft: AppColors.goldSoft,
                title: context.tr('app.role.pro.title'),
                description: context.tr('app.role.pro.desc'),
                onTap: () => AppModeController.instance.choose(AppMode.pro),
              ),
              const SizedBox(height: AppSpacing.md),
              _RoleCard(
                icon: Icons.apartment_rounded,
                accent: AgentColors.primary,
                soft: AgentColors.soft,
                title: context.tr('app.role.agent.title'),
                description: context.tr('app.role.agent.desc'),
                onTap: () => AppModeController.instance.choose(AppMode.agent),
              ),
              const SizedBox(height: AppSpacing.xl),
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Icon(
                    Icons.swap_horiz_rounded,
                    size: 20,
                    color: AppColors.textSecondary,
                  ),
                  const SizedBox(width: AppSpacing.sm),
                  Expanded(
                    child: Text(
                      st(context, 'role.note'),
                      style: AppTheme.textStyle(
                        context,
                        fontSize: 13.5,
                        color: AppColors.textSecondary,
                        height: 1.4,
                      ),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _RoleCard extends StatelessWidget {
  const _RoleCard({
    required this.icon,
    required this.accent,
    required this.soft,
    required this.title,
    required this.description,
    required this.onTap,
  });

  final IconData icon;
  final Color accent;
  final Color soft;
  final String title;
  final String description;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      button: true,
      label: title,
      child: UiCard(
        onTap: onTap,
        shadow: true,
        padding: const EdgeInsets.all(AppSpacing.lg),
        child: Row(
          children: [
            UiIconBadge(icon: icon, color: accent, background: soft, size: 58),
            const SizedBox(width: AppSpacing.lg),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    title,
                    style: AppTheme.textStyle(
                      context,
                      fontSize: 18,
                      fontWeight: FontWeight.w800,
                      color: AppColors.navy,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    description,
                    style: AppTheme.textStyle(
                      context,
                      fontSize: 14,
                      color: AppColors.textSecondary,
                      height: 1.35,
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(width: AppSpacing.sm),
            Container(
              width: 34,
              height: 34,
              decoration: BoxDecoration(color: soft, shape: BoxShape.circle),
              // Material arrows mirror by themselves in right-to-left.
              child: Icon(
                Icons.arrow_forward_rounded,
                size: 18,
                color: accent,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

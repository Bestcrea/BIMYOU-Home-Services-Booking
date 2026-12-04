import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../app/app_mode.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../../utils/components/brand_logo.dart';
import '../shared_strings.dart';

/// Page layouts of the sign-in and sign-up screens, shared by the client and
/// the professional/agent spaces (each passes its own language switcher, which
/// needs that space's providers).
///
///  * [AuthPageLayout]: sign-in style. Soft blue sky, logo and language switch
///    on top, a big headline, then the form in a floating white card.
///  * [RegisterPageLayout]: sign-up style. Account type tabs, step bar,
///    headline and fields straight on the page, with a fixed action bar at the
///    bottom (Back / Continue) that stays above the keyboard.

/// Round white back button.
class AuthBackButton extends StatelessWidget {
  const AuthBackButton({super.key, this.onPressed});

  final VoidCallback? onPressed;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: AppColors.white,
      shape: const CircleBorder(side: BorderSide(color: AppColors.border)),
      child: InkWell(
        customBorder: const CircleBorder(),
        onTap: onPressed ?? () => Navigator.of(context).maybePop(),
        child: const SizedBox(
          width: 44,
          height: 44,
          child: Icon(Icons.arrow_back_rounded, color: AppColors.navy),
        ),
      ),
    );
  }
}

class _Disc extends StatelessWidget {
  const _Disc({required this.size, required this.color});

  final double size;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return IgnorePointer(
      child: Container(
        width: size,
        height: size,
        decoration: BoxDecoration(color: color, shape: BoxShape.circle),
      ),
    );
  }
}

/// Sign-in style page (see the library comment).
class AuthPageLayout extends StatelessWidget {
  const AuthPageLayout({
    super.key,
    required this.child,
    required this.languageSwitcher,
    this.title,
    this.subtitle,
    this.footer,
    this.showBack = false,
  });

  /// Content of the white card.
  final Widget child;

  /// The space's compact language switcher.
  final Widget languageSwitcher;

  /// Headline above the card (the card then only holds the form).
  final String? title;
  final String? subtitle;

  /// Shown under the card (links such as "Create an account").
  final Widget? footer;

  final bool showBack;

  @override
  Widget build(BuildContext context) {
    final heading = title;
    final sub = subtitle;
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle.dark.copyWith(
        statusBarColor: Colors.transparent,
      ),
      child: Scaffold(
        backgroundColor: AppColors.background,
        body: Stack(
          children: [
            const Positioned.fill(
              child: DecoratedBox(
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    begin: Alignment.topCenter,
                    end: Alignment.bottomCenter,
                    colors: [AppColors.blueTint, AppColors.background],
                    stops: [0, 0.42],
                  ),
                ),
              ),
            ),
            PositionedDirectional(
              top: -80,
              end: -60,
              child: _Disc(
                size: 240,
                color: AppColors.primary.withValues(alpha: 0.06),
              ),
            ),
            PositionedDirectional(
              top: 150,
              start: -90,
              child: _Disc(
                size: 170,
                color: AppColors.gold.withValues(alpha: 0.13),
              ),
            ),
            SafeArea(
              child: LayoutBuilder(
                builder: (context, constraints) => SingleChildScrollView(
                  keyboardDismissBehavior:
                      ScrollViewKeyboardDismissBehavior.onDrag,
                  padding: const EdgeInsetsDirectional.fromSTEB(
                    AppSpacing.page,
                    AppSpacing.sm,
                    AppSpacing.page,
                    AppSpacing.xl,
                  ),
                  child: ConstrainedBox(
                    constraints: BoxConstraints(
                      minHeight: math.max(
                        0.0,
                        constraints.maxHeight - AppSpacing.sm - AppSpacing.xl,
                      ),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Row(
                          children: [
                            if (showBack) ...[
                              const AuthBackButton(),
                              const SizedBox(width: AppSpacing.md),
                            ],
                            const BrandLogo(size: 46, full: true),
                            const Spacer(),
                            languageSwitcher,
                          ],
                        ),
                        const SizedBox(height: AppSpacing.xl + AppSpacing.sm),
                        if (heading != null)
                          Text(
                            heading,
                            style: AppTheme.textStyle(
                              context,
                              fontSize: 31,
                              fontWeight: FontWeight.w800,
                              color: AppColors.navy,
                              height: 1.1,
                            ),
                          ),
                        if (sub != null) ...[
                          const SizedBox(height: AppSpacing.sm),
                          Text(
                            sub,
                            style: AppTheme.textStyle(
                              context,
                              fontSize: 16,
                              color: AppColors.textSecondary,
                              height: 1.4,
                            ),
                          ),
                        ],
                        if (heading != null || sub != null)
                          const SizedBox(height: AppSpacing.xl),
                        TweenAnimationBuilder<double>(
                          tween: Tween<double>(begin: 0, end: 1),
                          duration: const Duration(milliseconds: 450),
                          curve: Curves.easeOutCubic,
                          builder: (context, value, card) => Opacity(
                            opacity: value,
                            child: Transform.translate(
                              offset: Offset(0, 22 * (1 - value)),
                              child: card,
                            ),
                          ),
                          child: Container(
                            padding: const EdgeInsets.all(AppSpacing.xl - 2),
                            decoration: BoxDecoration(
                              color: AppColors.white,
                              borderRadius: BorderRadius.circular(28),
                              border: Border.all(color: AppColors.border),
                              boxShadow: AppShadows.card,
                            ),
                            child: child,
                          ),
                        ),
                        if (footer != null) ...[
                          const SizedBox(height: AppSpacing.xl),
                          footer!,
                        ],
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// Sign-up style page (see the library comment).
class RegisterPageLayout extends StatelessWidget {
  const RegisterPageLayout({
    super.key,
    required this.languageSwitcher,
    required this.title,
    required this.body,
    required this.actions,
    this.subtitle,
    this.roleTabs,
    this.stepBar,
    this.footer,
    this.onBack,
  });

  final Widget languageSwitcher;
  final String title;
  final String? subtitle;

  /// [AuthRoleTabs] (account type), shown first.
  final Widget? roleTabs;

  /// [UiStepBar], shown under the tabs.
  final Widget? stepBar;

  /// The fields of the current step.
  final Widget body;

  /// The Back / Continue buttons, pinned to the bottom of the screen.
  final Widget actions;

  /// Shown under the fields ("Already have an account? Sign in").
  final Widget? footer;

  /// Defaults to popping the page.
  final VoidCallback? onBack;

  @override
  Widget build(BuildContext context) {
    final sub = subtitle;
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle.dark.copyWith(
        statusBarColor: Colors.transparent,
      ),
      child: Scaffold(
        backgroundColor: AppColors.background,
        body: SafeArea(
          bottom: false,
          child: Column(
            children: [
              Padding(
                padding: const EdgeInsetsDirectional.fromSTEB(
                  AppSpacing.page,
                  AppSpacing.sm,
                  AppSpacing.page,
                  AppSpacing.sm,
                ),
                child: Row(
                  children: [
                    AuthBackButton(onPressed: onBack),
                    const Spacer(),
                    languageSwitcher,
                  ],
                ),
              ),
              Expanded(
                child: SingleChildScrollView(
                  keyboardDismissBehavior:
                      ScrollViewKeyboardDismissBehavior.onDrag,
                  padding: const EdgeInsetsDirectional.fromSTEB(
                    AppSpacing.page,
                    AppSpacing.sm,
                    AppSpacing.page,
                    AppSpacing.xl,
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      if (roleTabs != null) ...[
                        roleTabs!,
                        const SizedBox(height: AppSpacing.xl),
                      ],
                      if (stepBar != null) ...[
                        stepBar!,
                        const SizedBox(height: AppSpacing.xl),
                      ],
                      Text(
                        title,
                        style: AppTheme.textStyle(
                          context,
                          fontSize: 27,
                          fontWeight: FontWeight.w800,
                          color: AppColors.navy,
                          height: 1.12,
                        ),
                      ),
                      if (sub != null) ...[
                        const SizedBox(height: AppSpacing.xs + 2),
                        Text(
                          sub,
                          style: AppTheme.textStyle(
                            context,
                            fontSize: 15,
                            color: AppColors.textSecondary,
                            height: 1.4,
                          ),
                        ),
                      ],
                      const SizedBox(height: AppSpacing.xl),
                      body,
                      if (footer != null) ...[
                        const SizedBox(height: AppSpacing.xl),
                        footer!,
                      ],
                    ],
                  ),
                ),
              ),
              Container(
                decoration: const BoxDecoration(
                  color: AppColors.white,
                  border: Border(top: BorderSide(color: AppColors.border)),
                ),
                padding: const EdgeInsetsDirectional.fromSTEB(
                  AppSpacing.page,
                  AppSpacing.md,
                  AppSpacing.page,
                  AppSpacing.md,
                ),
                child: SafeArea(top: false, child: actions),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

/// "I am a … Client | Professional | Agent" selector at the top of the sign-up
/// pages. Picking another account type opens that space's sign-up.
class AuthRoleTabs extends StatelessWidget {
  const AuthRoleTabs({
    super.key,
    required this.current,
    required this.onChanged,
  });

  final AppMode current;
  final ValueChanged<AppMode> onChanged;

  static const List<(AppMode, IconData, String)> _items = [
    (AppMode.client, Icons.person_rounded, 'role.tab.client'),
    (AppMode.pro, Icons.handyman_rounded, 'role.tab.pro'),
    (AppMode.agent, Icons.apartment_rounded, 'role.tab.agent'),
  ];

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          st(context, 'role.tab.title'),
          style: AppTheme.textStyle(
            context,
            fontSize: 13,
            fontWeight: FontWeight.w700,
            color: AppColors.textSecondary,
          ),
        ),
        const SizedBox(height: AppSpacing.sm),
        Container(
          padding: const EdgeInsets.all(4),
          decoration: BoxDecoration(
            color: AppColors.surfaceSoft,
            borderRadius: BorderRadius.circular(20),
            border: Border.all(color: AppColors.border),
          ),
          child: Row(
            children: [
              for (final (mode, icon, key) in _items)
                Expanded(
                  child: _RoleTab(
                    icon: icon,
                    label: st(context, key),
                    selected: mode == current,
                    onTap: () {
                      if (mode != current) onChanged(mode);
                    },
                  ),
                ),
            ],
          ),
        ),
      ],
    );
  }
}

class _RoleTab extends StatelessWidget {
  const _RoleTab({
    required this.icon,
    required this.label,
    required this.selected,
    required this.onTap,
  });

  final IconData icon;
  final String label;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final color = selected ? AppColors.white : AppColors.navy;
    return Semantics(
      button: true,
      selected: selected,
      label: label,
      excludeSemantics: true,
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(16),
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 200),
          curve: Curves.easeOut,
          padding: const EdgeInsets.symmetric(vertical: 10, horizontal: 4),
          decoration: BoxDecoration(
            color: selected ? AppColors.primary : Colors.transparent,
            borderRadius: BorderRadius.circular(16),
          ),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(icon, size: 22, color: color),
              const SizedBox(height: 4),
              FittedBox(
                fit: BoxFit.scaleDown,
                child: Text(
                  label,
                  maxLines: 1,
                  style: AppTheme.textStyle(
                    context,
                    fontSize: 12.5,
                    fontWeight: FontWeight.w700,
                    color: color,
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

/// Segmented progress bar with "Step 2 of 3" and the name of the step.
class UiStepBar extends StatelessWidget {
  const UiStepBar({
    super.key,
    required this.step,
    required this.total,
    this.label,
  });

  /// Zero-based index of the current step.
  final int step;
  final int total;

  /// Name of the current step, shown at the end of the line.
  final String? label;

  @override
  Widget build(BuildContext context) {
    final name = label;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Row(
          children: [
            for (var i = 0; i < total; i++)
              Expanded(
                child: AnimatedContainer(
                  duration: const Duration(milliseconds: 250),
                  height: 6,
                  margin: EdgeInsetsDirectional.only(
                    end: i == total - 1 ? 0 : 6,
                  ),
                  decoration: BoxDecoration(
                    color: i <= step ? AppColors.primary : AppColors.border,
                    borderRadius: BorderRadius.circular(3),
                  ),
                ),
              ),
          ],
        ),
        const SizedBox(height: AppSpacing.sm),
        Row(
          children: [
            Text(
              st(context, 'auth.step.of', {'n': step + 1, 'total': total}),
              style: AppTheme.textStyle(
                context,
                fontSize: 13,
                fontWeight: FontWeight.w800,
                color: AppColors.primary,
              ),
            ),
            if (name != null) ...[
              const SizedBox(width: AppSpacing.md),
              Expanded(
                child: Text(
                  name,
                  maxLines: 1,
                  textAlign: TextAlign.end,
                  overflow: TextOverflow.ellipsis,
                  style: AppTheme.textStyle(
                    context,
                    fontSize: 13,
                    color: AppColors.textSecondary,
                  ),
                ),
              ),
            ],
          ],
        ),
      ],
    );
  }
}

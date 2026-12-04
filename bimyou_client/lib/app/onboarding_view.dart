import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../l10n/l10n.dart';
import '../shared/shared_strings.dart';
import '../shared/ui/category_glyph.dart';
import '../shared/ui/ui_kit.dart';
import '../themes/colors.dart';
import '../themes/spacing.dart';
import '../themes/theme.dart';
import '../utils/components/brand_logo.dart';
import '../utils/components/language_switcher.dart';

/// Three introduction screens shown once, before the choice of space:
///  1. the electrician photo (`electricity.webp`),
///  2. the plumber photo (`plombie.jpeg`),
///  3. a smartphone showing the services and categories of the app.
///
/// "Skip" (top) and the main button (bottom) both end in [onDone].
class OnboardingView extends StatefulWidget {
  const OnboardingView({super.key, required this.onDone});

  final VoidCallback onDone;

  @override
  State<OnboardingView> createState() => _OnboardingViewState();
}

class _OnboardingViewState extends State<OnboardingView> {
  static const int _pageCount = 3;

  final PageController _controller = PageController();
  int _page = 0;

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  void _next() {
    if (_page >= _pageCount - 1) {
      widget.onDone();
      return;
    }
    _controller.nextPage(
      duration: const Duration(milliseconds: 320),
      curve: Curves.easeOutCubic,
    );
  }

  @override
  Widget build(BuildContext context) {
    final last = _page == _pageCount - 1;
    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle.dark.copyWith(
        statusBarColor: Colors.transparent,
      ),
      child: Scaffold(
        backgroundColor: AppColors.white,
        body: Column(
          children: [
            Expanded(
              child: Stack(
                children: [
                  PageView.builder(
                    controller: _controller,
                    itemCount: _pageCount,
                    onPageChanged: (value) => setState(() => _page = value),
                    itemBuilder: (context, index) =>
                        _OnboardingPage(index: index),
                  ),
                  SafeArea(
                    bottom: false,
                    child: Padding(
                      padding: const EdgeInsetsDirectional.fromSTEB(
                        AppSpacing.lg,
                        AppSpacing.sm,
                        AppSpacing.lg,
                        0,
                      ),
                      // Fixed height: the pills would otherwise stretch to the
                      // whole height of the page.
                      child: SizedBox(
                        height: 44,
                        child: Row(
                        children: [
                          Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 4,
                              vertical: 2,
                            ),
                            decoration: BoxDecoration(
                              color: AppColors.white.withValues(alpha: 0.92),
                              borderRadius: BorderRadius.circular(
                                AppRadius.pill,
                              ),
                            ),
                            child: const LanguageSwitcher(),
                          ),
                          const Spacer(),
                          Material(
                            color: AppColors.white.withValues(alpha: 0.92),
                            borderRadius: BorderRadius.circular(
                              AppRadius.pill,
                            ),
                            child: InkWell(
                              borderRadius: BorderRadius.circular(
                                AppRadius.pill,
                              ),
                              onTap: widget.onDone,
                              child: Padding(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: AppSpacing.lg,
                                  vertical: 10,
                                ),
                                child: Text(
                                  context.tr('onboarding.skip'),
                                  style: AppTheme.textStyle(
                                    context,
                                    fontSize: 14,
                                    fontWeight: FontWeight.w700,
                                    color: AppColors.navy,
                                  ),
                                ),
                              ),
                            ),
                          ),
                        ],
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            ),
            Container(
              color: AppColors.white,
              padding: const EdgeInsetsDirectional.fromSTEB(
                AppSpacing.page,
                AppSpacing.sm,
                AppSpacing.page,
                AppSpacing.md,
              ),
              child: SafeArea(
                top: false,
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        for (var i = 0; i < _pageCount; i++)
                          AnimatedContainer(
                            duration: const Duration(milliseconds: 220),
                            margin: const EdgeInsets.symmetric(horizontal: 4),
                            width: i == _page ? 28 : 8,
                            height: 8,
                            decoration: BoxDecoration(
                              color: i == _page
                                  ? AppColors.primary
                                  : AppColors.border,
                              borderRadius: BorderRadius.circular(4),
                            ),
                          ),
                      ],
                    ),
                    const SizedBox(height: AppSpacing.lg),
                    SizedBox(
                      width: double.infinity,
                      height: 56,
                      child: FilledButton(
                        onPressed: _next,
                        child: Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Text(
                              context.tr(
                                last ? 'onboarding.start' : 'onboarding.continue',
                              ),
                            ),
                            const SizedBox(width: 8),
                            const Icon(Icons.arrow_forward_rounded, size: 20),
                          ],
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// One page: illustration on top, headline and description underneath.
class _OnboardingPage extends StatelessWidget {
  const _OnboardingPage({required this.index});

  final int index;

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Expanded(
          flex: 11,
          child: ClipRRect(
            borderRadius: const BorderRadius.vertical(
              bottom: Radius.circular(40),
            ),
            child: switch (index) {
              0 => _PhotoSlide(
                asset: 'assets/images/onboarding/electricity.webp',
                alignment: const Alignment(0.55, -0.15),
                kind: 'electricity',
                label: st(context, 'cat.electricity'),
              ),
              1 => _PhotoSlide(
                asset: 'assets/images/onboarding/plombie.jpeg',
                alignment: const Alignment(0, 0.3),
                kind: 'plumbing',
                label: st(context, 'cat.plumbing'),
              ),
              _ => const _PhoneSlide(),
            },
          ),
        ),
        Expanded(
          flex: 8,
          child: SingleChildScrollView(
            physics: const NeverScrollableScrollPhysics(),
            padding: const EdgeInsetsDirectional.fromSTEB(
              AppSpacing.page + 4,
              AppSpacing.xl,
              AppSpacing.page + 4,
              0,
            ),
            child: Column(
              children: [
                Text(
                  st(context, 'ob.${index + 1}.title'),
                  textAlign: TextAlign.center,
                  style: AppTheme.textStyle(
                    context,
                    fontSize: 27,
                    fontWeight: FontWeight.w800,
                    color: AppColors.navy,
                    height: 1.15,
                  ),
                ),
                const SizedBox(height: AppSpacing.md),
                Text(
                  st(context, 'ob.${index + 1}.text'),
                  textAlign: TextAlign.center,
                  style: AppTheme.textStyle(
                    context,
                    fontSize: 16,
                    color: AppColors.textSecondary,
                    height: 1.5,
                  ),
                ),
              ],
            ),
          ),
        ),
      ],
    );
  }
}

/// Full-bleed photo with a small category badge floating over it.
class _PhotoSlide extends StatelessWidget {
  const _PhotoSlide({
    required this.asset,
    required this.alignment,
    required this.kind,
    required this.label,
  });

  final String asset;
  final Alignment alignment;
  final String kind;
  final String label;

  @override
  Widget build(BuildContext context) {
    return Stack(
      fit: StackFit.expand,
      children: [
        Image.asset(
          asset,
          fit: BoxFit.cover,
          alignment: alignment,
          errorBuilder: (context, error, stackTrace) =>
              const ColoredBox(color: AppColors.blueTint),
        ),
        const DecoratedBox(
          decoration: BoxDecoration(
            gradient: LinearGradient(
              begin: Alignment.topCenter,
              end: Alignment.bottomCenter,
              colors: [Color(0x00000000), Color(0x59061030)],
              stops: [0.55, 1],
            ),
          ),
        ),
        PositionedDirectional(
          start: AppSpacing.page,
          bottom: AppSpacing.xl,
          child: _FloatingCard(
            leading: Container(
              width: 40,
              height: 40,
              decoration: BoxDecoration(
                color: AppColors.blueTint,
                borderRadius: BorderRadius.circular(13),
              ),
              alignment: Alignment.center,
              child: CategoryGlyph(
                kind: kind,
                size: 22,
                color: AppColors.primary,
              ),
            ),
            title: label,
            caption: st(context, 'ob.badge.near'),
          ),
        ),
      ],
    );
  }
}

/// Small white card with an icon, a bold line and a grey line.
class _FloatingCard extends StatelessWidget {
  const _FloatingCard({
    required this.leading,
    required this.title,
    required this.caption,
  });

  final Widget leading;
  final String title;
  final String caption;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsetsDirectional.fromSTEB(10, 10, 16, 10),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(18),
        boxShadow: const [
          BoxShadow(
            color: Color(0x290B1F3A),
            blurRadius: 18,
            offset: Offset(0, 8),
          ),
        ],
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          leading,
          const SizedBox(width: 10),
          Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                title,
                style: AppTheme.textStyle(
                  context,
                  fontSize: 14,
                  fontWeight: FontWeight.w800,
                  color: AppColors.navy,
                ),
              ),
              Text(
                caption,
                style: AppTheme.textStyle(
                  context,
                  fontSize: 12,
                  color: AppColors.textSecondary,
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

/// Third screen: a smartphone showing the home of the app (search, categories
/// with the website's icons, services) and two floating feature cards.
class _PhoneSlide extends StatelessWidget {
  const _PhoneSlide();

  @override
  Widget build(BuildContext context) {
    return DecoratedBox(
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          begin: Alignment.topCenter,
          end: Alignment.bottomCenter,
          colors: [AppColors.blueTint, Color(0xFFF4F7FE)],
        ),
      ),
      child: SafeArea(
        child: Padding(
          padding: const EdgeInsets.fromLTRB(
            AppSpacing.lg,
            AppSpacing.xxl + AppSpacing.md,
            AppSpacing.lg,
            AppSpacing.lg,
          ),
          child: FittedBox(
            fit: BoxFit.contain,
            child: SizedBox(
              width: 330,
              height: 420,
              child: Stack(
                clipBehavior: Clip.none,
                children: [
                  const Align(alignment: Alignment.center, child: _Phone()),
                  PositionedDirectional(
                    start: 0,
                    top: 46,
                    child: _FloatingCard(
                      leading: Container(
                        width: 34,
                        height: 34,
                        decoration: BoxDecoration(
                          color: AppColors.successSoft,
                          borderRadius: BorderRadius.circular(11),
                        ),
                        child: const Icon(
                          Icons.check_circle_rounded,
                          size: 20,
                          color: AppColors.success,
                        ),
                      ),
                      title: st(context, 'ob.float.booked'),
                      caption: 'BIMYON',
                    ),
                  ),
                  PositionedDirectional(
                    end: 0,
                    bottom: 58,
                    child: _FloatingCard(
                      leading: Container(
                        width: 34,
                        height: 34,
                        decoration: BoxDecoration(
                          color: AppColors.goldSoft,
                          borderRadius: BorderRadius.circular(11),
                        ),
                        child: const Icon(
                          Icons.chat_bubble_rounded,
                          size: 18,
                          color: AppColors.gold,
                        ),
                      ),
                      title: st(context, 'ob.float.chat'),
                      caption: 'BIMYON',
                    ),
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

class _Phone extends StatelessWidget {
  const _Phone();

  static const List<(String, String)> _categories = [
    ('plumbing', 'cat.plumbing'),
    ('electricity', 'cat.electricity'),
    ('painting', 'cat.painting'),
    ('cleaning', 'cat.cleaning'),
    ('garden', 'cat.garden'),
    ('realestate', 'cat.realestate'),
  ];

  @override
  Widget build(BuildContext context) {
    return Container(
      width: 196,
      height: 400,
      padding: const EdgeInsets.all(7),
      decoration: BoxDecoration(
        color: AppColors.navy,
        borderRadius: BorderRadius.circular(34),
        boxShadow: const [
          BoxShadow(
            color: Color(0x400B1F3A),
            blurRadius: 30,
            offset: Offset(0, 16),
          ),
        ],
      ),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(28),
        child: ColoredBox(
          color: AppColors.background,
          child: Padding(
            padding: const EdgeInsets.fromLTRB(10, 14, 10, 10),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Row(
                  children: [
                    const BrandLogo(size: 18),
                    const SizedBox(width: 5),
                    Text(
                      'BIMYON',
                      style: AppTheme.textStyle(
                        context,
                        fontSize: 11,
                        fontWeight: FontWeight.w800,
                        color: AppColors.primary,
                      ),
                    ),
                    const Spacer(),
                    const Icon(
                      Icons.notifications_none_rounded,
                      size: 16,
                      color: AppColors.navy,
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Container(
                  height: 30,
                  padding: const EdgeInsets.symmetric(horizontal: 9),
                  decoration: BoxDecoration(
                    color: AppColors.white,
                    borderRadius: BorderRadius.circular(11),
                    border: Border.all(color: AppColors.border),
                  ),
                  child: Row(
                    children: [
                      const Icon(
                        Icons.search_rounded,
                        size: 14,
                        color: AppColors.textSecondary,
                      ),
                      const SizedBox(width: 6),
                      Expanded(
                        child: Text(
                          st(context, 'ob.phone.search'),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: AppTheme.textStyle(
                            context,
                            fontSize: 9.5,
                            color: AppColors.textSecondary,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 12),
                Wrap(
                  alignment: WrapAlignment.spaceBetween,
                  runSpacing: 8,
                  children: [
                    for (final (kind, key) in _categories)
                      SizedBox(
                        width: 52,
                        child: Column(
                          children: [
                            Container(
                              width: 40,
                              height: 40,
                              decoration: BoxDecoration(
                                color: AppColors.blueTint,
                                borderRadius: BorderRadius.circular(13),
                              ),
                              alignment: Alignment.center,
                              child: CategoryGlyph(
                                kind: kind,
                                size: 19,
                                color: AppColors.primary,
                              ),
                            ),
                            const SizedBox(height: 3),
                            Text(
                              st(context, key),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              textAlign: TextAlign.center,
                              style: AppTheme.textStyle(
                                context,
                                fontSize: 8.5,
                                fontWeight: FontWeight.w600,
                                color: AppColors.navy,
                              ),
                            ),
                          ],
                        ),
                      ),
                  ],
                ),
                const SizedBox(height: 12),
                const _PhoneServiceCard(kind: 'plumbing', key2: 'cat.plumbing'),
                const SizedBox(height: 8),
                const _PhoneServiceCard(
                  kind: 'electricity',
                  key2: 'cat.electricity',
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class _PhoneServiceCard extends StatelessWidget {
  const _PhoneServiceCard({required this.kind, required this.key2});

  final String kind;
  final String key2;

  @override
  Widget build(BuildContext context) {
    return UiCard(
      radius: 14,
      padding: const EdgeInsets.all(8),
      child: Row(
        children: [
          Container(
            width: 32,
            height: 32,
            decoration: BoxDecoration(
              color: AppColors.blueTint,
              borderRadius: BorderRadius.circular(10),
            ),
            alignment: Alignment.center,
            child: CategoryGlyph(
              kind: kind,
              size: 16,
              color: AppColors.primary,
            ),
          ),
          const SizedBox(width: 7),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  st(context, key2),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: AppTheme.textStyle(
                    context,
                    fontSize: 9.5,
                    fontWeight: FontWeight.w700,
                    color: AppColors.navy,
                  ),
                ),
                const SizedBox(height: 4),
                Container(
                  height: 4,
                  width: 46,
                  decoration: BoxDecoration(
                    color: AppColors.border,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
              ],
            ),
          ),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
            decoration: BoxDecoration(
              color: AppColors.primary,
              borderRadius: BorderRadius.circular(8),
            ),
            child: Text(
              st(context, 'ob.phone.book'),
              style: AppTheme.textStyle(
                context,
                fontSize: 8,
                fontWeight: FontWeight.w700,
                color: AppColors.white,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

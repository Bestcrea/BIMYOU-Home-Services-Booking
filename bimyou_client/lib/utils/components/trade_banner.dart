import 'package:flutter/material.dart';

import '../../l10n/l10n.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import 'trade_art.dart';

/// Promotional banner of one trade, in the style of the website's banners:
/// a small label (the category name), a big headline, one sentence, a call to
/// action and the trade's animated illustration with floating shapes.
///
/// The headline and sentence come from `home.banner.<kind>.title` / `.text`
/// (ar, fr, en), so every trade has its own message.
class TradeBanner extends StatefulWidget {
  const TradeBanner({
    super.key,
    required this.kind,
    required this.label,
    this.onTap,
    this.height = 232,
  });

  final TradeKind kind;

  /// Already translated category name (the small label above the headline).
  final String label;
  final VoidCallback? onTap;
  final double height;

  static String _keyFor(TradeKind kind) => switch (kind) {
    TradeKind.painting => 'painting',
    TradeKind.carpentry => 'carpentry',
    TradeKind.ironwork => 'ironwork',
    TradeKind.aluminium => 'aluminium',
    TradeKind.plumbing => 'plumbing',
    TradeKind.electricity => 'electricity',
    TradeKind.cleaning => 'cleaning',
    TradeKind.plastering => 'plastering',
    TradeKind.construction => 'construction',
    TradeKind.realEstate => 'realEstate',
    TradeKind.generic => 'generic',
  };

  @override
  State<TradeBanner> createState() => _TradeBannerState();
}

class _TradeBannerState extends State<TradeBanner>
    with SingleTickerProviderStateMixin {
  late final AnimationController _float = AnimationController(
    vsync: this,
    duration: const Duration(seconds: 6),
  );
  bool _reduceMotion = false;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    _reduceMotion = MediaQuery.disableAnimationsOf(context);
    if (_reduceMotion) {
      _float.stop();
    } else if (!_float.isAnimating) {
      _float.repeat(reverse: true);
    }
  }

  @override
  void dispose() {
    _float.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final palette = TradePalette.of(widget.kind);
    final key = TradeBanner._keyFor(widget.kind);
    final title = context.tr('home.banner.$key.title');
    final text = context.tr('home.banner.$key.text');
    final cta = context.tr(
      widget.kind == TradeKind.realEstate
          ? 'properties.home.cta'
          : 'home.banner.cta',
    );
    final rtl = Directionality.of(context) == TextDirection.rtl;
    final dark = palette.ink.computeLuminance() > 0.5;

    return Semantics(
      button: widget.onTap != null,
      label: '${widget.label}. $title',
      excludeSemantics: true,
      child: Material(
        color: Colors.transparent,
        child: Ink(
          height: widget.height,
          decoration: BoxDecoration(
            gradient: LinearGradient(
              begin: AlignmentDirectional.topStart,
              end: AlignmentDirectional.bottomEnd,
              colors: [palette.top, palette.bottom],
            ),
            borderRadius: BorderRadius.circular(AppRadius.card + 4),
            boxShadow: AppShadows.card,
          ),
          child: InkWell(
            onTap: widget.onTap,
            borderRadius: BorderRadius.circular(AppRadius.card + 4),
            child: ClipRRect(
              borderRadius: BorderRadius.circular(AppRadius.card + 4),
              child: Stack(
                children: [
                  // Floating soft shapes behind the content.
                  AnimatedBuilder(
                    animation: _float,
                    builder: (context, _) {
                      final v = Curves.easeInOut.transform(_float.value);
                      return Stack(
                        children: [
                          PositionedDirectional(
                            top: -30 + 12 * v,
                            end: -24,
                            child: _Blob(
                              size: 130,
                              color: palette.ink.withValues(alpha: 0.07),
                            ),
                          ),
                          PositionedDirectional(
                            bottom: -40 - 10 * v,
                            start: -30,
                            child: _Blob(
                              size: 120,
                              color: Colors.white.withValues(
                                alpha: dark ? 0.08 : 0.35,
                              ),
                            ),
                          ),
                          PositionedDirectional(
                            top: 70 - 8 * v,
                            end: 130,
                            child: _Blob(
                              size: 14,
                              color: AppColors.gold.withValues(alpha: 0.7),
                            ),
                          ),
                        ],
                      );
                    },
                  ),
                  Padding(
                    padding: const EdgeInsets.all(AppSpacing.lg),
                    child: Row(
                      children: [
                        Expanded(
                          child: Column(
                            mainAxisAlignment: MainAxisAlignment.center,
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Container(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: AppSpacing.md,
                                  vertical: 4,
                                ),
                                decoration: BoxDecoration(
                                  color: palette.ink.withValues(alpha: 0.12),
                                  borderRadius: BorderRadius.circular(
                                    AppRadius.pill,
                                  ),
                                ),
                                child: Text(
                                  widget.label,
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: AppTheme.textStyle(
                                    context,
                                    fontSize: 11,
                                    fontWeight: FontWeight.w700,
                                    color: palette.ink,
                                  ),
                                ),
                              ),
                              const SizedBox(height: AppSpacing.sm),
                              Text(
                                title,
                                maxLines: 3,
                                overflow: TextOverflow.ellipsis,
                                style: AppTheme.textStyle(
                                  context,
                                  fontSize: 19,
                                  fontWeight: FontWeight.w800,
                                  color: palette.ink,
                                  height: 1.2,
                                ),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                text,
                                maxLines: 3,
                                overflow: TextOverflow.ellipsis,
                                style: AppTheme.textStyle(
                                  context,
                                  fontSize: 12,
                                  color: palette.ink.withValues(alpha: 0.8),
                                  height: 1.35,
                                ),
                              ),
                              if (widget.onTap != null) ...[
                              const SizedBox(height: AppSpacing.md),
                              Container(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: AppSpacing.md,
                                  vertical: 8,
                                ),
                                decoration: BoxDecoration(
                                  color: AppColors.gold,
                                  borderRadius: BorderRadius.circular(
                                    AppRadius.pill,
                                  ),
                                ),
                                child: Row(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    Flexible(
                                      child: Text(
                                        cta,
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                        style: AppTheme.textStyle(
                                          context,
                                          fontSize: 12,
                                          fontWeight: FontWeight.w700,
                                          color: AppColors.navy,
                                        ),
                                      ),
                                    ),
                                    const SizedBox(width: 6),
                                    Icon(
                                      rtl
                                          ? Icons.arrow_back
                                          : Icons.arrow_forward,
                                      size: 15,
                                      color: AppColors.navy,
                                    ),
                                  ],
                                ),
                              ),
                              ],
                            ],
                          ),
                        ),
                        const SizedBox(width: AppSpacing.sm),
                        AnimatedBuilder(
                          animation: _float,
                          builder: (context, child) => Transform.translate(
                            offset: Offset(
                              0,
                              -5 + 10 * Curves.easeInOut.transform(_float.value),
                            ),
                            child: child,
                          ),
                          child: DecoratedBox(
                            decoration: BoxDecoration(
                              borderRadius: BorderRadius.circular(32),
                              boxShadow: [
                                BoxShadow(
                                  color: Colors.black.withValues(alpha: 0.18),
                                  blurRadius: 18,
                                  offset: const Offset(0, 10),
                                ),
                              ],
                            ),
                            child: TradeArt(
                              kind: widget.kind,
                              size: 108,
                              radius: 32,
                            ),
                          ),
                        ),
                      ],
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

class _Blob extends StatelessWidget {
  const _Blob({required this.size, required this.color});

  final double size;
  final Color color;

  @override
  Widget build(BuildContext context) => Container(
    width: size,
    height: size,
    decoration: BoxDecoration(shape: BoxShape.circle, color: color),
  );
}

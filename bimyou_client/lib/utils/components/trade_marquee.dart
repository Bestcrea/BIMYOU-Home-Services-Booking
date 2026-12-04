import 'package:flutter/material.dart';

import 'trade_art.dart';

/// Endless, slow horizontal strip of the trade illustrations (painting,
/// carpentry, ironwork, aluminium, plumbing, electricity, cleaning, plastering,
/// construction, real estate). It always scrolls left-to-right whatever the
/// text direction and stands still when the device asks for reduced motion.
class TradeMarquee extends StatefulWidget {
  const TradeMarquee({
    super.key,
    this.tileSize = 46,
    this.gap = 12,
    this.period = const Duration(seconds: 40),
  });

  final double tileSize;
  final double gap;
  final Duration period;

  static const List<TradeKind> kinds = [
    TradeKind.painting,
    TradeKind.carpentry,
    TradeKind.ironwork,
    TradeKind.aluminium,
    TradeKind.plumbing,
    TradeKind.electricity,
    TradeKind.cleaning,
    TradeKind.plastering,
    TradeKind.construction,
    TradeKind.realEstate,
  ];

  @override
  State<TradeMarquee> createState() => _TradeMarqueeState();
}

class _TradeMarqueeState extends State<TradeMarquee>
    with SingleTickerProviderStateMixin {
  late final AnimationController _controller = AnimationController(
    vsync: this,
    duration: widget.period,
  );
  bool _reduceMotion = false;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    _reduceMotion = MediaQuery.disableAnimationsOf(context);
    if (_reduceMotion) {
      _controller.stop();
    } else if (!_controller.isAnimating) {
      _controller.repeat();
    }
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final step = widget.tileSize + widget.gap;
    final cycle = step * TradeMarquee.kinds.length;

    Widget strip() => Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        for (final k in TradeMarquee.kinds)
          Padding(
            padding: EdgeInsets.only(right: widget.gap),
            child: TradeArt(
              kind: k,
              size: widget.tileSize,
              radius: widget.tileSize * 0.3,
              animate: false,
            ),
          ),
      ],
    );

    return ExcludeSemantics(
      child: Directionality(
        textDirection: TextDirection.ltr,
        child: SizedBox(
          height: widget.tileSize,
          child: ClipRect(
            child: AnimatedBuilder(
              animation: _controller,
              builder: (context, child) {
                final dx = -cycle + cycle * _controller.value;
                return OverflowBox(
                  alignment: Alignment.centerLeft,
                  minWidth: 0,
                  maxWidth: double.infinity,
                  child: Transform.translate(offset: Offset(dx, 0), child: child),
                );
              },
              child: Row(
                mainAxisSize: MainAxisSize.min,
                children: [strip(), strip(), strip()],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

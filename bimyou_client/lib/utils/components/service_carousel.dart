import 'dart:async';
import 'dart:math' as math;

import 'package:flutter/material.dart';

import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import 'trade_art.dart';
import 'trade_banner.dart';

/// One card of a [ServiceCarousel].
class ServiceCarouselItem {
  const ServiceCarouselItem({
    required this.label,
    required this.kind,
    this.onTap,
  });

  /// Already translated / server-supplied label.
  final String label;
  final TradeKind kind;
  final VoidCallback? onTap;
}

/// Auto-playing slider of the trades: one banner ([TradeBanner]) per trade with
/// its own headline and animated illustration, the next card peeking in, the current one slightly
/// larger, and page dots. Autoplay pauses while the user drags and is off when
/// the device asks for reduced motion.
class ServiceCarousel extends StatefulWidget {
  const ServiceCarousel({
    super.key,
    required this.items,
    this.height = 232,
    this.interval = const Duration(seconds: 4),
  });

  final List<ServiceCarouselItem> items;
  final double height;
  final Duration interval;

  @override
  State<ServiceCarousel> createState() => _ServiceCarouselState();
}

class _ServiceCarouselState extends State<ServiceCarousel> {
  final PageController _controller = PageController(viewportFraction: 0.92);
  Timer? _timer;
  int _page = 0;
  bool _dragging = false;
  bool _reduceMotion = false;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    _reduceMotion = MediaQuery.disableAnimationsOf(context);
    _restart();
  }

  @override
  void didUpdateWidget(covariant ServiceCarousel oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (_page >= widget.items.length) _page = 0;
    _restart();
  }

  void _restart() {
    _timer?.cancel();
    _timer = null;
    if (_reduceMotion || widget.items.length < 2) return;
    _timer = Timer.periodic(widget.interval, (_) {
      if (!mounted || _dragging || !_controller.hasClients) return;
      final next = (_page + 1) % widget.items.length;
      _controller.animateToPage(
        next,
        duration: const Duration(milliseconds: 600),
        curve: Curves.easeInOutCubic,
      );
    });
  }

  @override
  void dispose() {
    _timer?.cancel();
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final items = widget.items;
    if (items.isEmpty) return const SizedBox.shrink();
    final active = _page < items.length ? _page : 0;

    return Column(
      children: [
        SizedBox(
          height: widget.height,
          child: NotificationListener<ScrollNotification>(
            onNotification: (n) {
              if (n is ScrollStartNotification && n.dragDetails != null) {
                _dragging = true;
              } else if (n is ScrollEndNotification) {
                _dragging = false;
              }
              return false;
            },
            child: PageView.builder(
              controller: _controller,
              itemCount: items.length,
              onPageChanged: (i) => setState(() => _page = i),
              itemBuilder: (context, i) {
                return AnimatedBuilder(
                  animation: _controller,
                  builder: (context, child) {
                    double distance = i == _page ? 0 : 1;
                    if (_controller.hasClients &&
                        _controller.position.haveDimensions) {
                      distance = math.min(
                        1.0,
                        ((_controller.page ?? _page.toDouble()) - i).abs(),
                      );
                    }
                    final scale = 1 - 0.07 * distance;
                    return Transform.scale(scale: scale, child: child);
                  },
                  child: Padding(
                    padding: const EdgeInsets.symmetric(
                      horizontal: AppSpacing.xs,
                    ),
                    child: TradeBanner(
                      kind: items[i].kind,
                      label: items[i].label,
                      onTap: items[i].onTap,
                      height: widget.height,
                    ),
                  ),
                );
              },
            ),
          ),
        ),
        if (items.length > 1) ...[
          const SizedBox(height: AppSpacing.sm),
          ExcludeSemantics(
            child: Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                for (var i = 0; i < items.length; i++)
                  AnimatedContainer(
                    duration: const Duration(milliseconds: 250),
                    margin: const EdgeInsets.symmetric(horizontal: 3),
                    height: 6,
                    width: i == active ? 18 : 6,
                    decoration: BoxDecoration(
                      color: i == active ? AppColors.gold : AppColors.border,
                      borderRadius: BorderRadius.circular(AppRadius.pill),
                    ),
                  ),
              ],
            ),
          ),
        ],
      ],
    );
  }
}

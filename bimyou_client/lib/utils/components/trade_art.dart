import 'dart:math' as math;

import 'package:flutter/material.dart';

/// The trades that have their own animated illustration.
enum TradeKind {
  painting,
  carpentry,
  ironwork,
  aluminium,
  plumbing,
  electricity,
  cleaning,
  plastering,
  construction,
  realEstate,
  generic,
}

/// Picks the illustration of a service category from its slug (free-form,
/// seeded on the backend), by keyword like [categoryIconFor] does.
TradeKind tradeKindFor(String slug) {
  final s = slug.toLowerCase();
  bool has(List<String> keywords) => keywords.any(s.contains);

  if (has(['land-houses', 'real-estate', 'immobilier', 'property'])) {
    return TradeKind.realEstate;
  }
  if (has(['paint', 'peintur', 'decorat'])) return TradeKind.painting;
  if (has(['carpen', 'joiner', 'wood', 'menuis'])) return TradeKind.carpentry;
  if (has(['weld', 'metalwork', 'soud', 'ferron', 'lock', 'serrur'])) {
    return TradeKind.ironwork;
  }
  if (has(['alumin', 'glass', 'vitr'])) return TradeKind.aluminium;
  if (has(['plumb', 'plomb', 'waterproof', 'pool', 'piscine'])) {
    return TradeKind.plumbing;
  }
  if (has(['electric', 'solar', 'solaire', 'surveill', 'secur'])) {
    return TradeKind.electricity;
  }
  if (has(['clean', 'nettoy', 'menage', 'pest'])) {
    return TradeKind.cleaning;
  }
  if (has(['plaster', 'platr', 'ceiling', 'tile', 'carrel', 'floor'])) {
    return TradeKind.plastering;
  }
  if (has([
    'construct',
    'mason',
    'macon',
    'build',
    'structural',
    'engineer',
    'ingenieur',
    'architect',
    'survey',
    'roof',
    'toit',
  ])) {
    return TradeKind.construction;
  }
  return TradeKind.generic;
}

/// Two-colour background of each illustration (also reused by the cards that
/// show it, so a trade keeps one identity everywhere).
class TradePalette {
  const TradePalette(this.top, this.bottom, this.ink);

  final Color top;
  final Color bottom;

  /// Text colour that reads well on [top] / [bottom].
  final Color ink;

  static TradePalette of(TradeKind kind) {
    switch (kind) {
      case TradeKind.painting:
        return const TradePalette(
          Color(0xFFFFE6D5),
          Color(0xFFFFC9A3),
          Color(0xFF5A2A12),
        );
      case TradeKind.carpentry:
        return const TradePalette(
          Color(0xFFF6E7CF),
          Color(0xFFE4C092),
          Color(0xFF4A2F14),
        );
      case TradeKind.ironwork:
        return const TradePalette(
          Color(0xFF2B3445),
          Color(0xFF475066),
          Color(0xFFFFFFFF),
        );
      case TradeKind.aluminium:
        return const TradePalette(
          Color(0xFFDCEBFA),
          Color(0xFFB4D2F0),
          Color(0xFF0E2A4A),
        );
      case TradeKind.plumbing:
        return const TradePalette(
          Color(0xFFD9F0FF),
          Color(0xFF9FD3F5),
          Color(0xFF0B3556),
        );
      case TradeKind.electricity:
        return const TradePalette(
          Color(0xFF1B2B6B),
          Color(0xFF2B44A8),
          Color(0xFFFFFFFF),
        );
      case TradeKind.cleaning:
        return const TradePalette(
          Color(0xFFD7F7EE),
          Color(0xFFA6E8D5),
          Color(0xFF0C4A3B),
        );
      case TradeKind.plastering:
        return const TradePalette(
          Color(0xFFEDEAF5),
          Color(0xFFD2CBE8),
          Color(0xFF2E2552),
        );
      case TradeKind.construction:
        return const TradePalette(
          Color(0xFFFFF0D2),
          Color(0xFFFFD58A),
          Color(0xFF4F3300),
        );
      case TradeKind.realEstate:
        return const TradePalette(
          Color(0xFFE9EEFF),
          Color(0xFFC3D2FF),
          Color(0xFF021F94),
        );
      case TradeKind.generic:
        return const TradePalette(
          Color(0xFFEAF0FF),
          Color(0xFFD3DEF7),
          Color(0xFF0B1F3A),
        );
    }
  }
}

/// A small looping animation that tells one trade apart from the others: a
/// roller painting a wall, a saw cutting a plank, welding sparks, a sliding
/// window, running water, a glowing bulb, a squeegee, a trowel, a crane
/// stacking bricks, a house with a "for sale" sign...
///
/// Everything is drawn with a [CustomPainter] (no image files), so it is crisp
/// at any [size]. The loop stops when the device asks for reduced motion or
/// when [animate] is false.
class TradeArt extends StatefulWidget {
  const TradeArt({
    super.key,
    required this.kind,
    this.size = 64,
    this.radius,
    this.animate = true,
  });

  final TradeKind kind;
  final double size;

  /// Corner radius; defaults to about a quarter of [size].
  final double? radius;
  final bool animate;

  @override
  State<TradeArt> createState() => _TradeArtState();
}

class _TradeArtState extends State<TradeArt>
    with SingleTickerProviderStateMixin {
  late final AnimationController _controller = AnimationController(
    vsync: this,
    duration: const Duration(milliseconds: 3600),
  );

  bool _reduceMotion = false;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    _reduceMotion = MediaQuery.disableAnimationsOf(context);
    _sync();
  }

  @override
  void didUpdateWidget(covariant TradeArt oldWidget) {
    super.didUpdateWidget(oldWidget);
    _sync();
  }

  void _sync() {
    if (widget.animate && !_reduceMotion) {
      if (!_controller.isAnimating) _controller.repeat();
    } else {
      _controller
        ..stop()
        ..value = 0.45;
    }
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final radius = widget.radius ?? widget.size * 0.26;
    return RepaintBoundary(
      child: ClipRRect(
        borderRadius: BorderRadius.circular(radius),
        child: SizedBox(
          width: widget.size,
          height: widget.size,
          child: CustomPaint(painter: _TradePainter(widget.kind, _controller)),
        ),
      ),
    );
  }
}

class _TradePainter extends CustomPainter {
  _TradePainter(this.kind, this.animation) : super(repaint: animation);

  final TradeKind kind;
  final Animation<double> animation;

  @override
  void paint(Canvas canvas, Size size) {
    canvas.save();
    canvas.scale(size.width / 100, size.height / 100);

    final palette = TradePalette.of(kind);
    canvas.drawRect(
      const Rect.fromLTWH(0, 0, 100, 100),
      Paint()
        ..shader = LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [palette.top, palette.bottom],
        ).createShader(const Rect.fromLTWH(0, 0, 100, 100)),
    );

    final t = animation.value;
    switch (kind) {
      case TradeKind.painting:
        _painting(canvas, t);
      case TradeKind.carpentry:
        _carpentry(canvas, t);
      case TradeKind.ironwork:
        _ironwork(canvas, t);
      case TradeKind.aluminium:
        _aluminium(canvas, t);
      case TradeKind.plumbing:
        _plumbing(canvas, t);
      case TradeKind.electricity:
        _electricity(canvas, t);
      case TradeKind.cleaning:
        _cleaning(canvas, t);
      case TradeKind.plastering:
        _plastering(canvas, t);
      case TradeKind.construction:
        _construction(canvas, t);
      case TradeKind.realEstate:
        _realEstate(canvas, t);
      case TradeKind.generic:
        _generic(canvas, t);
    }

    canvas.restore();
  }

  @override
  bool shouldRepaint(covariant _TradePainter oldDelegate) =>
      oldDelegate.kind != kind;

  // ------------------------------------------------------------- helpers

  static double _ease(double x) {
    final double v = math.max(0.0, math.min(1.0, x));
    return v * v * (3 - 2 * v);
  }

  static double _wave(double t, [double phase = 0]) =>
      math.sin((t + phase) * 2 * math.pi);

  static Paint _fill(Color color) => Paint()..color = color;

  static Paint _stroke(Color color, double width) => Paint()
    ..color = color
    ..style = PaintingStyle.stroke
    ..strokeWidth = width
    ..strokeCap = StrokeCap.round
    ..strokeJoin = StrokeJoin.round;

  static RRect _rr(double x, double y, double w, double h, double r) =>
      RRect.fromRectAndRadius(Rect.fromLTWH(x, y, w, h), Radius.circular(r));

  static Path _star(double cx, double cy, double r) {
    final inner = r * 0.28;
    return Path()
      ..moveTo(cx, cy - r)
      ..lineTo(cx + inner, cy - inner)
      ..lineTo(cx + r, cy)
      ..lineTo(cx + inner, cy + inner)
      ..lineTo(cx, cy + r)
      ..lineTo(cx - inner, cy + inner)
      ..lineTo(cx - r, cy)
      ..lineTo(cx - inner, cy - inner)
      ..close();
  }

  // ------------------------------------------------------------ painting

  void _painting(Canvas c, double t) {
    c.drawRRect(_rr(12, 20, 76, 62, 6), _fill(Colors.white.withValues(alpha: 0.9)));
    final p = t < 0.75 ? _ease(t / 0.75) : 1.0;
    final fade = t > 0.9 ? 1 - (t - 0.9) / 0.1 : 1.0;
    final w = 76 * p;

    if (w > 1) {
      c.save();
      c.clipRRect(_rr(12, 20, 76, 62, 6));
      c.drawRect(
        Rect.fromLTWH(12, 20, w, 62),
        _fill(const Color(0xFFE4572E).withValues(alpha: fade)),
      );
      // A lighter band where the roller just passed.
      c.drawRect(
        Rect.fromLTWH(12 + w - 6, 20, 6, 62),
        _fill(Colors.white.withValues(alpha: 0.22 * fade)),
      );
      c.restore();
    }

    if (t < 0.92) {
      final x = 12 + w;
      c.drawRRect(_rr(x - 11, 24, 22, 13, 4), _fill(const Color(0xFF8A2D14)));
      c.drawRRect(_rr(x - 11, 24, 22, 4, 2), _fill(Colors.white.withValues(alpha: 0.3)));
      final handle = Path()
        ..moveTo(x, 37)
        ..lineTo(x + 5, 45)
        ..lineTo(x + 5, 64);
      c.drawPath(handle, _stroke(const Color(0xFF3A3A3A), 2.4));
      c.drawRRect(_rr(x + 2.5, 62, 5, 14, 2.5), _fill(const Color(0xFF3A3A3A)));
    }
  }

  // ----------------------------------------------------------- carpentry

  void _carpentry(Canvas c, double t) {
    c.drawRRect(_rr(12, 54, 76, 20, 4), _fill(const Color(0xFFB07A3F)));
    for (final y in [59.0, 64.0, 69.0]) {
      c.drawLine(Offset(16, y), Offset(84, y), _stroke(const Color(0xFF8C5A26), 1.1));
    }
    c.drawCircle(const Offset(66, 64), 3, _stroke(const Color(0xFF8C5A26), 1));

    final off = 9 * _wave(t * 2);
    c.save();
    c.translate(off, 0);
    // Blade with teeth.
    final blade = Path()..moveTo(34, 32);
    blade.lineTo(68, 32);
    blade.lineTo(68, 46);
    for (var i = 0; i < 9; i++) {
      final x = 68 - i * 4.0;
      blade.lineTo(x - 2, 50);
      blade.lineTo(x - 4, 46);
    }
    blade.lineTo(34, 46);
    blade.close();
    c.drawPath(blade, _fill(const Color(0xFFD7DCE4)));
    c.drawPath(blade, _stroke(const Color(0xFF8A93A3), 1));
    // Handle.
    c.drawRRect(_rr(22, 28, 16, 22, 6), _fill(const Color(0xFF7A4A1E)));
    c.drawRRect(_rr(26, 33, 8, 12, 4), _fill(const Color(0xFFE8D2B0)));
    c.restore();

    for (var i = 0; i < 7; i++) {
      final ph = (t * 2 + i / 7) % 1;
      final x = 34 + i * 6.5 + 3 * math.sin(ph * 6 + i);
      final y = 52 + ph * 30;
      c.drawCircle(
        Offset(x, y),
        1.5,
        _fill(const Color(0xFFF3D9A4).withValues(alpha: 1 - ph)),
      );
    }
  }

  // ------------------------------------------------------------ ironwork

  void _ironwork(Canvas c, double t) {
    c.drawRRect(_rr(8, 58, 84, 14, 3), _fill(const Color(0xFF8B94A5)));
    c.drawRRect(_rr(8, 58, 84, 4, 2), _fill(Colors.white.withValues(alpha: 0.35)));
    c.drawRRect(_rr(30, 72, 40, 10, 2), _fill(const Color(0xFF1E2430)));

    final pulse = 0.5 + 0.5 * _wave(t * 3);
    for (var i = 0; i < 3; i++) {
      c.drawCircle(
        const Offset(50, 58),
        7 + i * 5 + 2 * pulse,
        _fill(const Color(0xFFFFA630).withValues(alpha: 0.28 - i * 0.08)),
      );
    }
    c.drawCircle(const Offset(50, 58), 4 + pulse, _fill(const Color(0xFFFFE08A)));

    // Torch.
    c.drawLine(const Offset(78, 14), const Offset(55, 49), _stroke(const Color(0xFF11151D), 6));
    c.drawLine(const Offset(55, 49), const Offset(51, 55), _stroke(const Color(0xFFFF8A1F), 3));

    for (var i = 0; i < 12; i++) {
      final angle = -math.pi / 2 + (i - 5.5) * 0.3;
      final ph = (t * 1.7 + i * 0.37) % 1;
      final dist = 5 + ph * 28;
      final dx = math.cos(angle);
      final dy = math.sin(angle);
      final p0 = Offset(50 + dx * dist, 56 + dy * dist + ph * ph * 10);
      final p1 = Offset(p0.dx - dx * 3.5, p0.dy - dy * 3.5);
      c.drawLine(
        p0,
        p1,
        _stroke(const Color(0xFFFFC857).withValues(alpha: 1 - ph), 1.7),
      );
    }
  }

  // ----------------------------------------------------------- aluminium

  void _aluminium(Canvas c, double t) {
    final frame = _rr(18, 14, 64, 72, 5);
    c.drawRRect(frame, _fill(const Color(0xFFF3F8FF)));

    final e = 0.5 - 0.5 * math.cos(t * 2 * math.pi);
    final glass = _fill(const Color(0xFF7FB5EA).withValues(alpha: 0.55));
    final edge = _stroke(const Color(0xFFB7C2D0), 2.2);

    // Fixed pane (left) and sliding pane (right).
    c.drawRRect(_rr(22, 18, 27, 64, 2), glass);
    c.drawRRect(_rr(22, 18, 27, 64, 2), edge);
    final x = 51 - 22 * e;
    c.drawRRect(_rr(x, 18, 27, 64, 2), glass);
    c.drawRRect(_rr(x, 18, 27, 64, 2), edge);
    c.drawRRect(_rr(x + 2, 46, 3, 12, 1.5), _fill(const Color(0xFF5C6B7F)));

    // Glint sweeping over the glass.
    c.save();
    c.clipRRect(_rr(22, 18, 56, 64, 3));
    final gx = -20 + 120 * t;
    final glint = Path()
      ..moveTo(gx, 18)
      ..lineTo(gx + 10, 18)
      ..lineTo(gx - 14, 82)
      ..lineTo(gx - 24, 82)
      ..close();
    c.drawPath(glint, _fill(Colors.white.withValues(alpha: 0.5)));
    c.restore();

    c.drawRRect(frame, _stroke(const Color(0xFF9AA8BA), 4));
  }

  // ------------------------------------------------------------ plumbing

  void _plumbing(Canvas c, double t) {
    final pipe = Path()
      ..moveTo(8, 28)
      ..lineTo(62, 28)
      ..lineTo(62, 58);
    c.drawPath(pipe, _stroke(const Color(0xFF5E7A94), 11));
    c.drawPath(pipe, _stroke(const Color(0xFF9DB6CC), 7));
    c.drawRRect(_rr(54, 56, 16, 7, 2), _fill(const Color(0xFF3F566B)));

    // Water running along the pipe.
    for (var i = 0; i < 5; i++) {
      final x = 8 + ((t * 54 + i * 11) % 54);
      c.drawCircle(Offset(x, 28), 2.2, _fill(const Color(0xFF3FA7F0)));
    }

    for (var i = 0; i < 3; i++) {
      final ph = (t * 1.4 + i / 3) % 1;
      final y = 66 + ph * 18;
      final alpha = 1 - ph * 0.6;
      final drop = Path()
        ..moveTo(62, y - 5)
        ..quadraticBezierTo(66, y + 1, 62, y + 3)
        ..quadraticBezierTo(58, y + 1, 62, y - 5)
        ..close();
      c.drawPath(drop, _fill(const Color(0xFF2E93E6).withValues(alpha: alpha)));
    }

    final ph = (t * 1.4) % 1;
    c.drawOval(
      Rect.fromCenter(
        center: const Offset(62, 88),
        width: 8 + ph * 26,
        height: 3 + ph * 7,
      ),
      _stroke(const Color(0xFF2E93E6).withValues(alpha: 1 - ph), 1.6),
    );
  }

  // --------------------------------------------------------- electricity

  void _electricity(Canvas c, double t) {
    final glow = 0.5 + 0.5 * _wave(t * 2);
    for (var i = 0; i < 4; i++) {
      c.drawCircle(
        const Offset(52, 44),
        20 + i * 6 + 4 * glow,
        _fill(const Color(0xFFFFE066).withValues(alpha: 0.2 - i * 0.04)),
      );
    }
    c.drawCircle(const Offset(52, 44), 18, _fill(const Color(0xFFFFE680)));
    c.drawCircle(const Offset(46, 38), 5, _fill(Colors.white.withValues(alpha: 0.6)));
    final filament = Path()
      ..moveTo(46, 58)
      ..lineTo(46, 50)
      ..lineTo(49, 46)
      ..lineTo(52, 50)
      ..lineTo(55, 46)
      ..lineTo(58, 50)
      ..lineTo(58, 58);
    c.drawPath(filament, _stroke(const Color(0xFFE07B00), 1.8));
    c.drawRRect(_rr(44, 62, 16, 11, 3), _fill(const Color(0xFF9AA3B5)));
    for (final y in [65.0, 68.5]) {
      c.drawLine(Offset(44, y), Offset(60, y), _stroke(const Color(0xFF6C7587), 1));
    }
    c.drawRRect(_rr(47, 73, 10, 4, 2), _fill(const Color(0xFF6C7587)));

    // Bolt flashing on the left.
    if (_wave(t * 2, 0.15) > 0.35) {
      final bolt = Path()
        ..moveTo(24, 14)
        ..lineTo(14, 36)
        ..lineTo(22, 36)
        ..lineTo(16, 58)
        ..lineTo(32, 30)
        ..lineTo(24, 30)
        ..lineTo(30, 14)
        ..close();
      c.drawPath(bolt, _fill(const Color(0xFFFFD84A)));
    }

    // Charges orbiting the bulb.
    for (var i = 0; i < 4; i++) {
      final a = t * 2 * math.pi + i * math.pi / 2;
      c.drawCircle(
        Offset(52 + 31 * math.cos(a), 44 + 31 * math.sin(a)),
        1.8,
        _fill(const Color(0xFF8FD3FF)),
      );
    }
  }

  // ------------------------------------------------------------ cleaning

  void _cleaning(Canvas c, double t) {
    final surface = _rr(12, 16, 76, 66, 6);
    c.drawRRect(surface, _fill(Colors.white.withValues(alpha: 0.9)));

    final p = t < 0.6 ? _ease(t / 0.6) : 1.0;
    final dirtAlpha = t > 0.88 ? (t - 0.88) / 0.12 : (t < 0.6 ? 1.0 : 0.0);
    final x = 12 + 76 * p;

    c.save();
    c.clipRRect(surface);
    if (x < 88) {
      c.drawRect(
        Rect.fromLTRB(x, 16, 88, 82),
        _fill(const Color(0xFF9C8A6A).withValues(alpha: 0.4)),
      );
    }
    if (t > 0.88) {
      c.drawRect(
        Rect.fromLTWH(12, 16, 76, 66),
        _fill(const Color(0xFF9C8A6A).withValues(alpha: 0.4 * dirtAlpha)),
      );
    }
    c.restore();

    if (t < 0.7) {
      c.drawRRect(_rr(x - 3, 12, 6, 74, 3), _fill(const Color(0xFF16A085)));
      c.drawRRect(_rr(x - 5, 8, 10, 8, 3), _fill(const Color(0xFF0B6E5C)));
    }

    final sparkles = <List<double>>[
      [26, 32, 0.0],
      [48, 58, 0.33],
      [70, 30, 0.66],
    ];
    for (final s in sparkles) {
      final k = 0.5 + 0.5 * _wave(t * 2, s[2]);
      c.drawPath(
        _star(s[0], s[1], 4 + 5 * k),
        _fill(const Color(0xFF29C7A5).withValues(alpha: 0.4 + 0.5 * k)),
      );
    }

    for (var i = 0; i < 3; i++) {
      final ph = (t * 1.2 + i / 3) % 1;
      c.drawCircle(
        Offset(74 - i * 6.0 + 2 * math.sin(ph * 8), 80 - ph * 50),
        3.0 + i,
        _stroke(const Color(0xFF29C7A5).withValues(alpha: 1 - ph), 1.3),
      );
    }
  }

  // ---------------------------------------------------------- plastering

  void _plastering(Canvas c, double t) {
    final wall = _rr(10, 20, 80, 62, 5);
    c.drawRRect(wall, _fill(const Color(0xFFB9AFA0)));
    for (var i = 0; i < 6; i++) {
      for (var j = 0; j < 4; j++) {
        c.drawCircle(
          Offset(18 + i * 13.0 + (j.isOdd ? 5 : 0), 28 + j * 14.0),
          1.3,
          _fill(const Color(0xFF8E8374).withValues(alpha: 0.7)),
        );
      }
    }

    final p = t < 0.8 ? _ease(t / 0.8) : 1.0;
    final fade = t > 0.92 ? 1 - (t - 0.92) / 0.08 : 1.0;
    final w = 80 * p;
    c.save();
    c.clipRRect(wall);
    c.drawRect(
      Rect.fromLTWH(10, 20, w, 62),
      _fill(const Color(0xFFF6F3EE).withValues(alpha: fade)),
    );
    // Smoothing strokes on the fresh plaster.
    for (var i = 0; i < 4; i++) {
      final y = 30 + i * 14.0;
      c.drawLine(
        Offset(14, y),
        Offset(math.max(14, 10 + w - 4), y),
        _stroke(const Color(0xFFD9D3CA).withValues(alpha: fade), 1.4),
      );
    }
    c.restore();

    if (t < 0.94) {
      final x = 10 + w;
      final y = 46 + 12 * _wave(t * 4);
      c.save();
      c.translate(x, y);
      c.rotate(-0.25);
      c.drawRRect(_rr(-4, -12, 8, 24, 2), _fill(const Color(0xFFC9CED8)));
      c.drawRRect(_rr(-4, -12, 8, 24, 2), _stroke(const Color(0xFF8C93A3), 1));
      c.drawRRect(_rr(2, -4, 14, 6, 3), _fill(const Color(0xFF5B3A1E)));
      c.restore();
    }
  }

  // -------------------------------------------------------- construction

  void _construction(Canvas c, double t) {
    c.drawRect(const Rect.fromLTWH(0, 84, 100, 16), _fill(const Color(0xFFC79A4E)));

    // The wall grows brick by brick, then starts again.
    final int rows = math.min(4, (t * 5.5).floor());
    for (var r = 0; r < rows; r++) {
      for (var i = 0; i < 4; i++) {
        final x = 10 + i * 14.0 + (r.isOdd ? -6 : 0);
        c.drawRRect(
          _rr(x, 76 - r * 9.0, 13, 8, 1.5),
          _fill(const Color(0xFFC4572E)),
        );
      }
    }

    // Crane.
    c.drawLine(const Offset(80, 84), const Offset(80, 12), _stroke(const Color(0xFF3A3F4B), 4));
    c.drawLine(const Offset(36, 14), const Offset(94, 14), _stroke(const Color(0xFF3A3F4B), 4));
    c.drawRRect(_rr(84, 10, 10, 8, 1), _fill(const Color(0xFF6A7283)));
    c.drawPath(
      Path()
        ..moveTo(80, 12)
        ..lineTo(60, 14)
        ..moveTo(80, 12)
        ..lineTo(94, 14),
      _stroke(const Color(0xFF3A3F4B), 1.2),
    );

    final lift = 0.5 + 0.5 * _wave(t * 2.75);
    final hookY = 26 + 26 * lift;
    c.drawLine(const Offset(48, 15), Offset(48, hookY), _stroke(const Color(0xFF3A3F4B), 1.4));
    c.drawRRect(_rr(41, hookY, 14, 8, 1.5), _fill(const Color(0xFFD9663A)));
  }

  // ---------------------------------------------------------- real estate

  void _realEstate(Canvas c, double t) {
    // Sun with rotating rays.
    c.save();
    c.translate(80, 22);
    c.rotate(t * 2 * math.pi);
    for (var i = 0; i < 8; i++) {
      c.drawLine(const Offset(0, -11), const Offset(0, -16), _stroke(const Color(0xFFE6B340), 2));
      c.rotate(math.pi / 4);
    }
    c.restore();
    c.drawCircle(const Offset(80, 22), 7, _fill(const Color(0xFFF2C14E)));

    // House.
    c.drawRect(const Rect.fromLTWH(0, 82, 100, 18), _fill(const Color(0xFFB7E4C7)));
    c.drawRRect(_rr(26, 48, 48, 34, 2), _fill(Colors.white));
    c.drawPath(
      Path()
        ..moveTo(19, 50)
        ..lineTo(50, 24)
        ..lineTo(81, 50)
        ..close(),
      _fill(const Color(0xFF021F94)),
    );
    c.drawRRect(_rr(45, 62, 11, 20, 2), _fill(const Color(0xFFC5A059)));
    c.drawRRect(_rr(31, 55, 9, 9, 1.5), _fill(const Color(0xFF9CC4F2)));
    c.drawRRect(_rr(60, 55, 9, 9, 1.5), _fill(const Color(0xFF9CC4F2)));

    // "For sale" sign swinging on its post.
    c.drawLine(const Offset(12, 58), const Offset(12, 84), _stroke(const Color(0xFF6B4A2B), 2.4));
    c.save();
    c.translate(12, 59);
    c.rotate(0.16 * _wave(t * 2));
    c.drawRRect(_rr(-2, 0, 20, 11, 2), _fill(const Color(0xFFD64545)));
    c.drawLine(const Offset(2, 4), const Offset(14, 4), _stroke(Colors.white, 1.4));
    c.drawLine(const Offset(2, 7.5), const Offset(11, 7.5), _stroke(Colors.white, 1.4));
    c.restore();

    // Key floating beside the house.
    final ky = 60 + 3 * _wave(t * 2, 0.25);
    c.drawCircle(Offset(88, ky), 3.4, _stroke(const Color(0xFFC5A059), 1.8));
    c.drawLine(Offset(88, ky + 3.4), Offset(88, ky + 13), _stroke(const Color(0xFFC5A059), 1.8));
    c.drawLine(Offset(88, ky + 10), Offset(91, ky + 10), _stroke(const Color(0xFFC5A059), 1.6));
  }

  // ------------------------------------------------------------- generic

  void _generic(Canvas c, double t) {
    _gear(c, const Offset(40, 52), 22, 8, t * 2 * math.pi, const Color(0xFF021F94));
    _gear(c, const Offset(70, 36), 14, 6, -t * 2 * math.pi * 1.45 + 0.3, const Color(0xFFC5A059));
  }

  void _gear(
    Canvas c,
    Offset center,
    double radius,
    int teeth,
    double rotation,
    Color color,
  ) {
    final path = Path();
    final steps = teeth * 2;
    for (var i = 0; i < steps; i++) {
      final a = rotation + i * math.pi / teeth;
      final r = i.isEven ? radius : radius * 0.78;
      final a2 = a + math.pi / teeth * 0.5;
      final p1 = Offset(center.dx + r * math.cos(a), center.dy + r * math.sin(a));
      final p2 = Offset(center.dx + r * math.cos(a2), center.dy + r * math.sin(a2));
      if (i == 0) {
        path.moveTo(p1.dx, p1.dy);
      } else {
        path.lineTo(p1.dx, p1.dy);
      }
      path.lineTo(p2.dx, p2.dy);
    }
    path.close();
    c.drawPath(path, _fill(color.withValues(alpha: 0.9)));
    c.drawCircle(center, radius * 0.32, _fill(Colors.white.withValues(alpha: 0.85)));
  }
}

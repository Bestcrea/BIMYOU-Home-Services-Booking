import 'package:flutter/material.dart';

/// One bar of a [MiniBarChart].
class ChartPoint {
  const ChartPoint(this.label, this.value);

  final String label;
  final num value;

  static List<ChartPoint> listFrom(Object? raw) {
    if (raw is! List) return <ChartPoint>[];
    final out = <ChartPoint>[];
    for (final item in raw) {
      if (item is Map) {
        final value = item['value'];
        out.add(ChartPoint(
          '${item['label'] ?? ''}',
          value is num ? value : (num.tryParse('$value') ?? 0),
        ));
      }
    }
    return out;
  }
}

/// Small bar chart drawn with plain widgets: one bar per bucket of the period
/// (hours, days or months), the value above and the label under each bar.
class MiniBarChart extends StatelessWidget {
  const MiniBarChart({
    super.key,
    required this.points,
    this.color,
    this.height = 140,
    this.formatValue,
  });

  final List<ChartPoint> points;
  final Color? color;
  final double height;
  final String Function(num value)? formatValue;

  @override
  Widget build(BuildContext context) {
    final scheme = Theme.of(context).colorScheme;
    final barColor = color ?? scheme.primary;
    num max = 0;
    for (final point in points) {
      if (point.value > max) max = point.value;
    }
    final dense = points.length > 12;
    // Show a label for roughly every 4th bar when there are many, so they never overlap.
    final step = dense ? (points.length / 6).ceil() : 1;

    return SizedBox(
      height: height + 36,
      child: Row(
        // Time runs left to right in a chart, in every language.
        textDirection: TextDirection.ltr,
        crossAxisAlignment: CrossAxisAlignment.end,
        children: [
          for (var i = 0; i < points.length; i++)
            Expanded(
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 1.5),
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.end,
                  children: [
                    if (!dense && points[i].value > 0)
                      Text(
                        formatValue != null
                            ? formatValue!(points[i].value)
                            : '${points[i].value}',
                        textDirection: TextDirection.ltr,
                        maxLines: 1,
                        overflow: TextOverflow.clip,
                        style: TextStyle(
                          fontSize: 10,
                          color: scheme.onSurface.withValues(alpha: 0.7),
                        ),
                      ),
                    const SizedBox(height: 2),
                    Container(
                      height: max <= 0
                          ? 2
                          : (points[i].value / max * height).clamp(2, height).toDouble(),
                      decoration: BoxDecoration(
                        color: points[i].value > 0
                            ? barColor
                            : scheme.outlineVariant,
                        borderRadius: const BorderRadius.vertical(top: Radius.circular(4)),
                      ),
                    ),
                    const SizedBox(height: 4),
                    SizedBox(
                      height: 14,
                      child: (i % step == 0)
                          ? FittedBox(
                              child: Text(
                                points[i].label,
                                textDirection: TextDirection.ltr,
                                style: TextStyle(
                                  fontSize: 10,
                                  color: scheme.onSurface.withValues(alpha: 0.6),
                                ),
                              ),
                            )
                          : null,
                    ),
                  ],
                ),
              ),
            ),
        ],
      ),
    );
  }
}

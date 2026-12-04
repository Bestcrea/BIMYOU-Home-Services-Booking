import 'package:flutter/material.dart';
import 'package:path_drawing/path_drawing.dart';

import '../../themes/colors.dart';
import '../../themes/theme.dart';
import 'category_icon_data.dart';

/// Which icon a service category gets. Same keyword rules, in the same order,
/// as the website (`CategoryIcon::kind`), so a category looks the same on both.
String categoryIconKind(String slug, [String name = '']) {
  final text = '${slug.toLowerCase()} ${name.toLowerCase()}';
  for (final (kind, words) in kCategoryIconRules) {
    for (final word in words) {
      if (text.contains(word)) return kind;
    }
  }
  return 'generic';
}

/// The website's line icon of a category (same SVG drawing, stroke 1.7 on a
/// 24 unit grid, round caps). [kind] comes from [categoryIconKind].
class CategoryGlyph extends StatelessWidget {
  const CategoryGlyph({
    super.key,
    required this.kind,
    this.size = 24,
    this.color,
  });

  final String kind;
  final double size;

  /// Defaults to the surrounding icon colour.
  final Color? color;

  @override
  Widget build(BuildContext context) {
    final tint = color ?? IconTheme.of(context).color ?? AppColors.navy;
    return CustomPaint(
      size: Size.square(size),
      painter: _GlyphPainter(kind, tint),
    );
  }
}

class _GlyphPainter extends CustomPainter {
  _GlyphPainter(this.kind, this.color);

  final String kind;
  final Color color;

  static final Map<String, Path> _paths = <String, Path>{};

  static Path _path(String kind) => _paths.putIfAbsent(
    kind,
    () => parseSvgPathData(
      kCategoryIconPaths[kind] ?? kCategoryIconPaths['generic']!,
    ),
  );

  @override
  void paint(Canvas canvas, Size size) {
    canvas.scale(size.width / 24);
    final paint = Paint()
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.7
      ..strokeCap = StrokeCap.round
      ..strokeJoin = StrokeJoin.round
      ..color = color;
    canvas.drawPath(_path(kind), paint);
  }

  @override
  bool shouldRepaint(_GlyphPainter oldDelegate) =>
      oldDelegate.kind != kind || oldDelegate.color != color;
}

/// Category entry of the home grid and the services list: a soft rounded tile
/// holding the website's icon, with the category name underneath.
class CategoryTile extends StatelessWidget {
  const CategoryTile({
    super.key,
    required this.label,
    required this.kind,
    required this.onTap,
    this.tileSize = 62,
  });

  final String label;
  final String kind;
  final VoidCallback? onTap;
  final double tileSize;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      button: true,
      label: label,
      excludeSemantics: true,
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(20),
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 4),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Container(
                width: tileSize,
                height: tileSize,
                decoration: BoxDecoration(
                  color: AppColors.blueTint,
                  borderRadius: BorderRadius.circular(20),
                ),
                alignment: Alignment.center,
                child: CategoryGlyph(
                  kind: kind,
                  size: tileSize * 0.46,
                  color: AppColors.primary,
                ),
              ),
              const SizedBox(height: 8),
              Text(
                label,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                textAlign: TextAlign.center,
                style: AppTheme.textStyle(
                  context,
                  fontSize: 12.5,
                  fontWeight: FontWeight.w600,
                  color: AppColors.navy,
                  height: 1.2,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

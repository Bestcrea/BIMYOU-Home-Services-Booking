import 'package:flutter/material.dart';

import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import 'section_card.dart';
import 'trade_art.dart';

/// One tile of a [CategoryStrip].
class CategoryStripItem {
  const CategoryStripItem({
    required this.label,
    required this.kind,
    this.onTap,
  });

  /// Already translated / server-supplied label.
  final String label;
  final TradeKind kind;
  final VoidCallback? onTap;
}

/// White rounded container with a horizontally scrolling row of animated trade
/// tiles and labels (service categories). Optional [title] above the tiles.
class CategoryStrip extends StatelessWidget {
  const CategoryStrip({super.key, required this.items, this.title});

  final List<CategoryStripItem> items;
  final String? title;

  static const double _tileWidth = 76;

  @override
  Widget build(BuildContext context) {
    return SectionCard(
      title: title,
      padding: const EdgeInsets.symmetric(
        horizontal: AppSpacing.sm,
        vertical: AppSpacing.md,
      ),
      child: SingleChildScrollView(
        scrollDirection: Axis.horizontal,
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            for (final item in items)
              SizedBox(
                width: _tileWidth,
                child: _Tile(item: item),
              ),
          ],
        ),
      ),
    );
  }
}

class _Tile extends StatelessWidget {
  const _Tile({required this.item});

  final CategoryStripItem item;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: item.onTap,
      borderRadius: BorderRadius.circular(AppRadius.control),
      child: Padding(
        padding: const EdgeInsets.symmetric(
          horizontal: AppSpacing.xs,
          vertical: AppSpacing.xs,
        ),
        child: Column(
          children: [
            TradeArt(kind: item.kind, size: 56, radius: AppRadius.control),
            const SizedBox(height: 6),
            Text(
              item.label,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              textAlign: TextAlign.center,
              style: AppTheme.textStyle(
                context,
                fontSize: 12,
                fontWeight: FontWeight.w500,
                color: AppColors.navy,
                height: 1.2,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

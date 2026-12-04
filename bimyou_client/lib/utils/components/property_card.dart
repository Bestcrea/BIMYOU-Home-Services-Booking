import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';

import '../../helper/property_format.dart';
import '../../l10n/l10n.dart';
import '../../models/property.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import 'section_card.dart';

/// Listing card: cover photo with the sale / rent and "featured" pills, the
/// price, the title, the location and the key figures.
class PropertyCard extends StatelessWidget {
  const PropertyCard({super.key, required this.property, required this.onTap});

  final Property property;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final p = property;
    final image = p.firstImageUrl;
    final bedrooms = p.bedrooms;
    final bathrooms = p.bathrooms;
    final area = p.mainArea;

    final placeholder = Container(
      color: AppColors.surfaceSoft,
      child: const Center(
        child: Icon(
          Icons.home_work_outlined,
          size: 44,
          color: AppColors.textSecondary,
        ),
      ),
    );

    return SectionCard(
        padding: EdgeInsets.zero,
        onTap: onTap,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            AspectRatio(
              aspectRatio: 16 / 10,
              child: Stack(
                fit: StackFit.expand,
                children: [
                  if (image == null)
                    placeholder
                  else
                    CachedNetworkImage(
                      imageUrl: image,
                      fit: BoxFit.cover,
                      placeholder: (_, _) =>
                          Container(color: AppColors.surfaceSoft),
                      errorWidget: (_, _, _) => placeholder,
                    ),
                  PositionedDirectional(
                    top: AppSpacing.md,
                    start: AppSpacing.md,
                    child: Wrap(
                      spacing: AppSpacing.xs,
                      children: [
                        _Pill(
                          label: context.tr(
                            p.isRent
                                ? 'properties.listing.rent'
                                : 'properties.listing.sale',
                          ),
                          background: AppColors.primary,
                          foreground: AppColors.white,
                        ),
                        if (p.isFeatured)
                          _Pill(
                            label: context.tr('properties.card.featured'),
                            background: AppColors.gold,
                            foreground: AppColors.navy,
                          ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            Padding(
              padding: const EdgeInsets.all(AppSpacing.lg),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    PropertyFormat.price(p),
                    style: AppTheme.textStyle(
                      context,
                      fontSize: 20,
                      fontWeight: FontWeight.w700,
                      color: AppColors.primary,
                    ),
                  ),
                  const SizedBox(height: AppSpacing.xs),
                  Text(
                    p.title,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: AppTheme.textStyle(
                      context,
                      fontSize: 15,
                      fontWeight: FontWeight.w700,
                      color: AppColors.navy,
                    ),
                  ),
                  const SizedBox(height: AppSpacing.xs),
                  Row(
                    children: [
                      const Icon(
                        Icons.place_outlined,
                        size: 16,
                        color: AppColors.textSecondary,
                      ),
                      const SizedBox(width: AppSpacing.xs),
                      Expanded(
                        child: Text(
                          p.location,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                            color: AppColors.textSecondary,
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: AppSpacing.md),
                  Wrap(
                    spacing: AppSpacing.lg,
                    runSpacing: AppSpacing.xs,
                    children: [
                      _Fact(
                        icon: Icons.sell_outlined,
                        text: PropertyFormat.typeLabel(p.propertyType),
                      ),
                      if (area != null)
                        _Fact(
                          icon: Icons.square_foot,
                          text: PropertyFormat.area(area),
                        ),
                      if (bedrooms != null && bedrooms > 0)
                        _Fact(
                          icon: Icons.bed_outlined,
                          text: context.tr('properties.card.beds', {
                            'n': bedrooms,
                          }),
                        ),
                      if (bathrooms != null && bathrooms > 0)
                        _Fact(
                          icon: Icons.bathtub_outlined,
                          text: context.tr('properties.card.baths', {
                            'n': bathrooms,
                          }),
                        ),
                    ],
                  ),
                ],
              ),
            ),
          ],
        ),
    );
  }
}

class _Pill extends StatelessWidget {
  const _Pill({
    required this.label,
    required this.background,
    required this.foreground,
  });

  final String label;
  final Color background;
  final Color foreground;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(
        horizontal: AppSpacing.md,
        vertical: 5,
      ),
      decoration: BoxDecoration(
        color: background,
        borderRadius: BorderRadius.circular(AppRadius.pill),
      ),
      child: Text(
        label,
        maxLines: 1,
        softWrap: false,
        style: AppTheme.textStyle(
          context,
          fontSize: 12,
          fontWeight: FontWeight.w700,
          color: foreground,
        ),
      ),
    );
  }
}

class _Fact extends StatelessWidget {
  const _Fact({required this.icon, required this.text});

  final IconData icon;
  final String text;

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, size: 16, color: AppColors.primary),
        const SizedBox(width: AppSpacing.xs),
        Text(text, style: const TextStyle(color: AppColors.navy, fontSize: 13)),
      ],
    );
  }
}

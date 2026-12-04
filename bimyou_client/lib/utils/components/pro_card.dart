import 'package:flutter/material.dart';

import '../../l10n/l10n.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import 'section_card.dart';
import 'user_avatar.dart';

/// Tradesperson card: initials avatar, name with verified tick, trade, gold
/// rating star, city, two-line description and a primary action button
/// ("Contact" / "Book"). All text values are shown as received from the API;
/// only [actionLabel] must already be translated (see `common.pro.contact` /
/// `common.pro.book`). Pass a null [actionLabel] to hide the button.
class ProCard extends StatelessWidget {
  const ProCard({
    super.key,
    required this.name,
    this.subtitle,
    this.city,
    this.description,
    this.rating,
    this.reviewCount,
    this.verified = false,
    this.priceLabel,
    this.actionLabel,
    this.onAction,
    this.onTap,
  });

  final String name;

  /// Trade / category line under the name.
  final String? subtitle;
  final String? city;
  final String? description;

  /// Average rating (0-5); hidden when null or 0 reviews.
  final double? rating;
  final int? reviewCount;
  final bool verified;

  /// Already formatted price (e.g. from `Money.format`), shown at the end of
  /// the header row.
  final String? priceLabel;
  final String? actionLabel;
  final VoidCallback? onAction;

  /// Tapping the card itself (e.g. open the profile).
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final subtitleText = subtitle?.trim() ?? '';
    final cityText = city?.trim() ?? '';
    final descriptionText = description?.trim() ?? '';
    final price = priceLabel;
    final label = actionLabel;
    final stars = rating;
    final hasRating = stars != null && (reviewCount ?? 1) > 0;

    return SectionCard(
      onTap: onTap,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              UserAvatar(name: name, radius: 26),
              const SizedBox(width: AppSpacing.md),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Flexible(
                          child: Text(
                            name,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: AppTheme.textStyle(
                              context,
                              fontSize: 16,
                              fontWeight: FontWeight.w700,
                              color: AppColors.navy,
                            ),
                          ),
                        ),
                        if (verified) ...[
                          const SizedBox(width: 6),
                          Icon(
                            Icons.verified,
                            size: 18,
                            color: AppColors.primary,
                            semanticLabel: context.tr('common.pro.verified'),
                          ),
                        ],
                      ],
                    ),
                    if (subtitleText.isNotEmpty)
                      Text(
                        subtitleText,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          color: AppColors.textSecondary,
                          fontSize: 13,
                        ),
                      ),
                    if (hasRating || cityText.isNotEmpty) ...[
                      const SizedBox(height: AppSpacing.xs),
                      Wrap(
                        spacing: AppSpacing.md,
                        runSpacing: AppSpacing.xs,
                        crossAxisAlignment: WrapCrossAlignment.center,
                        children: [
                          if (stars != null && hasRating)
                            Semantics(
                              label: context.tr('common.pro.rating', {
                                'rating': stars.toStringAsFixed(1),
                                'n': reviewCount ?? 0,
                              }),
                              excludeSemantics: true,
                              child: Row(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  const Icon(
                                    Icons.star_rounded,
                                    size: 17,
                                    color: AppColors.gold,
                                  ),
                                  const SizedBox(width: 3),
                                  Text(
                                    stars.toStringAsFixed(1),
                                    style: AppTheme.textStyle(
                                      context,
                                      fontSize: 13,
                                      fontWeight: FontWeight.w700,
                                      color: AppColors.navy,
                                    ),
                                  ),
                                  if (reviewCount != null)
                                    Text(
                                      ' ($reviewCount)',
                                      textDirection: TextDirection.ltr,
                                      style: const TextStyle(
                                        color: AppColors.textSecondary,
                                        fontSize: 13,
                                      ),
                                    ),
                                ],
                              ),
                            ),
                          if (cityText.isNotEmpty)
                            Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                const Icon(
                                  Icons.location_on_outlined,
                                  size: 15,
                                  color: AppColors.textSecondary,
                                ),
                                const SizedBox(width: 2),
                                Flexible(
                                  child: Text(
                                    cityText,
                                    maxLines: 1,
                                    overflow: TextOverflow.ellipsis,
                                    style: const TextStyle(
                                      color: AppColors.textSecondary,
                                      fontSize: 13,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                        ],
                      ),
                    ],
                  ],
                ),
              ),
              if (price != null && price.isNotEmpty) ...[
                const SizedBox(width: AppSpacing.sm),
                Text(
                  price,
                  textDirection: TextDirection.ltr,
                  style: AppTheme.textStyle(
                    context,
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                    color: AppColors.primary,
                  ),
                ),
              ],
            ],
          ),
          if (descriptionText.isNotEmpty) ...[
            const SizedBox(height: AppSpacing.md),
            Text(
              descriptionText,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(color: AppColors.textSecondary),
            ),
          ],
          if (label != null) ...[
            const SizedBox(height: AppSpacing.md),
            ElevatedButton(
              onPressed: onAction,
              style: ElevatedButton.styleFrom(
                minimumSize: const Size.fromHeight(44),
              ),
              child: Text(label, textAlign: TextAlign.center),
            ),
          ],
        ],
      ),
    );
  }
}

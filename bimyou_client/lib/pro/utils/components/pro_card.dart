import 'package:flutter/material.dart';

import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import 'initials_avatar.dart';
import 'primary_button.dart';
import 'section_card.dart';

/// Card for a person or a job entry: avatar with initials, name (with an
/// optional verified tick), gold rating star, a subtitle line (e.g. the city),
/// an optional two-line description, an optional [badge] (e.g. a StatusBadge)
/// and an optional primary action button.
class ProCard extends StatelessWidget {
  const ProCard({
    super.key,
    required this.name,
    this.subtitle,
    this.rating,
    this.verified = false,
    this.description,
    this.badge,
    this.actionLabel,
    this.onAction,
    this.onTap,
  });

  final String name;
  final String? subtitle;

  /// Average rating; the star row is hidden when null.
  final double? rating;
  final bool verified;
  final String? description;
  final Widget? badge;

  /// Label of the primary button; the button is hidden when null.
  final String? actionLabel;
  final VoidCallback? onAction;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final theme = Theme.of(context);
    final subtitleText = subtitle;
    final descriptionText = description;
    final action = actionLabel;

    return SectionCard(
      onTap: onTap,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              InitialsAvatar(name: name, radius: 26),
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
                            style: theme.textTheme.titleMedium?.copyWith(
                              fontWeight: AppTheme.semiBold(context),
                            ),
                          ),
                        ),
                        if (verified) ...[
                          const SizedBox(width: AppSpacing.xs),
                          const Icon(
                            Icons.verified,
                            size: 18,
                            color: AppColors.primary,
                          ),
                        ],
                      ],
                    ),
                    if (rating != null || subtitleText != null)
                      Padding(
                        padding: const EdgeInsetsDirectional.only(
                          top: AppSpacing.xs,
                        ),
                        child: Row(
                          children: [
                            if (rating != null) ...[
                              const Icon(
                                Icons.star_rounded,
                                size: 16,
                                color: AppColors.gold,
                              ),
                              const SizedBox(width: 2),
                              Text(
                                rating!.toStringAsFixed(1),
                                style: theme.textTheme.bodySmall?.copyWith(
                                  fontWeight: AppTheme.semiBold(context),
                                ),
                              ),
                              if (subtitleText != null)
                                const SizedBox(width: AppSpacing.sm),
                            ],
                            if (subtitleText != null)
                              Flexible(
                                child: Text(
                                  subtitleText,
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: theme.textTheme.bodySmall?.copyWith(
                                    color: AppColors.textSecondary,
                                  ),
                                ),
                              ),
                          ],
                        ),
                      ),
                  ],
                ),
              ),
              if (badge != null) ...[
                const SizedBox(width: AppSpacing.sm),
                badge!,
              ],
            ],
          ),
          if (descriptionText != null && descriptionText.isNotEmpty) ...[
            const SizedBox(height: AppSpacing.md),
            Text(
              descriptionText,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: theme.textTheme.bodyMedium?.copyWith(
                color: AppColors.textSecondary,
              ),
            ),
          ],
          if (action != null) ...[
            const SizedBox(height: AppSpacing.md),
            PrimaryButton(label: action, onPressed: onAction),
          ],
        ],
      ),
    );
  }
}

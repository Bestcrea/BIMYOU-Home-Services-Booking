import 'package:flutter/material.dart';

import '../../l10n/l10n.dart';
import '../../models/property.dart';
import '../../shared/ui/category_glyph.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';

/// "Land and houses for sale" card of the home screen: the same real-estate
/// icon as the website, a title, a call to action and quick property-type
/// chips that open the listings pre-filtered.
class PropertiesShowcase extends StatelessWidget {
  const PropertiesShowcase({
    super.key,
    required this.onOpen,
    required this.onOpenType,
  });

  /// Open the listings, every type.
  final VoidCallback onOpen;

  /// Open the listings for one property type (`land`, `house`, ...).
  final ValueChanged<String> onOpenType;

  @override
  Widget build(BuildContext context) {
    final title = context.tr('properties.home.title');

    return Container(
      decoration: BoxDecoration(
        gradient: AppColors.primaryGradient,
        borderRadius: BorderRadius.circular(AppRadius.card),
        boxShadow: AppShadows.card,
      ),
      padding: const EdgeInsets.all(AppSpacing.lg),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          InkWell(
            onTap: onOpen,
            borderRadius: BorderRadius.circular(AppRadius.control),
            child: Semantics(
              button: true,
              label: title,
              excludeSemantics: true,
              child: Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          title,
                          style: AppTheme.textStyle(
                            context,
                            fontSize: 19,
                            fontWeight: FontWeight.w800,
                            color: AppColors.white,
                            height: 1.25,
                          ),
                        ),
                        const SizedBox(height: AppSpacing.xs),
                        Text(
                          context.tr('properties.home.subtitle'),
                          style: AppTheme.textStyle(
                            context,
                            fontSize: 13,
                            color: AppColors.white.withValues(alpha: 0.85),
                            height: 1.35,
                          ),
                        ),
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
                              Text(
                                context.tr('properties.home.cta'),
                                style: AppTheme.textStyle(
                                  context,
                                  fontSize: 13,
                                  fontWeight: FontWeight.w700,
                                  color: AppColors.navy,
                                ),
                              ),
                              const SizedBox(width: 6),
                              // Material arrows mirror by themselves in RTL.
                              const Icon(
                                Icons.arrow_forward,
                                size: 16,
                                color: AppColors.navy,
                              ),
                            ],
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(width: AppSpacing.md),
                  Container(
                    width: 84,
                    height: 84,
                    decoration: BoxDecoration(
                      color: AppColors.white.withValues(alpha: 0.14),
                      borderRadius: BorderRadius.circular(26),
                    ),
                    alignment: Alignment.center,
                    child: const CategoryGlyph(
                      kind: 'realestate',
                      size: 44,
                      color: AppColors.white,
                    ),
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: AppSpacing.md),
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              children: [
                for (final t in PropertyKinds.types)
                  Padding(
                    padding: const EdgeInsetsDirectional.only(
                      end: AppSpacing.sm,
                    ),
                    child: Material(
                      color: AppColors.white.withValues(alpha: 0.14),
                      shape: StadiumBorder(
                        side: BorderSide(
                          color: AppColors.white.withValues(alpha: 0.4),
                        ),
                      ),
                      child: InkWell(
                        customBorder: const StadiumBorder(),
                        onTap: () => onOpenType(t),
                        child: Padding(
                          padding: const EdgeInsets.symmetric(
                            horizontal: AppSpacing.md,
                            vertical: 8,
                          ),
                          child: Text(
                            context.tr('properties.type.$t'),
                            style: AppTheme.textStyle(
                              context,
                              fontSize: 12.5,
                              fontWeight: FontWeight.w600,
                              color: AppColors.white,
                            ),
                          ),
                        ),
                      ),
                    ),
                  ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

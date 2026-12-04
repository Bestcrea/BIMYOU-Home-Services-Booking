import 'package:flutter/material.dart';

import '../../l10n/l10n.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';

/// Four small icon + text trust points on a soft panel: verified pros, direct
/// chat, secure payment, real reviews. Only claims that are true of the
/// product; texts come from the `common.trust.*` keys.
class TrustStrip extends StatelessWidget {
  const TrustStrip({super.key});

  @override
  Widget build(BuildContext context) {
    final points = <(IconData, String)>[
      (Icons.verified_user_outlined, context.tr('common.trust.verified')),
      (Icons.chat_bubble_outline, context.tr('common.trust.chat')),
      (Icons.lock_outline, context.tr('common.trust.payment')),
      (Icons.star_border_rounded, context.tr('common.trust.reviews')),
    ];

    return Container(
      padding: const EdgeInsets.symmetric(
        horizontal: AppSpacing.sm,
        vertical: AppSpacing.md,
      ),
      decoration: BoxDecoration(
        color: AppColors.surfaceSoft,
        borderRadius: BorderRadius.circular(AppRadius.card),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          for (final (icon, label) in points)
            Expanded(
              child: Column(
                children: [
                  Icon(icon, color: AppColors.gold, size: 24),
                  const SizedBox(height: AppSpacing.xs),
                  Text(
                    label,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    textAlign: TextAlign.center,
                    style: AppTheme.textStyle(
                      context,
                      fontSize: 11,
                      fontWeight: FontWeight.w500,
                      color: AppColors.navy,
                      height: 1.2,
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

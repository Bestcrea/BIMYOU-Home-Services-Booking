import 'package:flutter/material.dart';

import '../../themes/spacing.dart';

/// Lays out [children] (typically [PrimaryButton]s) side by side with equal
/// widths, or stacked when the user's text size is large enough that side by
/// side buttons would wrap badly.
class AdaptiveButtonRow extends StatelessWidget {
  const AdaptiveButtonRow({super.key, required this.children});

  final List<Widget> children;

  @override
  Widget build(BuildContext context) {
    final stacked = MediaQuery.textScalerOf(context).scale(1) > 1.3;

    if (stacked) {
      return Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          for (var i = 0; i < children.length; i++) ...[
            if (i > 0) const SizedBox(height: AppSpacing.md),
            children[i],
          ],
        ],
      );
    }

    return Row(
      children: [
        for (var i = 0; i < children.length; i++) ...[
          if (i > 0) const SizedBox(width: AppSpacing.md),
          Expanded(child: children[i]),
        ],
      ],
    );
  }
}

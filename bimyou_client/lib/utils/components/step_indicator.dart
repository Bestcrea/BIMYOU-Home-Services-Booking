import 'package:flutter/material.dart';

import '../../l10n/l10n.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';

/// Numbered progress of a multi-step form: a circle per step (check mark once
/// done, filled while current) joined by lines, the step names underneath and
/// "Step n of N" on top. [labels] are already translated.
class StepIndicator extends StatelessWidget {
  const StepIndicator({super.key, required this.step, required this.labels});

  /// Zero-based index of the current step.
  final int step;
  final List<String> labels;

  @override
  Widget build(BuildContext context) {
    final count = labels.length;

    Widget circle(int i) {
      final done = i < step;
      final current = i == step;
      return AnimatedContainer(
        duration: const Duration(milliseconds: 250),
        height: 30,
        width: 30,
        alignment: Alignment.center,
        decoration: BoxDecoration(
          shape: BoxShape.circle,
          color: done || current ? AppColors.primary : AppColors.white,
          border: Border.all(
            color: done || current ? AppColors.primary : AppColors.border,
            width: 2,
          ),
        ),
        child: done
            ? const Icon(Icons.check, size: 18, color: AppColors.white)
            : Text(
                '${i + 1}',
                style: TextStyle(
                  fontWeight: FontWeight.w700,
                  fontSize: 13,
                  color: current ? AppColors.white : AppColors.textSecondary,
                ),
              ),
      );
    }

    Widget line(int i) => Expanded(
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 250),
        height: 3,
        margin: const EdgeInsets.symmetric(horizontal: AppSpacing.xs),
        decoration: BoxDecoration(
          color: i < step ? AppColors.primary : AppColors.border,
          borderRadius: BorderRadius.circular(2),
        ),
      ),
    );

    return Semantics(
      label: context.tr('auth.register.step_progress', {
        'n': step + 1,
        'total': count,
      }),
      excludeSemantics: true,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              for (var i = 0; i < count; i++) ...[
                circle(i),
                if (i < count - 1) line(i),
              ],
            ],
          ),
          const SizedBox(height: AppSpacing.sm),
          Row(
            children: [
              for (var i = 0; i < count; i++)
                Expanded(
                  child: Text(
                    labels[i],
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    textAlign: i == 0
                        ? TextAlign.start
                        : (i == count - 1 ? TextAlign.end : TextAlign.center),
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: i == step ? FontWeight.w700 : FontWeight.w500,
                      color: i == step
                          ? AppColors.navy
                          : AppColors.textSecondary,
                    ),
                  ),
                ),
            ],
          ),
        ],
      ),
    );
  }
}

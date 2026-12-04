import 'package:flutter/material.dart';

import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';

/// One destination of [AppBottomBar].
class AppBottomBarItem {
  const AppBottomBarItem({
    required this.icon,
    required this.label,
    this.activeIcon,
    this.badgeCount = 0,
  });

  final IconData icon;
  final IconData? activeIcon;
  final String label;

  /// Shown as a badge when greater than zero.
  final int badgeCount;
}

/// Clean white navigation bar with a hairline on top. The active item sits in
/// a soft pill tinted with the space colour (brand blue for professionals,
/// green for agents) and its icon and label take that colour. Use it as
/// `Scaffold.bottomNavigationBar`.
class AppBottomBar extends StatelessWidget {
  const AppBottomBar({
    super.key,
    required this.items,
    required this.currentIndex,
    required this.onTap,
    this.gradient,
  });

  final List<AppBottomBarItem> items;
  final int currentIndex;
  final ValueChanged<int> onTap;

  /// The space colour is taken from the first colour of this gradient (the
  /// agent space passes its green); the brand blue when null.
  final Gradient? gradient;

  @override
  Widget build(BuildContext context) {
    final accent = gradient?.colors.first ?? AppColors.primary;

    return DecoratedBox(
      decoration: const BoxDecoration(
        color: AppColors.white,
        border: Border(top: BorderSide(color: AppColors.border)),
        boxShadow: AppShadows.soft,
      ),
      child: SafeArea(
        top: false,
        child: MediaQuery.withClampedTextScaling(
          maxScaleFactor: 1.2,
          child: SizedBox(
            height: 66,
            // Own Material so the ink splash is painted above the bar.
            child: Material(
              type: MaterialType.transparency,
              child: Row(
                children: [
                  for (var i = 0; i < items.length; i++)
                    Expanded(
                      child: _BarItem(
                        item: items[i],
                        accent: accent,
                        selected: i == currentIndex,
                        onTap: () => onTap(i),
                      ),
                    ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class _BarItem extends StatelessWidget {
  const _BarItem({
    required this.item,
    required this.accent,
    required this.selected,
    required this.onTap,
  });

  final AppBottomBarItem item;
  final Color accent;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final color = selected ? accent : AppColors.textSecondary;
    final icon = Icon(
      selected ? (item.activeIcon ?? item.icon) : item.icon,
      color: color,
      size: 23,
    );

    return Semantics(
      button: true,
      selected: selected,
      label: item.label,
      child: ExcludeSemantics(
        child: InkWell(
          onTap: onTap,
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              AnimatedContainer(
                duration: const Duration(milliseconds: 200),
                curve: Curves.easeOut,
                width: 56,
                height: 30,
                decoration: BoxDecoration(
                  color: selected
                      ? accent.withValues(alpha: 0.12)
                      : Colors.transparent,
                  borderRadius: BorderRadius.circular(15),
                ),
                child: item.badgeCount > 0
                    ? Badge.count(count: item.badgeCount, child: icon)
                    : icon,
              ),
              const SizedBox(height: 3),
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 2),
                child: Text(
                  item.label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    color: color,
                    fontSize: 11,
                    fontWeight: selected
                        ? AppTheme.semiBold(context)
                        : FontWeight.w500,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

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
  });

  final IconData icon;

  /// Icon when selected (defaults to [icon]).
  final IconData? activeIcon;

  /// Already translated label.
  final String label;
}

/// Clean white navigation bar with a hairline on top. The selected item sits
/// in a soft blue pill with the brand-blue icon and label; the others are
/// muted grey. Put it in `Scaffold.bottomNavigationBar`: it keeps the system
/// inset clear.
class AppBottomBar extends StatelessWidget {
  const AppBottomBar({
    super.key,
    required this.currentIndex,
    required this.onSelected,
    required this.items,
  });

  final int currentIndex;
  final ValueChanged<int> onSelected;
  final List<AppBottomBarItem> items;

  @override
  Widget build(BuildContext context) {
    return DecoratedBox(
      decoration: const BoxDecoration(
        color: AppColors.white,
        border: Border(top: BorderSide(color: AppColors.border)),
        boxShadow: AppShadows.bar,
      ),
      child: SafeArea(
        top: false,
        child: SizedBox(
          height: 66,
          child: Material(
            type: MaterialType.transparency,
            child: Row(
              children: [
                for (var i = 0; i < items.length; i++)
                  Expanded(
                    child: _BarItem(
                      item: items[i],
                      selected: i == currentIndex,
                      onTap: () => onSelected(i),
                    ),
                  ),
              ],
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
    required this.selected,
    required this.onTap,
  });

  final AppBottomBarItem item;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final color = selected ? AppColors.primary : AppColors.textSecondary;

    return Semantics(
      button: true,
      selected: selected,
      label: item.label,
      excludeSemantics: true,
      onTap: onTap,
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
                color: selected ? AppColors.blueTint : Colors.transparent,
                borderRadius: BorderRadius.circular(15),
              ),
              child: Icon(
                selected ? (item.activeIcon ?? item.icon) : item.icon,
                color: color,
                size: 23,
              ),
            ),
            const SizedBox(height: 3),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: AppSpacing.xs),
              child: Text(
                item.label,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                textAlign: TextAlign.center,
                style: AppTheme.textStyle(
                  context,
                  fontSize: 11,
                  fontWeight: selected ? FontWeight.w700 : FontWeight.w500,
                  color: color,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

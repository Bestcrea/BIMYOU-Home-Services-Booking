import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../l10n/l10n.dart';
import '../../themes/colors.dart';
import 'brand_logo.dart';

/// Home header: notifications bell (gold unread badge) at the start and the
/// BIMYON mark centred. White, no elevation. Use as `Scaffold.appBar`.
class AppHeader extends StatelessWidget implements PreferredSizeWidget {
  const AppHeader({
    super.key,
    required this.unreadCount,
    required this.onBellTap,
  });

  final int unreadCount;
  final VoidCallback onBellTap;

  static const double _height = 64;

  @override
  Size get preferredSize => const Size.fromHeight(_height);

  @override
  Widget build(BuildContext context) {
    final unread = unreadCount;
    final bell = IconButton(
      tooltip: unread > 0
          ? context.tr('common.notifications.unread', {'n': unread})
          : context.tr('common.notifications'),
      icon: Badge(
        isLabelVisible: unread > 0,
        label: Text(unread > 9 ? '9+' : '$unread'),
        backgroundColor: AppColors.gold,
        textColor: AppColors.navy,
        child: const Icon(Icons.notifications_outlined, color: AppColors.navy),
      ),
      onPressed: onBellTap,
    );

    return AnnotatedRegion<SystemUiOverlayStyle>(
      value: SystemUiOverlayStyle.dark.copyWith(
        statusBarColor: Colors.transparent,
      ),
      child: Material(
        color: AppColors.white,
        child: SafeArea(
          bottom: false,
          child: SizedBox(
            height: _height,
            child: Stack(
              alignment: Alignment.center,
              children: [
                const BrandLogo(size: 40),
                PositionedDirectional(
                  start: 8,
                  top: 0,
                  bottom: 0,
                  child: Center(child: bell),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

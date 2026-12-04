import 'package:flutter/material.dart';

import '../../l10n/l10n.dart';
import 'brand_logo.dart';

/// Bell with a gold unread badge. Used by [AppHeader] and as an app-bar action
/// on the other tabs.
class NotificationBell extends StatelessWidget {
  const NotificationBell({
    super.key,
    required this.onPressed,
    this.unreadCount = 0,
  });

  final VoidCallback? onPressed;
  final int unreadCount;

  @override
  Widget build(BuildContext context) {
    return IconButton(
      tooltip: unreadCount > 0
          ? context.tr('common.notifications.unread', {'n': unreadCount})
          : context.tr('common.notifications'),
      icon: Badge.count(
        count: unreadCount,
        isLabelVisible: unreadCount > 0,
        child: const Icon(Icons.notifications_outlined),
      ),
      onPressed: onPressed,
    );
  }
}

/// Home header: the notification bell at the start and the BIMYON mark
/// centred. It is an app bar, so use it as `Scaffold.appBar`. [trailing]
/// (optional) goes at the end.
class AppHeader extends StatelessWidget implements PreferredSizeWidget {
  const AppHeader({
    super.key,
    this.unreadCount = 0,
    this.onNotificationsTap,
    this.trailing,
    this.logoSize = 36,
  });

  final int unreadCount;
  final VoidCallback? onNotificationsTap;
  final Widget? trailing;
  final double logoSize;

  @override
  Size get preferredSize => const Size.fromHeight(kToolbarHeight + 8);

  @override
  Widget build(BuildContext context) {
    return AppBar(
      toolbarHeight: kToolbarHeight + 8,
      automaticallyImplyLeading: false,
      centerTitle: true,
      leading: NotificationBell(
        unreadCount: unreadCount,
        onPressed: onNotificationsTap,
      ),
      title: BrandLogo(size: logoSize),
      actions: [?trailing],
    );
  }
}

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../l10n/l10n.dart';
import '../../services/booking_service.dart';
import '../../services/dashboard_service.dart';
import '../../services/earnings_service.dart';
import '../../services/notification_service.dart';
import '../../utils/components/app_bottom_bar.dart';
import '../../utils/components/app_header.dart';
import '../../utils/components/state_views.dart';
import '../dashboard/dashboard_view.dart';
import '../earnings/earnings_view.dart';
import '../notifications/notifications_view.dart';
import '../profile/profile_view.dart';
import '../requests/messages_tab_view.dart';
import '../requests/requests_view.dart';

/// Bottom-nav shell for approved pros: Home, Requests, Earnings, Messages and
/// Menu. It owns the first load of the data the tabs share, so the tabs do not
/// each fire the same requests when the app opens.
class LandingView extends StatefulWidget {
  const LandingView({super.key});

  @override
  State<LandingView> createState() => _LandingViewState();
}

class _LandingViewState extends State<LandingView> {
  int _index = 0;
  bool _started = false;

  final _pages = const [
    DashboardView(),
    RequestsView(),
    EarningsView(),
    MessagesTabView(),
    ProfileView(),
  ];

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      context.read<AppNotificationService>().load();
      context.read<BookingService>().loadJobs();
      context.read<EarningsService>().load();
      context.read<DashboardService>().load();
      // Build the tabs only now, so they start in their loading state rather
      // than flashing an empty state for a frame.
      setState(() => _started = true);
    });
  }

  void _select(int index) {
    if (index == _index) return;
    setState(() => _index = index);

    // The Requests tab can narrow the shared job list to one status; the
    // Dashboard and Messages tabs need the full list back.
    final bookings = context.read<BookingService>();
    if ((index == 0 || index == 3) && bookings.statusFilter != null) {
      bookings.loadJobs();
    }
  }

  void _openNotifications() {
    Navigator.of(
      context,
    ).push(MaterialPageRoute<void>(builder: (_) => const NotificationsView()));
  }

  @override
  Widget build(BuildContext context) {
    final unread = context.watch<AppNotificationService>().unreadCount;

    // Back from any other tab returns to Home first; only back on Home leaves.
    return PopScope(
      canPop: _index == 0,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop) _select(0);
      },
      child: Scaffold(
        // The Home tab shows the brand header (bell at the start, logo
        // centred); the other tabs a plain titled app bar with the bell.
        appBar: _index == 0
            ? AppHeader(
                unreadCount: unread,
                onNotificationsTap: _openNotifications,
              )
            : AppBar(
                title: Text(
                  context.tr(switch (_index) {
                    1 => 'common.nav.requests',
                    2 => 'common.nav.earnings',
                    3 => 'common.nav.messages',
                    _ => 'common.nav.menu',
                  }),
                ),
                actions: [
                  NotificationBell(
                    unreadCount: unread,
                    onPressed: _openNotifications,
                  ),
                ],
              ),
        body: SafeArea(
          top: false,
          bottom: false,
          child: _started
              ? IndexedStack(index: _index, children: _pages)
              : const LoadingView(),
        ),
        bottomNavigationBar: AppBottomBar(
          currentIndex: _index,
          onTap: _select,
          items: [
            AppBottomBarItem(
              icon: Icons.home_outlined,
              activeIcon: Icons.home_rounded,
              label: context.tr('common.nav.home'),
            ),
            AppBottomBarItem(
              icon: Icons.assignment_outlined,
              activeIcon: Icons.assignment_rounded,
              label: context.tr('common.nav.requests'),
            ),
            AppBottomBarItem(
              icon: Icons.payments_outlined,
              activeIcon: Icons.payments_rounded,
              label: context.tr('common.nav.earnings'),
            ),
            AppBottomBarItem(
              icon: Icons.chat_bubble_outline_rounded,
              activeIcon: Icons.chat_bubble_rounded,
              label: context.tr('common.nav.messages'),
            ),
            AppBottomBarItem(
              icon: Icons.menu_rounded,
              label: context.tr('common.nav.menu'),
            ),
          ],
        ),
      ),
    );
  }
}

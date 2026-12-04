import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../app/app_mode.dart';
import '../../helper/auth_gate.dart';
import '../../helper/extension/context_extension.dart';
import '../../l10n/l10n.dart';
import '../../services/auth_service.dart';
import '../../services/booking_service.dart';
import '../../services/notification_service.dart';
import '../../services/profile_service.dart';
import '../../themes/colors.dart';
import '../../utils/components/app_bottom_bar.dart';
import '../../utils/components/app_header.dart';
import '../../utils/components/guest_gate_view.dart';
import '../auth/register_view.dart';
import '../bookings/bookings_view.dart';
import '../bookings/messages_tab_view.dart';
import '../home/home_view.dart';
import '../notifications/notifications_view.dart';
import '../profile/profile_view.dart';
import '../services/services_view.dart';

/// Bottom-nav shell for clients: Home, Bookings, Messages, Menu (floating
/// [AppBottomBar]). The Home tab shows the [AppHeader] (bell + logo); the other
/// tabs a plain centred title. No Earnings tab — that's a bimyou_provider-only
/// concept.
///
/// The shell is also what guests (no account) see: Home works as usual, the
/// Bookings and Messages tabs show a "sign in" prompt instead of the real
/// screens (so no authenticated request is ever made), the Menu tab shows its
/// guest variant and the bell opens the sign-in gate first. After signing in
/// the same shell switches to the real tabs.
class LandingView extends StatefulWidget {
  const LandingView({super.key});

  @override
  State<LandingView> createState() => _LandingViewState();
}

class _LandingViewState extends State<LandingView> {
  int _index = 0;

  AuthService? _auth;
  bool _wasLoggedIn = false;

  /// Title keys of the tabs that show a plain app bar (Home has the header).
  static const _titleKeys = [
    'common.nav.home',
    'common.nav.title.services',
    'common.nav.title.bookings',
    'common.nav.title.messages',
    'common.nav.title.menu',
  ];

  @override
  void initState() {
    super.initState();
    final auth = context.read<AuthService>();
    _auth = auth;
    _wasLoggedIn = auth.isLoggedIn;
    auth.addListener(_onAuthChanged);

    if (_wasLoggedIn) {
      // A guest has no notifications to load.
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (!mounted) return;
        context.read<AppNotificationService>().load();
      });
    } else if (AppModeController.instance.takeRegisterIntent()) {
      // Came from the account-type tabs of another sign-up page: open the
      // client sign-up straight away.
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (!mounted) return;
        Navigator.of(context).push(
          MaterialPageRoute<void>(builder: (_) => const RegisterView()),
        );
      });
    }
  }

  @override
  void dispose() {
    _auth?.removeListener(_onAuthChanged);
    super.dispose();
  }

  /// Reacts to the user signing in (from the gate) while this shell is open:
  /// load the account data that was skipped as a guest.
  void _onAuthChanged() {
    final auth = _auth;
    if (auth == null) return;
    final loggedIn = auth.isLoggedIn;
    if (loggedIn == _wasLoggedIn) return;
    _wasLoggedIn = loggedIn;
    if (!loggedIn || !mounted) return;

    context.read<AppNotificationService>().load();
    final profile = context.read<ProfileService>();
    if (profile.profile == null && !profile.isLoading) profile.load();
    // The Bookings / Messages tabs load their own list when they are built,
    // which happens as soon as the shell rebuilds as signed in.
  }

  void _select(int i) {
    if (i == _index) return;
    setState(() => _index = i);
    // Bookings and Messages share one list: refresh it when either tab is
    // opened so a status change made elsewhere is never shown stale. Guests
    // have no bookings and must not trigger an authenticated request.
    if ((i == 2 || i == 3) && context.read<AuthService>().isLoggedIn) {
      context.read<BookingService>().loadBookings();
    }
  }

  /// The bell: guests sign in first, then the notifications open.
  Future<void> _openNotifications() async {
    final signedIn = await AuthGate.require(
      context,
      reasonKey: 'auth.gate.notifications',
    );
    if (!signedIn || !mounted) return;
    context.toPage<void>(const NotificationsView());
  }

  @override
  Widget build(BuildContext context) {
    final loggedIn = context.select<AuthService, bool>((a) => a.isLoggedIn);
    final unread = context.watch<AppNotificationService>().unreadCount;

    final pages = <Widget>[
      const HomeView(),
      const ServicesView(),
      loggedIn
          ? const BookingsView()
          : GuestGateView(
              icon: Icons.assignment_outlined,
              title: context.tr('bookings.guest.title'),
              message: context.tr('bookings.guest.message'),
              reasonKey: 'auth.gate.bookings',
            ),
      loggedIn
          ? const MessagesTabView()
          : GuestGateView(
              icon: Icons.chat_bubble_outline,
              title: context.tr('bookings.messages.guest.title'),
              message: context.tr('bookings.messages.guest.message'),
              reasonKey: 'auth.gate.messages',
            ),
      const ProfileView(),
    ];

    // Back from Bookings/Messages/Menu returns to Home first; only back from
    // Home leaves the app.
    return PopScope(
      canPop: _index == 0,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop) setState(() => _index = 0);
      },
      child: Scaffold(
        backgroundColor: AppColors.background,
        appBar: _index == 0
            ? AppHeader(unreadCount: unread, onBellTap: _openNotifications)
            : AppBar(
                title: Text(context.tr(_titleKeys[_index])),
                actions: [
                  IconButton(
                    tooltip: unread > 0
                        ? context.tr('common.notifications.unread', {
                            'n': unread,
                          })
                        : context.tr('common.notifications'),
                    icon: Badge(
                      isLabelVisible: unread > 0,
                      label: Text(unread > 9 ? '9+' : '$unread'),
                      backgroundColor: AppColors.gold,
                      textColor: AppColors.navy,
                      child: const Icon(Icons.notifications_outlined),
                    ),
                    onPressed: _openNotifications,
                  ),
                ],
              ),
        body: IndexedStack(index: _index, children: pages),
        bottomNavigationBar: AppBottomBar(
          currentIndex: _index,
          onSelected: _select,
          items: [
            AppBottomBarItem(
              icon: Icons.home_outlined,
              activeIcon: Icons.home_rounded,
              label: context.tr('common.nav.home'),
            ),
            AppBottomBarItem(
              icon: Icons.handyman_outlined,
              activeIcon: Icons.handyman,
              label: context.tr('common.nav.services'),
            ),
            AppBottomBarItem(
              icon: Icons.assignment_outlined,
              activeIcon: Icons.assignment,
              label: context.tr('common.nav.bookings'),
            ),
            AppBottomBarItem(
              icon: Icons.chat_bubble_outline,
              activeIcon: Icons.chat_bubble,
              label: context.tr('common.nav.messages'),
            ),
            AppBottomBarItem(
              icon: Icons.menu,
              label: context.tr('common.nav.menu'),
            ),
          ],
        ),
      ),
    );
  }
}

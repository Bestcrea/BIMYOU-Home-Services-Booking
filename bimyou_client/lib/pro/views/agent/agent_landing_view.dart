import 'dart:async';

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../../shared/chat/chat_inbox_view.dart';
import '../../../shared/shared_api.dart';
import '../../../shared/shared_strings.dart';
import '../../services/notification_service.dart';
import '../../themes/agent_colors.dart';
import '../../utils/components/app_bottom_bar.dart';
import '../properties/my_properties_view.dart';
import '../properties/property_inquiries_view.dart';
import 'agent_dashboard_view.dart';
import 'agent_menu_view.dart';

/// Bottom-nav shell of the real-estate agent space: Dashboard, Listings,
/// Visits (requests received), Messages and Menu. The Messages tab shows the
/// number of unread conversations.
class AgentLandingView extends StatefulWidget {
  const AgentLandingView({super.key});

  @override
  State<AgentLandingView> createState() => _AgentLandingViewState();
}

class _AgentLandingViewState extends State<AgentLandingView> {
  int _index = 0;
  int _unreadChats = 0;
  Timer? _timer;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      context.read<AppNotificationService>().load();
      _loadUnread();
      _timer = Timer.periodic(const Duration(seconds: 30), (_) => _loadUnread());
    });
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  Future<void> _loadUnread() async {
    try {
      final body = await SharedApi.get('chat/unread-count');
      final data = body['data'];
      final count = data is Map<String, dynamic> && data['unread_count'] is num
          ? (data['unread_count'] as num).toInt()
          : 0;
      if (mounted && count != _unreadChats) setState(() => _unreadChats = count);
    } catch (_) {
      // The badge is a convenience; the inbox itself reports errors.
    }
  }

  void _select(int index) {
    if (index == _index) return;
    setState(() => _index = index);
    if (index == 3) _loadUnread();
  }

  @override
  Widget build(BuildContext context) {
    // Back from any other tab returns to the dashboard first.
    return PopScope(
      canPop: _index == 0,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop) _select(0);
      },
      child: Scaffold(
        body: SafeArea(
          top: false,
          bottom: false,
          child: IndexedStack(
            index: _index,
            children: [
              SafeArea(
                bottom: false,
                child: AgentDashboardView(
                  onOpenListings: () => _select(1),
                  onOpenVisits: () => _select(2),
                ),
              ),
              const MyPropertiesView(),
              const PropertyInquiriesView(),
              const ChatInboxView(embedded: true),
              const AgentMenuView(),
            ],
          ),
        ),
        bottomNavigationBar: AppBottomBar(
          currentIndex: _index,
          onTap: _select,
          gradient: AgentColors.gradient,
          items: [
            AppBottomBarItem(
              icon: Icons.dashboard_outlined,
              activeIcon: Icons.dashboard_rounded,
              label: st(context, 'agent.nav.dashboard'),
            ),
            AppBottomBarItem(
              icon: Icons.home_work_outlined,
              activeIcon: Icons.home_work_rounded,
              label: st(context, 'agent.nav.listings'),
            ),
            AppBottomBarItem(
              icon: Icons.event_outlined,
              activeIcon: Icons.event_rounded,
              label: st(context, 'agent.nav.visits'),
            ),
            AppBottomBarItem(
              icon: Icons.chat_bubble_outline_rounded,
              activeIcon: Icons.chat_bubble_rounded,
              label: st(context, 'agent.nav.messages'),
              badgeCount: _unreadChats,
            ),
            AppBottomBarItem(
              icon: Icons.menu_rounded,
              label: st(context, 'agent.nav.menu'),
            ),
          ],
        ),
      ),
    );
  }
}

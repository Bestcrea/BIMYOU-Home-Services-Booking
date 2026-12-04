import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';

import '../../l10n/l10n.dart';
import '../../models/notification.dart';
import '../../services/notification_service.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../utils/components/app_snack.dart';
import '../../utils/components/section_card.dart';
import '../../utils/components/state_views.dart';
import '../requests/booking_detail_view.dart';

class NotificationsView extends StatefulWidget {
  const NotificationsView({super.key});

  @override
  State<NotificationsView> createState() => _NotificationsViewState();
}

class _NotificationsViewState extends State<NotificationsView> {
  bool _started = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) async {
      if (!mounted) return;
      final service = context.read<AppNotificationService>();
      await service.load();
      if (!mounted) return;
      setState(() => _started = true);
    });
  }

  Future<void> _refresh() async {
    final service = context.read<AppNotificationService>();
    await service.load();
    if (!mounted) return;
    final error = service.error;
    if (error != null && service.items.isEmpty) {
      return; // the error view shows it
    }
    if (error != null) showAppSnackBar(context, error);
  }

  /// The booking a notification is about, when its payload names one.
  int? _bookingIdOf(AppNotification n) {
    final raw = n.payload['booking_id'];
    if (raw is num) return raw.toInt();
    if (raw is String) return int.tryParse(raw);
    return null;
  }

  void _open(AppNotification n) {
    context.read<AppNotificationService>().markRead(n);

    final bookingId = _bookingIdOf(n);
    if (bookingId == null) return;
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => BookingDetailView(bookingId: bookingId),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final service = context.watch<AppNotificationService>();

    final Widget body;
    if ((!_started || service.isLoading) && service.items.isEmpty) {
      body = const LoadingView();
    } else if (service.error != null && service.items.isEmpty) {
      body = ErrorRetryView(
        message: service.error!,
        onRetry: _refresh,
        refreshable: true,
      );
    } else if (service.items.isEmpty) {
      body = EmptyStateView(
        icon: Icons.notifications_none,
        title: context.tr('notifications.empty.title'),
        message: context.tr('notifications.empty.message'),
        onRefresh: _refresh,
      );
    } else {
      body = RefreshIndicator(
        onRefresh: _refresh,
        child: ListView.separated(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.all(AppSpacing.page),
          itemCount: service.items.length,
          separatorBuilder: (_, _) => const SizedBox(height: AppSpacing.md),
          itemBuilder: (context, i) {
            final n = service.items[i];
            final opensBooking = _bookingIdOf(n) != null;
            final created = n.createdAt;
            return SectionCard(
              onTap: () => _open(n),
              padding: const EdgeInsets.symmetric(
                horizontal: AppSpacing.lg,
                vertical: AppSpacing.md,
              ),
              color: n.isUnread ? AppColors.blueTint : AppColors.white,
              child: Row(
                children: [
                  Container(
                    height: 44,
                    width: 44,
                    decoration: BoxDecoration(
                      color: n.isUnread
                          ? AppColors.primary
                          : AppColors.blueTint,
                      borderRadius: BorderRadius.circular(AppRadius.control),
                    ),
                    child: Icon(
                      _iconFor(n),
                      color: n.isUnread
                          ? AppColors.white
                          : AppColors.textSecondary,
                    ),
                  ),
                  const SizedBox(width: AppSpacing.md),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          n.title,
                          style: TextStyle(
                            fontWeight: n.isUnread
                                ? FontWeight.w700
                                : FontWeight.w400,
                          ),
                        ),
                        if (n.type == 'admin.announcement' &&
                            n.payload['message'] is String &&
                            (n.payload['message'] as String).trim().isNotEmpty) ...[
                          const SizedBox(height: AppSpacing.xs),
                          Text((n.payload['message'] as String).trim()),
                        ],
                        if (created != null) ...[
                          const SizedBox(height: AppSpacing.xs),
                          Text(
                            DateFormat.yMMMd(
                              L10n.formatLocale,
                            ).add_jm().format(created),
                            style: const TextStyle(
                              color: AppColors.textSecondary,
                              fontSize: 13,
                            ),
                          ),
                        ],
                      ],
                    ),
                  ),
                  if (n.isUnread)
                    Semantics(
                      label: context.tr('notifications.unread'),
                      child: const Icon(
                        Icons.circle,
                        size: 10,
                        color: AppColors.primary,
                      ),
                    )
                  else if (opensBooking)
                    const Icon(
                      Icons.chevron_right,
                      color: AppColors.textSecondary,
                    ),
                ],
              ),
            );
          },
        ),
      );
    }

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: Text(context.tr('common.notifications')),
        actions: [
          if (service.unreadCount > 0)
            IconButton(
              tooltip: context.tr('notifications.markAllRead'),
              icon: const Icon(Icons.done_all),
              onPressed: () => context
                  .read<AppNotificationService>()
                  .markAllRead(),
            ),
        ],
      ),
      body: SafeArea(bottom: false, child: body),
    );
  }

  IconData _iconFor(AppNotification n) {
    switch (n.type) {
      case 'booking.offered':
      case 'booking.status_changed':
        return Icons.assignment_outlined;
      case 'message.new':
        return Icons.chat_bubble_outline;
      case 'payment.captured':
        return Icons.payments_outlined;
      case 'verification.approved':
        return Icons.verified_outlined;
      case 'verification.rejected':
        return Icons.error_outline;
      case 'admin.announcement':
        return Icons.campaign_outlined;
      default:
        return Icons.notifications_none;
    }
  }
}

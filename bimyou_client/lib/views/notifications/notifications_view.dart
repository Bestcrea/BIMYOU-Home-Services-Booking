import 'dart:async';

import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';

import '../../helper/extension/context_extension.dart';
import '../../l10n/l10n.dart';
import '../../models/notification.dart';
import '../../services/notification_service.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../../utils/components/section_card.dart';
import '../../utils/components/state_views.dart';
import '../bookings/booking_detail_view.dart';

class NotificationsView extends StatefulWidget {
  const NotificationsView({super.key});

  @override
  State<NotificationsView> createState() => _NotificationsViewState();
}

class _NotificationsViewState extends State<NotificationsView> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback(
      (_) => context.read<AppNotificationService>().load(),
    );
  }

  Future<void> _load() => context.read<AppNotificationService>().load();

  /// The booking a notification is about, when its payload names one.
  int? _bookingIdOf(AppNotification n) {
    final value = n.payload['booking_id'];
    if (value is int) return value;
    if (value is num) return value.toInt();
    if (value is String) return int.tryParse(value);
    return null;
  }

  void _open(AppNotification n) {
    // Marks it read right away (optimistic in the service); no need to wait.
    unawaited(context.read<AppNotificationService>().markRead(n));

    final bookingId = _bookingIdOf(n);
    if (bookingId != null) {
      context.toPage<void>(BookingDetailView(bookingId: bookingId));
    }
  }

  @override
  Widget build(BuildContext context) {
    final service = context.watch<AppNotificationService>();

    final Widget body;
    if (service.isLoading && service.items.isEmpty) {
      body = const LoadingView();
    } else if (service.error != null && service.items.isEmpty) {
      body = RefreshIndicator(
        onRefresh: _load,
        child: ErrorRetryView(message: service.error!, onRetry: _load),
      );
    } else if (service.items.isEmpty) {
      body = RefreshIndicator(
        onRefresh: _load,
        child: EmptyStateView(
          message: context.tr('notifications.empty'),
          icon: Icons.notifications_none,
        ),
      );
    } else {
      body = RefreshIndicator(
        onRefresh: _load,
        child: ListView.separated(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.all(AppSpacing.page),
          itemCount: service.items.length,
          separatorBuilder: (_, _) => const SizedBox(height: AppSpacing.md),
          itemBuilder: (context, i) => _NotificationTile(
            notification: service.items[i],
            bookingId: _bookingIdOf(service.items[i]),
            onTap: () => _open(service.items[i]),
          ),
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
      body: SafeArea(child: body),
    );
  }
}

/// Formats [date] with the UI formatting locale. Falls back to the default
/// locale if date symbols for it were not initialised (never throws).
String _formatDate(DateTime date, DateFormat Function(String? locale) make) {
  try {
    return make(L10n.formatLocale).format(date);
  } catch (_) {
    return make(null).format(date);
  }
}

class _NotificationTile extends StatelessWidget {
  const _NotificationTile({
    required this.notification,
    required this.bookingId,
    required this.onTap,
  });

  final AppNotification notification;
  final int? bookingId;
  final VoidCallback onTap;

  IconData get _icon {
    switch (notification.type) {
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

  @override
  Widget build(BuildContext context) {
    final unread = notification.isUnread;
    final created = notification.createdAt;
    final id = bookingId;
    final message = notification.type == 'admin.announcement'
        ? notification.payload['message']
        : null;
    final details = [
      if (message is String && message.trim().isNotEmpty) message.trim(),
      if (id != null) context.tr('notifications.booking_ref', {'n': id}),
      if (created != null)
        _formatDate(created, (l) => DateFormat.yMMMd(l).add_jm()),
    ].join(' · ');

    return SectionCard(
      onTap: onTap,
      color: unread ? AppColors.blueTint : AppColors.white,
      padding: const EdgeInsets.symmetric(
        horizontal: AppSpacing.lg,
        vertical: AppSpacing.md,
      ),
      child: Row(
        children: [
          Container(
            height: 44,
            width: 44,
            decoration: BoxDecoration(
              color: unread ? AppColors.primary : AppColors.blueTint,
              borderRadius: BorderRadius.circular(AppRadius.control),
            ),
            child: Icon(
              _icon,
              color: unread ? AppColors.white : AppColors.textSecondary,
            ),
          ),
          const SizedBox(width: AppSpacing.md),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  notification.title,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: AppTheme.textStyle(
                    context,
                    fontSize: 15,
                    fontWeight: unread ? FontWeight.w700 : FontWeight.w500,
                    color: AppColors.navy,
                  ),
                ),
                if (details.isNotEmpty) ...[
                  const SizedBox(height: 2),
                  Text(
                    details,
                    style: AppTheme.textStyle(
                      context,
                      fontSize: 12,
                      color: AppColors.textSecondary,
                    ),
                  ),
                ],
              ],
            ),
          ),
          if (unread)
            Padding(
              padding: const EdgeInsetsDirectional.only(start: AppSpacing.sm),
              child: Icon(
                Icons.circle,
                size: 10,
                color: AppColors.primary,
                semanticLabel: context.tr('notifications.unread'),
              ),
            ),
          if (id != null)
            const Padding(
              padding: EdgeInsetsDirectional.only(start: AppSpacing.xs),
              child: Icon(Icons.chevron_right, color: AppColors.textSecondary),
            ),
        ],
      ),
    );
  }
}

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../l10n/l10n.dart';
import '../../models/booking.dart';
import '../../services/booking_service.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../utils/components/initials_avatar.dart';
import '../../utils/components/section_card.dart';
import '../../utils/components/state_views.dart';
import '../../../shared/chat/chat_inbox_view.dart';
import '../../../shared/shared_strings.dart';
import '../chat/chat_view.dart';

/// "Messages" tab: one conversation per booking that has actually started
/// (accepted onward). A pending request has no thread to chat in yet. The
/// first load is started by the shell.
class MessagesTabView extends StatelessWidget {
  const MessagesTabView({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.transparent,
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => startNewConversation(context),
        backgroundColor: AppColors.primary,
        foregroundColor: AppColors.white,
        icon: const Icon(Icons.add_comment_rounded),
        label: Text(st(context, 'chat.new')),
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(
              AppSpacing.page,
              AppSpacing.md,
              AppSpacing.page,
              0,
            ),
            child: SectionCard(
              padding: EdgeInsets.zero,
              child: ListTile(
                contentPadding: const EdgeInsets.symmetric(
                  horizontal: AppSpacing.lg,
                  vertical: AppSpacing.xs,
                ),
                leading: const Icon(Icons.forum_outlined, color: AppColors.primary),
                title: Text(
                  st(context, 'chat.direct'),
                  style: const TextStyle(fontWeight: FontWeight.w700),
                ),
                trailing: const Icon(
                  Icons.chevron_right,
                  color: AppColors.textSecondary,
                ),
                onTap: () => Navigator.of(context).push(
                  MaterialPageRoute<void>(builder: (_) => const ChatInboxView()),
                ),
              ),
            ),
          ),
          Expanded(child: _threads(context)),
        ],
      ),
    );
  }

  Widget _threads(BuildContext context) {
    final bookings = context.watch<BookingService>();
    final threads = bookings.jobs
        .where(
          (b) =>
              b.status != BookingStatus.pending &&
              b.status != BookingStatus.cancelled,
        )
        .toList();

    if (bookings.isLoading && bookings.jobs.isEmpty) return const LoadingView();
    if (bookings.error != null && bookings.jobs.isEmpty) {
      return ErrorRetryView(
        message: bookings.error!,
        onRetry: () => bookings.loadJobs(),
        refreshable: true,
      );
    }
    if (threads.isEmpty) {
      return EmptyStateView(
        icon: Icons.chat_bubble_outline,
        title: context.tr('requests.messages.emptyTitle'),
        message: context.tr('requests.messages.emptyMessage'),
        onRefresh: () => bookings.loadJobs(),
      );
    }

    return RefreshIndicator(
      onRefresh: () => bookings.loadJobs(),
      child: ListView.separated(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(AppSpacing.page),
        itemCount: threads.length,
        separatorBuilder: (_, _) => const SizedBox(height: AppSpacing.md),
        itemBuilder: (context, i) {
          final b = threads[i];
          final clientName = b.client?.name ?? context.tr('requests.client');
          final topic =
              b.category?.name ??
              context.tr('requests.booking.number', {'id': b.id});
          return SectionCard(
            padding: EdgeInsets.zero,
            child: ListTile(
              contentPadding: const EdgeInsets.symmetric(
                horizontal: AppSpacing.lg,
                vertical: AppSpacing.xs,
              ),
              leading: InitialsAvatar(name: clientName),
              title: Text(
                clientName,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontWeight: FontWeight.w700),
              ),
              subtitle: Text(
                '$topic · ${context.tr(b.status.labelKey)}',
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(color: AppColors.textSecondary),
              ),
              trailing: const Icon(
                Icons.chevron_right,
                color: AppColors.textSecondary,
              ),
              onTap: () => Navigator.of(context).push(
                MaterialPageRoute<void>(
                  builder: (_) =>
                      ChatView(bookingId: b.id, counterpartName: clientName),
                ),
              ),
            ),
          );
        },
      ),
    );
  }
}

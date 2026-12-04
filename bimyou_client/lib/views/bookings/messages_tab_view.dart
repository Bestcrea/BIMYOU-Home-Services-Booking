import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../helper/extension/context_extension.dart';
import '../../l10n/l10n.dart';
import '../../models/booking.dart';
import '../../services/booking_service.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../../utils/components/section_card.dart';
import '../../utils/components/state_views.dart';
import '../../utils/components/user_avatar.dart';
import '../../shared/chat/chat_inbox_view.dart';
import '../../shared/shared_strings.dart';
import '../chat/chat_view.dart';

/// "Messages" tab: one conversation per booking that has actually started
/// (accepted onward) — a pending request has no thread to chat in yet.
class MessagesTabView extends StatefulWidget {
  const MessagesTabView({super.key});

  @override
  State<MessagesTabView> createState() => _MessagesTabViewState();
}

class _MessagesTabViewState extends State<MessagesTabView> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      // The Bookings tab (same shell) normally starts this load first.
      final service = context.read<BookingService>();
      if (!service.isLoading && service.bookings.isEmpty) {
        service.loadBookings();
      }
    });
  }

  Future<void> _load() => context.read<BookingService>().loadBookings();

  @override
  Widget build(BuildContext context) {
    final service = context.watch<BookingService>();
    final threads = service.bookings
        .where(
          (b) =>
              b.status != BookingStatus.pending &&
              b.status != BookingStatus.cancelled,
        )
        .toList();

    final Widget body;
    if (service.isLoading && service.bookings.isEmpty) {
      body = const LoadingView();
    } else if (service.error != null && service.bookings.isEmpty) {
      body = RefreshIndicator(
        onRefresh: _load,
        child: ErrorRetryView(message: service.error!, onRetry: _load),
      );
    } else if (threads.isEmpty) {
      body = RefreshIndicator(
        onRefresh: _load,
        child: EmptyStateView(
          message: context.tr('bookings.messages.empty'),
          icon: Icons.chat_bubble_outline,
        ),
      );
    } else {
      body = RefreshIndicator(
        onRefresh: _load,
        child: ListView.separated(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.all(AppSpacing.lg),
          itemCount: threads.length,
          separatorBuilder: (_, _) => const SizedBox(height: AppSpacing.md),
          itemBuilder: (context, i) {
            final b = threads[i];
            final name = b.tradesperson?.name ?? '';
            final proName = name.isEmpty
                ? context.tr('bookings.your_pro')
                : name;
            final categoryName = b.category?.name;
            final subtitle = categoryName == null
                ? context.tr('bookings.list.booking_n', {
                    'ref': bookingRef(b.id),
                  })
                : '$categoryName · ${bookingRef(b.id)}';
            return SectionCard(
              padding: const EdgeInsets.symmetric(
                horizontal: AppSpacing.lg,
                vertical: AppSpacing.md,
              ),
              onTap: () => context.toPage<void>(
                ChatView(bookingId: b.id, counterpartName: proName),
              ),
              child: Row(
                children: [
                  UserAvatar(name: b.tradesperson?.name),
                  const SizedBox(width: AppSpacing.md),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          proName,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: AppTheme.textStyle(
                            context,
                            fontSize: 16,
                            fontWeight: FontWeight.w700,
                            color: AppColors.navy,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          subtitle,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: AppTheme.textStyle(
                            context,
                            fontSize: 13,
                            color: AppColors.textSecondary,
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(width: AppSpacing.sm),
                  const Icon(Icons.chevron_right, color: AppColors.gold),
                ],
              ),
            );
          },
        ),
      );
    }

    return Scaffold(
      backgroundColor: AppColors.background,
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => startNewConversation(context),
        backgroundColor: AppColors.primary,
        foregroundColor: AppColors.white,
        icon: const Icon(Icons.add_comment_rounded),
        label: Text(st(context, 'chat.new')),
      ),
      body: SafeArea(
        child: Column(
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(
                AppSpacing.lg,
                AppSpacing.md,
                AppSpacing.lg,
                0,
              ),
              child: SectionCard(
                padding: const EdgeInsets.symmetric(
                  horizontal: AppSpacing.lg,
                  vertical: AppSpacing.md,
                ),
                onTap: () => context.toPage<void>(const ChatInboxView()),
                child: Row(
                  children: [
                    const Icon(Icons.forum_outlined, color: AppColors.primary),
                    const SizedBox(width: AppSpacing.md),
                    Expanded(
                      child: Text(
                        st(context, 'chat.direct'),
                        style: AppTheme.textStyle(
                          context,
                          fontSize: 15,
                          fontWeight: FontWeight.w700,
                          color: AppColors.navy,
                        ),
                      ),
                    ),
                    const Icon(Icons.chevron_right, color: AppColors.gold),
                  ],
                ),
              ),
            ),
            Expanded(child: body),
          ],
        ),
      ),
    );
  }
}

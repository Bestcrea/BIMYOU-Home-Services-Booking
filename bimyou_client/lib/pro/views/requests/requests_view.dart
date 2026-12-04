import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';

import '../../l10n/l10n.dart';
import '../../models/booking.dart';
import '../../services/booking_service.dart';
import '../../../shared/ui/category_glyph.dart';
import '../../../shared/ui/ui_kit.dart';
import '../../themes/spacing.dart';
import '../../utils/components/state_views.dart';
import '../../utils/components/status_badge.dart';
import 'booking_detail_view.dart';

/// Job requests with a status filter. The first load is started by the shell.
class RequestsView extends StatelessWidget {
  const RequestsView({super.key});

  /// (API status, translation key of the chip label).
  static const _filters = <(String?, String)>[
    (null, 'requests.filter.all'),
    ('pending', 'status.pending'),
    ('accepted', 'status.accepted'),
    ('in_progress', 'status.inProgress'),
    ('completed', 'status.completed'),
  ];

  Future<void> _openDetail(BuildContext context, Booking booking) async {
    final bookings = context.read<BookingService>();
    await Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => BookingDetailView(bookingId: booking.id),
      ),
    );
    // The status may have changed on the detail screen: refresh the list.
    await bookings.loadJobs(status: bookings.statusFilter);
  }

  String _emptyMessage(BuildContext context, String? filter) {
    if (filter == null) return context.tr('requests.list.emptyAll');
    final labelKey = _filters.firstWhere((f) => f.$1 == filter).$2;
    return context.tr('requests.list.emptyFiltered', {
      'status': context.tr(labelKey).toLowerCase(),
    });
  }

  @override
  Widget build(BuildContext context) {
    final bookings = context.watch<BookingService>();
    final filter = bookings.statusFilter;
    final selectedFilter = _filters.indexWhere((f) => f.$1 == filter);

    final Widget body;
    if (bookings.isLoading && bookings.jobs.isEmpty) {
      body = const LoadingView();
    } else if (bookings.error != null && bookings.jobs.isEmpty) {
      body = ErrorRetryView(
        message: bookings.error!,
        onRetry: () => bookings.loadJobs(status: filter),
        refreshable: true,
      );
    } else if (bookings.jobs.isEmpty) {
      body = EmptyStateView(
        icon: Icons.assignment_outlined,
        title: context.tr('requests.list.emptyTitle'),
        message: _emptyMessage(context, filter),
        onRefresh: () => bookings.loadJobs(status: filter),
      );
    } else {
      body = RefreshIndicator(
        onRefresh: () => bookings.loadJobs(status: filter),
        child: ListView.separated(
          physics: const AlwaysScrollableScrollPhysics(),
          keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
          padding: const EdgeInsets.all(AppSpacing.page),
          itemCount: bookings.jobs.length,
          separatorBuilder: (_, _) => const SizedBox(height: AppSpacing.md),
          itemBuilder: (context, i) {
            final b = bookings.jobs[i];
            return _RequestCard(
              booking: b,
              onTap: () => _openDetail(context, b),
            );
          },
        ),
      );
    }

    return Column(
      children: [
        UiFilterChips(
          labels: [for (final f in _filters) context.tr(f.$2)],
          selectedIndex: selectedFilter < 0 ? 0 : selectedFilter,
          onSelected: (i) {
            final value = _filters[i].$1;
            if (filter != value) bookings.loadJobs(status: value);
          },
        ),
        if (bookings.isLoading && bookings.jobs.isNotEmpty)
          const LinearProgressIndicator(minHeight: 2),
        Expanded(child: body),
      ],
    );
  }
}

class _RequestCard extends StatelessWidget {
  const _RequestCard({required this.booking, required this.onTap});

  final Booking booking;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final clientName = booking.client?.name ?? '';
    final scheduledAt = booking.scheduledAt;
    final category = booking.category;
    final dateFormat = DateFormat.yMMMd(
      L10n.formatLocaleFor(Localizations.localeOf(context).languageCode),
    ).add_jm();

    return UiItemCard(
      onTap: onTap,
      leading: UiCategoryTile(
        kind: categoryIconKind(category?.slug ?? '', category?.name ?? ''),
      ),
      title:
          category?.name ??
          context.tr('requests.booking.number', {'id': booking.id}),
      subtitle: clientName.isEmpty ? null : clientName,
      caption: booking.address.isEmpty ? null : booking.address,
      status: StatusBadge(status: booking.status),
      footerStart: scheduledAt == null
          ? null
          : UiMeta(
              icon: Icons.event_outlined,
              text: dateFormat.format(scheduledAt),
            ),
    );
  }
}

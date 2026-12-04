import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../helper/extension/context_extension.dart';
import '../../helper/money.dart';
import '../../l10n/l10n.dart';
import '../../models/booking.dart';
import '../../services/booking_service.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../shared/ui/category_glyph.dart';
import '../../shared/ui/ui_kit.dart';
import '../../utils/components/choice_chip_bar.dart';
import '../../utils/components/state_views.dart';
import '../../utils/components/status_badge.dart';
import 'booking_detail_view.dart';

class BookingsView extends StatefulWidget {
  const BookingsView({super.key});

  @override
  State<BookingsView> createState() => _BookingsViewState();
}

class _BookingsViewState extends State<BookingsView> {
  /// null = all. Filtering happens on the device so the list the service
  /// holds is always complete (the Messages tab reads the same list).
  BookingStatus? _filter;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  Future<void> _load() {
    return context.read<BookingService>().loadBookings();
  }

  Future<void> _open(Booking booking) async {
    await context.toPage<void>(BookingDetailView(bookingId: booking.id));
    // The booking may have been cancelled, paid or disputed in there.
    if (mounted) _load();
  }

  @override
  Widget build(BuildContext context) {
    final service = context.watch<BookingService>();
    final all = service.bookings;
    final visible = _filter == null
        ? all
        : all.where((b) => b.status == _filter).toList(growable: false);

    final Widget body;
    if (service.isLoading && all.isEmpty) {
      body = const LoadingView();
    } else if (service.error != null && all.isEmpty) {
      body = RefreshIndicator(
        onRefresh: _load,
        child: ErrorRetryView(message: service.error!, onRetry: _load),
      );
    } else if (visible.isEmpty) {
      body = RefreshIndicator(
        onRefresh: _load,
        child: EmptyStateView(
          message: _filter == null
              ? context.tr('bookings.list.empty')
              : context.tr('bookings.list.empty_filtered', {
                  'status': context.tr(_filter!.labelKey),
                }),
          icon: Icons.assignment_outlined,
        ),
      );
    } else {
      body = RefreshIndicator(
        onRefresh: _load,
        child: ListView.separated(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.all(AppSpacing.lg),
          itemCount: visible.length,
          separatorBuilder: (_, _) => const SizedBox(height: AppSpacing.md),
          itemBuilder: (context, i) =>
              _BookingCard(booking: visible[i], onTap: () => _open(visible[i])),
        ),
      );
    }

    final statuses = <BookingStatus?>[null, ...BookingStatus.values];

    return Scaffold(
      backgroundColor: AppColors.background,
      body: SafeArea(
        child: Column(
          children: [
            ChoiceChipBar(
              labels: [
                for (final s in statuses)
                  s == null
                      ? context.tr('bookings.filter.all')
                      : context.tr(s.labelKey),
              ],
              counts: [
                for (final s in statuses)
                  s == null ? all.length : all.where((b) => b.status == s).length,
              ],
              selectedIndex: statuses.indexOf(_filter),
              onSelected: (i) => setState(() => _filter = statuses[i]),
            ),
            Expanded(child: body),
          ],
        ),
      ),
    );
  }
}

/// One booking: category icon of the website, service, pro, status, date and
/// (when known) the price in DH.
class _BookingCard extends StatelessWidget {
  const _BookingCard({required this.booking, required this.onTap});

  final Booking booking;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final scheduled = booking.scheduledAt;
    final amount = booking.amount;
    final proName = booking.tradesperson?.name ?? '';
    final category = booking.category;

    return UiItemCard(
      onTap: onTap,
      leading: UiCategoryTile(
        kind: categoryIconKind(category?.slug ?? '', category?.name ?? ''),
      ),
      title:
          category?.name ??
          context.tr('bookings.list.booking_n', {
            'ref': bookingRef(booking.id),
          }),
      subtitle: proName.isNotEmpty
          ? proName
          : context.tr('bookings.list.waiting'),
      caption: bookingRef(booking.id),
      status: StatusBadge(status: booking.status),
      footerStart: scheduled == null
          ? null
          : UiMeta(
              icon: Icons.event_outlined,
              text: formatBookingDate(scheduled),
            ),
      footerEnd: amount == null ? null : Money.format(amount),
    );
  }
}

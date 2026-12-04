import 'package:flutter/material.dart';
import 'package:flutter_animate/flutter_animate.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';

import '../../helper/external_links.dart';
import '../../l10n/l10n.dart';
import '../../models/booking.dart';
import '../../models/tradesperson_profile.dart';
import '../../services/booking_service.dart';
import '../../services/profile_service.dart';
import '../../themes/colors.dart';
import '../../../shared/ui/category_glyph.dart';
import '../../../shared/ui/ui_kit.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../../utils/components/adaptive_button_row.dart';
import '../../utils/components/app_snack.dart';
import '../../utils/components/confirm_dialog.dart';
import '../../utils/components/primary_button.dart';
import '../../utils/components/section_card.dart';
import '../../utils/components/state_views.dart';
import '../../utils/components/status_badge.dart';
import '../chat/chat_view.dart';

class BookingDetailView extends StatefulWidget {
  const BookingDetailView({super.key, required this.bookingId});

  final int bookingId;

  @override
  State<BookingDetailView> createState() => _BookingDetailViewState();
}

class _BookingDetailViewState extends State<BookingDetailView> {
  bool _loaded = false;

  /// The status transition currently being sent to the server, if any.
  BookingStatus? _acting;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  Future<void> _load() async {
    final service = context.read<BookingService>();
    await service.loadBooking(widget.bookingId);
    if (!mounted) return;
    setState(() => _loaded = true);
  }

  /// Pull-to-refresh while a booking is already on screen: keep showing it and
  /// report a failed refresh instead of replacing the page with an error.
  Future<void> _refresh() async {
    final service = context.read<BookingService>();
    await service.loadBooking(widget.bookingId);
    if (!mounted) return;
    final error = service.detailError;
    if (error != null) showAppSnackBar(context, error);
  }

  ({String title, String message, String confirmLabel})? _confirmationFor(
    BookingStatus from,
    BookingStatus to,
  ) {
    if (to == BookingStatus.cancelled && from == BookingStatus.pending) {
      return (
        title: context.tr('requests.confirm.decline.title'),
        message: context.tr('requests.confirm.decline.message'),
        confirmLabel: context.tr('requests.confirm.decline.confirm'),
      );
    }
    if (to == BookingStatus.cancelled) {
      return (
        title: context.tr('requests.confirm.cancel.title'),
        message: context.tr('requests.confirm.cancel.message'),
        confirmLabel: context.tr('requests.confirm.cancel.confirm'),
      );
    }
    if (to == BookingStatus.completed) {
      return (
        title: context.tr('requests.confirm.complete.title'),
        message: context.tr('requests.confirm.complete.message'),
        confirmLabel: context.tr('requests.confirm.complete.confirm'),
      );
    }
    return null;
  }

  String _labelFor(BookingStatus from, BookingStatus to) {
    switch (to) {
      case BookingStatus.accepted:
        return context.tr('requests.action.accept');
      case BookingStatus.inProgress:
        return context.tr('requests.action.start');
      case BookingStatus.completed:
        return context.tr('requests.action.complete');
      case BookingStatus.cancelled:
        return context.tr(
          from == BookingStatus.pending
              ? 'requests.action.decline'
              : 'requests.action.cancel',
        );
      default:
        return context.tr(to.labelKey);
    }
  }

  String _successMessage(BookingStatus from, BookingStatus to) {
    switch (to) {
      case BookingStatus.accepted:
        return context.tr('requests.success.accepted');
      case BookingStatus.inProgress:
        return context.tr('requests.success.started');
      case BookingStatus.completed:
        return context.tr('requests.success.completed');
      case BookingStatus.cancelled:
        return context.tr(
          from == BookingStatus.pending
              ? 'requests.success.declined'
              : 'requests.success.cancelled',
        );
      default:
        return context.tr('requests.success.updated');
    }
  }

  Future<void> _act(Booking booking, BookingStatus to) async {
    final service = context.read<BookingService>();
    if (_acting != null || service.isUpdatingStatus) return;

    final confirmation = _confirmationFor(booking.status, to);
    if (confirmation != null) {
      final confirmed = await showConfirmDialog(
        context,
        title: confirmation.title,
        message: confirmation.message,
        confirmLabel: confirmation.confirmLabel,
        cancelLabel: context.tr('common.back'),
        destructive: true,
      );
      if (!confirmed || !mounted) return;
    }

    final from = booking.status;
    setState(() => _acting = to);
    final ok = await service.updateStatus(booking.id, to);
    if (!mounted) return;
    setState(() => _acting = null);

    if (ok) {
      showAppSnackBar(context, _successMessage(from, to));
      // Keep the lists behind this screen in step with the new status.
      service.loadJobs(status: service.statusFilter);
    } else {
      showAppSnackBar(
        context,
        service.statusError ?? context.tr('requests.error.updateFailed'),
      );
      // The booking may have been cancelled, completed or removed in the
      // meantime (the server answers 404/409/422): re-read it so the screen
      // shows the real status and only the actions that still apply.
      service.loadBooking(widget.bookingId);
      service.loadJobs(status: service.statusFilter);
    }
  }

  @override
  Widget build(BuildContext context) {
    final service = context.watch<BookingService>();
    final selected = service.selected;
    // The service keeps the last booking it loaded; never show another one.
    final booking = selected != null && selected.id == widget.bookingId
        ? selected
        : null;

    final Widget body;
    if (booking == null) {
      if (!_loaded || service.isLoadingDetail) {
        body = const LoadingView();
      } else if (service.detailError != null) {
        body = ErrorRetryView(
          message: service.detailError!,
          onRetry: _load,
          refreshable: true,
        );
      } else {
        body = EmptyStateView(
          icon: Icons.search_off,
          title: context.tr('requests.detail.notFoundTitle'),
          message: context.tr('errors.bookingUnavailable'),
          onRefresh: _load,
        );
      }
    } else {
      // Until the profile has loaded the status is unknown; the server stays
      // the authority and rejects anything not allowed.
      final verification = context
          .watch<ProfileService>()
          .profile
          ?.verificationStatus;
      final verified =
          verification == null || verification == VerificationStatus.approved;
      body = _buildContent(booking, service, verified: verified);
    }

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: Text(
          context.tr('requests.booking.number', {'id': widget.bookingId}),
        ),
      ),
      body: SafeArea(bottom: false, child: body),
    );
  }

  Widget _buildContent(
    Booking booking,
    BookingService service, {
    required bool verified,
  }) {
    // A pro whose account is under (re-)review cannot take on new work.
    final blockedAccept = !verified && booking.status == BookingStatus.pending;
    final actions = [
      for (final a in booking.availableActionsForPro)
        if (verified || a != BookingStatus.accepted) a,
    ];
    final canChat =
        booking.status != BookingStatus.pending &&
        booking.status != BookingStatus.cancelled;
    final busy = service.isUpdatingStatus || _acting != null;
    final bottomInset = MediaQuery.paddingOf(context).bottom;
    final mapsUri = _mapsUri(booking);
    final dateFormat = DateFormat.yMMMd(
      L10n.formatLocaleFor(Localizations.localeOf(context).languageCode),
    ).add_jm();

    return Column(
      children: [
        Expanded(
          child: RefreshIndicator(
            onRefresh: _refresh,
            child: ListView(
              physics: const AlwaysScrollableScrollPhysics(),
              padding: EdgeInsetsDirectional.fromSTEB(
                AppSpacing.page,
                AppSpacing.sm,
                AppSpacing.page,
                AppSpacing.page + (actions.isEmpty ? bottomInset : 0),
              ),
              children: [
                _StatusHeader(
                  title:
                      booking.category?.name ??
                      context.tr('requests.detail.service'),
                  status: booking.status,
                  kind: categoryIconKind(
                    booking.category?.slug ?? '',
                    booking.category?.name ?? '',
                  ),
                ).animate().fadeIn(),
                if (blockedAccept) ...[
                  const SizedBox(height: AppSpacing.lg),
                  _NoticeCard(
                    icon: Icons.info_outline,
                    message: context.tr('requests.detail.blockedNotice'),
                  ),
                ],
                const SizedBox(height: AppSpacing.lg),
                SectionCard(
                  title: context.tr('requests.detail.infoTitle'),
                  child: Column(
                    children: [
                      UiInfoRow(
                        icon: Icons.person_outline,
                        label: context.tr('requests.client'),
                        value:
                            booking.client?.name ??
                            context.tr('requests.detail.clientUnavailable'),
                      ),
                      UiInfoRow(
                        icon: Icons.place_outlined,
                        label: context.tr('requests.detail.address'),
                        value: booking.address.isEmpty
                            ? context.tr('requests.detail.addressMissing')
                            : booking.address,
                      ),
                      if (booking.scheduledAt != null)
                        UiInfoRow(
                          icon: Icons.event_outlined,
                          label: context.tr('requests.detail.scheduled'),
                          value: dateFormat.format(booking.scheduledAt!),
                        ),
                      if (booking.createdAt != null)
                        UiInfoRow(
                          icon: Icons.schedule,
                          label: context.tr('requests.detail.requestedOn'),
                          value: dateFormat.format(booking.createdAt!),
                        ),
                      if (mapsUri != null)
                        Align(
                          alignment: AlignmentDirectional.centerStart,
                          child: TextButton.icon(
                            onPressed: () => openExternal(context, mapsUri),
                            icon: const Icon(Icons.map_outlined),
                            label: Text(context.tr('requests.detail.openMaps')),
                          ),
                        ),
                    ],
                  ),
                ),
                const SizedBox(height: AppSpacing.lg),
                SectionCard(
                  title: context.tr('requests.detail.description'),
                  child: SizedBox(
                    width: double.infinity,
                    child: Text(
                      booking.description.isEmpty
                          ? context.tr('requests.detail.noDescription')
                          : booking.description,
                      style: AppTheme.textStyle(
                        context,
                        fontSize: 14.5,
                        color: booking.description.isEmpty
                            ? AppColors.textSecondary
                            : AppColors.navy,
                        height: 1.45,
                      ),
                    ),
                  ),
                ),
                if (canChat) ...[
                  const SizedBox(height: AppSpacing.xl),
                  PrimaryButton(
                    label: context.tr('requests.detail.messageClient'),
                    outlined: true,
                    icon: Icons.chat_bubble_outline,
                    onPressed: () => Navigator.of(context).push(
                      MaterialPageRoute<void>(
                        builder: (_) => ChatView(
                          bookingId: booking.id,
                          counterpartName:
                              booking.client?.name ??
                              context.tr('requests.client'),
                        ),
                      ),
                    ),
                  ),
                ],
              ],
            ),
          ),
        ),
        if (actions.isNotEmpty)
          Container(
            decoration: const BoxDecoration(
              color: AppColors.white,
              border: Border(top: BorderSide(color: AppColors.border)),
            ),
            child: SafeArea(
              top: false,
              child: Padding(
                padding: const EdgeInsets.all(AppSpacing.lg),
                child: AdaptiveButtonRow(
                  children: [
                    for (final action in actions)
                      PrimaryButton(
                        label: _labelFor(booking.status, action),
                        outlined: action == BookingStatus.cancelled,
                        destructive: action == BookingStatus.cancelled,
                        isLoading: _acting == action,
                        onPressed: busy ? null : () => _act(booking, action),
                      ),
                  ],
                ),
              ),
            ),
          ),
      ],
    );
  }

  Uri? _mapsUri(Booking booking) {
    final lat = booking.lat;
    final lng = booking.lng;
    final String query;
    if (lat != null && lng != null) {
      query = '$lat,$lng';
    } else if (booking.address.isNotEmpty) {
      query = booking.address;
    } else {
      return null;
    }
    return Uri.https('www.google.com', '/maps/search/', {
      'api': '1',
      'query': query,
    });
  }
}

/// Status of the booking at the top of the screen: service name, the status
/// badge and a one-line hint about what comes next.
class _StatusHeader extends StatelessWidget {
  const _StatusHeader({
    required this.title,
    required this.status,
    required this.kind,
  });

  final String title;
  final BookingStatus status;
  final String kind;

  @override
  Widget build(BuildContext context) {
    return UiCard(
      shadow: true,
      padding: const EdgeInsets.all(AppSpacing.lg),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              UiCategoryTile(kind: kind, size: 52),
              const SizedBox(width: AppSpacing.md),
              Expanded(
                child: Text(
                  title,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: AppTheme.textStyle(
                    context,
                    fontSize: 19,
                    fontWeight: FontWeight.w800,
                    color: AppColors.navy,
                    height: 1.25,
                  ),
                ),
              ),
              const SizedBox(width: AppSpacing.sm),
              Flexible(flex: 0, child: StatusBadge(status: status)),
            ],
          ),
          const SizedBox(height: AppSpacing.md),
          Container(
            padding: const EdgeInsets.all(AppSpacing.md),
            decoration: BoxDecoration(
              color: AppColors.blueTint,
              borderRadius: BorderRadius.circular(AppRadius.control),
            ),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Icon(
                  Icons.info_outline,
                  size: 20,
                  color: AppColors.primary,
                ),
                const SizedBox(width: AppSpacing.sm),
                Expanded(
                  child: Text(
                    context.tr(_hintKey),
                    style: AppTheme.textStyle(
                      context,
                      fontSize: 13.5,
                      color: AppColors.navy,
                      height: 1.4,
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  String get _hintKey {
    switch (status) {
      case BookingStatus.pending:
        return 'requests.detail.hint.pending';
      case BookingStatus.accepted:
        return 'requests.detail.hint.accepted';
      case BookingStatus.inProgress:
        return 'requests.detail.hint.inProgress';
      case BookingStatus.completed:
        return 'requests.detail.hint.completed';
      case BookingStatus.cancelled:
        return 'requests.detail.hint.cancelled';
      case BookingStatus.disputed:
        return 'requests.detail.hint.disputed';
    }
  }
}

class _NoticeCard extends StatelessWidget {
  const _NoticeCard({required this.icon, required this.message});

  final IconData icon;
  final String message;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(AppSpacing.md),
      decoration: BoxDecoration(
        color: AppColors.warning.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(AppRadius.card),
        border: Border.all(color: AppColors.warning.withValues(alpha: 0.3)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, color: AppColors.warning, size: 20),
          const SizedBox(width: AppSpacing.sm),
          Expanded(child: Text(message)),
        ],
      ),
    );
  }
}

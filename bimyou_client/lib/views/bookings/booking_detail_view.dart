import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../helper/extension/context_extension.dart';
import '../../helper/money.dart';
import '../../l10n/l10n.dart';
import '../../models/booking.dart';
import '../../shared/ui/ui_kit.dart';
import '../../services/booking_service.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../../utils/components/app_text_field.dart';
import '../../utils/components/primary_button.dart';
import '../../utils/components/section_card.dart';
import '../../utils/components/state_views.dart';
import '../../utils/components/user_avatar.dart';
import '../chat/chat_view.dart';

class BookingDetailView extends StatefulWidget {
  const BookingDetailView({super.key, required this.bookingId});

  final int bookingId;

  @override
  State<BookingDetailView> createState() => _BookingDetailViewState();
}

class _BookingDetailViewState extends State<BookingDetailView> {
  // The backend won't tell us from the booking payload alone whether it's
  // already been paid/reviewed this session (see Booking.canPay/canReview),
  // so once either action succeeds we hide it locally rather than let the
  // user retry into a guaranteed 4xx.
  bool _paidThisSession = false;
  bool _reviewedThisSession = false;

  // True until the first load finishes, so a previous booking's data (the
  // service keeps one `selected`) is never flashed.
  bool _initialising = true;

  // Guards the confirm-dialog -> charge sequence against double taps.
  bool _payFlowActive = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  Future<void> _load() async {
    await context.read<BookingService>().loadBooking(widget.bookingId);
    if (!mounted) return;
    if (_initialising) setState(() => _initialising = false);
  }

  void _showMessage(String message) {
    ScaffoldMessenger.of(
      context,
    ).showSnackBar(SnackBar(content: Text(message)));
  }

  // Guards confirm-dialog / sheet flows (cancel, review, report) against a
  // double tap opening them twice.
  bool _flowActive = false;

  Future<void> _guarded(Future<void> Function() flow) async {
    if (_flowActive) return;
    _flowActive = true;
    try {
      await flow();
    } finally {
      _flowActive = false;
    }
  }

  Future<void> _cancel() => _guarded(_cancelFlow);

  Future<void> _cancelFlow() async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(dialogContext.tr('bookings.cancel.title')),
        content: Text(dialogContext.tr('bookings.cancel.body')),
        actions: [
          TextButton(
            onPressed: () => dialogContext.popOnce(false),
            child: Text(dialogContext.tr('bookings.cancel.keep')),
          ),
          TextButton(
            onPressed: () => dialogContext.popOnce(true),
            style: TextButton.styleFrom(foregroundColor: AppColors.danger),
            child: Text(dialogContext.tr('bookings.action.cancel')),
          ),
        ],
      ),
    );
    if (confirmed != true || !mounted) return;

    final service = context.read<BookingService>();
    final ok = await service.cancel(widget.bookingId);
    if (!mounted) return;

    if (ok) {
      _showMessage(context.tr('bookings.msg.cancelled'));
    } else if (service.cancelError != null) {
      _showMessage(service.cancelError!);
    }
  }

  Future<void> _pay(Booking booking) async {
    if (_payFlowActive) return;
    _payFlowActive = true;
    try {
      final proName = booking.tradesperson?.name ?? '';
      final amount = booking.amount;
      final String confirmKey;
      if (amount == null) {
        confirmKey = proName.isEmpty
            ? 'bookings.pay.confirm_plain'
            : 'bookings.pay.confirm_pro';
      } else {
        confirmKey = proName.isEmpty
            ? 'bookings.pay.confirm_amount'
            : 'bookings.pay.confirm_amount_pro';
      }
      final what = context.tr(confirmKey, {
        'name': proName,
        'amount': amount == null ? '' : isolateLtr(Money.format(amount)),
      });
      final confirmed = await showDialog<bool>(
        context: context,
        builder: (dialogContext) => AlertDialog(
          title: Text(dialogContext.tr('bookings.pay.title')),
          content: Text(what),
          actions: [
            TextButton(
              onPressed: () => dialogContext.popOnce(false),
              child: Text(dialogContext.tr('bookings.pay.not_now')),
            ),
            TextButton(
              onPressed: () => dialogContext.popOnce(true),
              child: Text(dialogContext.tr('bookings.action.pay')),
            ),
          ],
        ),
      );
      if (confirmed != true || !mounted) return;

      final service = context.read<BookingService>();
      final payment = await service.pay(widget.bookingId);
      if (!mounted) return;

      if (payment != null && payment.status.toLowerCase() == 'failed') {
        _showMessage(context.tr('bookings.msg.pay_failed'));
      } else if (payment != null) {
        setState(() => _paidThisSession = true);
        await showDialog<void>(
          context: context,
          builder: (dialogContext) => AlertDialog(
            title: Text(dialogContext.tr('bookings.pay.received_title')),
            content: Text(
              dialogContext.tr('bookings.pay.received_body', {
                'amount': isolateLtr(Money.format(payment.amount)),
                'ref': bookingRef(widget.bookingId),
              }),
            ),
            actions: [
              TextButton(
                onPressed: () => dialogContext.popOnce(),
                child: Text(dialogContext.tr('common.done')),
              ),
            ],
          ),
        );
      } else if (service.payError != null) {
        _showMessage(service.payError!);
      } else {
        _showMessage(context.tr('bookings.msg.pay_unconfirmed'));
      }
    } finally {
      _payFlowActive = false;
    }
  }

  Future<void> _review() => _guarded(_reviewFlow);

  Future<void> _reviewFlow() async {
    final result = await showModalBottomSheet<({int rating, String? comment})>(
      context: context,
      isScrollControlled: true,
      useSafeArea: true,
      builder: (sheetContext) => const _ReviewSheet(),
    );
    if (result == null || !mounted) return;

    final service = context.read<BookingService>();
    final review = await service.review(
      widget.bookingId,
      rating: result.rating,
      comment: result.comment,
    );
    if (!mounted) return;

    if (review != null) {
      setState(() => _reviewedThisSession = true);
      _showMessage(context.tr('bookings.msg.reviewed'));
    } else if (service.reviewError != null) {
      _showMessage(service.reviewError!);
    }
  }

  Future<void> _dispute() => _guarded(_disputeFlow);

  Future<void> _disputeFlow() async {
    final reason = await showDialog<String>(
      context: context,
      builder: (dialogContext) => const _DisputeDialog(),
    );
    if (reason == null || reason.isEmpty || !mounted) return;

    final service = context.read<BookingService>();
    final dispute = await service.dispute(widget.bookingId, reason: reason);
    if (!mounted) return;

    if (dispute != null) {
      _showMessage(context.tr('bookings.msg.reported'));
    } else if (service.disputeError != null) {
      _showMessage(service.disputeError!);
    }
  }

  void _openChat(Booking booking) {
    final name = booking.tradesperson?.name ?? '';
    context.toPage<void>(
      ChatView(
        bookingId: booking.id,
        counterpartName: name.isEmpty ? context.tr('bookings.your_pro') : name,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final service = context.watch<BookingService>();
    final selected = service.selected;
    final booking = (selected != null && selected.id == widget.bookingId)
        ? selected
        : null;

    final Widget body;
    if (booking == null) {
      if (_initialising || service.isLoadingDetail) {
        body = const LoadingView();
      } else if (service.detailError != null) {
        body = RefreshIndicator(
          onRefresh: _load,
          child: ErrorRetryView(message: service.detailError!, onRetry: _load),
        );
      } else {
        body = RefreshIndicator(
          onRefresh: _load,
          child: EmptyStateView(
            message: context.tr('bookings.detail.not_found'),
          ),
        );
      }
    } else {
      body = RefreshIndicator(
        onRefresh: _load,
        child: _buildContent(context, service, booking),
      );
    }

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: Text(
          context.tr('bookings.detail.title', {
            'ref': bookingRef(widget.bookingId),
          }),
        ),
      ),
      body: SafeArea(child: body),
    );
  }

  Widget _buildContent(
    BuildContext context,
    BookingService service,
    Booking booking,
  ) {
    final status = booking.status;
    final proName = booking.tradesperson?.name ?? '';
    final hasPro = proName.isNotEmpty;
    final scheduled = booking.scheduledAt;
    final created = booking.createdAt;
    final amount = booking.amount;
    final categoryName = booking.category?.name;
    final canChat =
        status != BookingStatus.pending && status != BookingStatus.cancelled;
    final canReport =
        status == BookingStatus.accepted ||
        status == BookingStatus.inProgress ||
        status == BookingStatus.completed;

    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.all(AppSpacing.page),
      children: [
        _StatusHeader(status: status),
        const SizedBox(height: AppSpacing.lg),
        SectionCard(
          child: Row(
            children: [
              if (hasPro)
                UserAvatar(name: proName, radius: 24)
              else
                const _RoundIcon(icon: Icons.hourglass_empty_rounded),
              const SizedBox(width: AppSpacing.md),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      hasPro ? proName : context.tr('bookings.list.waiting'),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: AppTheme.textStyle(
                        context,
                        fontSize: 16,
                        fontWeight: FontWeight.w700,
                        color: hasPro
                            ? AppColors.navy
                            : AppColors.textSecondary,
                      ),
                    ),
                    if (hasPro)
                      Text(
                        context.tr('bookings.your_pro'),
                        style: AppTheme.textStyle(
                          context,
                          fontSize: 12,
                          color: AppColors.textSecondary,
                        ),
                      ),
                  ],
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: AppSpacing.lg),
        SectionCard(
          title: context.tr('bookings.detail.info'),
          child: Column(
            children: [
              if (categoryName != null && categoryName.isNotEmpty)
                UiInfoRow(
                  icon: Icons.handyman_outlined,
                  label: context.tr('booking.form.service'),
                  value: categoryName,
                ),
              UiInfoRow(
                icon: Icons.notes_outlined,
                label: context.tr('bookings.detail.description'),
                value: booking.description,
              ),
              UiInfoRow(
                icon: Icons.location_on_outlined,
                label: context.tr('bookings.detail.address'),
                value: booking.address,
              ),
              if (scheduled != null)
                UiInfoRow(
                  icon: Icons.event_outlined,
                  label: context.tr('bookings.detail.scheduled'),
                  value: formatBookingDate(scheduled),
                ),
              if (created != null)
                UiInfoRow(
                  icon: Icons.schedule_outlined,
                  label: context.tr('bookings.detail.requested'),
                  value: formatBookingDate(created),
                  last: amount == null,
                ),
              if (amount != null)
                UiInfoRow(
                  icon: Icons.payments_outlined,
                  label: context.tr('bookings.detail.amount'),
                  value: Money.format(amount),
                  emphasis: true,
                  last: true,
                ),
            ],
          ),
        ),
        if (_paidThisSession || booking.isPaid == true) ...[
          const SizedBox(height: AppSpacing.lg),
          _Notice(
            icon: Icons.check_circle_outline,
            color: AppColors.success,
            text: context.tr('bookings.detail.paid_notice'),
          ),
        ],
        const SizedBox(height: AppSpacing.xl),
        if (booking.canPay && !_paidThisSession) ...[
          PrimaryButton(
            label: context.tr('bookings.action.pay'),
            icon: Icons.lock_outline_rounded,
            isLoading: service.isPaying,
            onPressed: () => _pay(booking),
          ),
          const SizedBox(height: AppSpacing.md),
        ],
        if (booking.canReview && !_reviewedThisSession) ...[
          PrimaryButton(
            label: context.tr('bookings.action.review'),
            icon: Icons.star_outline_rounded,
            outlined: true,
            isLoading: service.isReviewing,
            onPressed: _review,
          ),
          const SizedBox(height: AppSpacing.md),
        ],
        if (canChat) ...[
          PrimaryButton(
            label: context.tr('bookings.action.message'),
            icon: Icons.chat_bubble_outline,
            outlined: true,
            onPressed: () => _openChat(booking),
          ),
          const SizedBox(height: AppSpacing.md),
        ],
        if (booking.canCancel) ...[
          PrimaryButton(
            label: context.tr('bookings.action.cancel'),
            outlined: true,
            destructive: true,
            isLoading: service.isCancelling,
            onPressed: _cancel,
          ),
          const SizedBox(height: AppSpacing.md),
        ],
        if (canReport)
          TextButton(
            onPressed: service.isDisputing ? null : _dispute,
            style: TextButton.styleFrom(foregroundColor: AppColors.danger),
            child: service.isDisputing
                ? SizedBox(
                    height: 20,
                    width: 20,
                    child: CircularProgressIndicator(
                      strokeWidth: 2.4,
                      color: AppColors.danger,
                      semanticsLabel: context.tr('common.loading'),
                    ),
                  )
                : Text(context.tr('bookings.action.report')),
          ),
      ],
    );
  }
}

Color _statusColor(BookingStatus status) {
  switch (status) {
    case BookingStatus.pending:
      return AppColors.warning;
    case BookingStatus.accepted:
    case BookingStatus.inProgress:
      return AppColors.primary;
    case BookingStatus.completed:
      return AppColors.success;
    case BookingStatus.cancelled:
    case BookingStatus.disputed:
      return AppColors.danger;
  }
}

IconData _statusIcon(BookingStatus status) {
  switch (status) {
    case BookingStatus.pending:
      return Icons.hourglass_top_rounded;
    case BookingStatus.accepted:
      return Icons.thumb_up_alt_outlined;
    case BookingStatus.inProgress:
      return Icons.construction_rounded;
    case BookingStatus.completed:
      return Icons.check_circle_outline_rounded;
    case BookingStatus.cancelled:
      return Icons.cancel_outlined;
    case BookingStatus.disputed:
      return Icons.report_problem_outlined;
  }
}

/// Coloured card at the top of the detail: status icon, label, a one-line
/// explanation and (for the normal flow) a four-step timeline.
class _StatusHeader extends StatelessWidget {
  const _StatusHeader({required this.status});

  final BookingStatus status;

  @override
  Widget build(BuildContext context) {
    final color = _statusColor(status);
    return Container(
      padding: const EdgeInsets.all(AppSpacing.lg),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(AppRadius.card),
        border: Border.all(color: color.withValues(alpha: 0.30)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                height: 44,
                width: 44,
                decoration: BoxDecoration(color: color, shape: BoxShape.circle),
                child: Icon(
                  _statusIcon(status),
                  color: AppColors.white,
                  size: 24,
                ),
              ),
              const SizedBox(width: AppSpacing.md),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      context.tr(status.labelKey),
                      style: AppTheme.textStyle(
                        context,
                        fontSize: 18,
                        fontWeight: FontWeight.w700,
                        color: color,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      context.tr(status.descriptionKey),
                      style: AppTheme.textStyle(
                        context,
                        fontSize: 13,
                        color: AppColors.navy,
                        height: 1.4,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          if (_StatusTimeline.steps.contains(status)) ...[
            const SizedBox(height: AppSpacing.lg),
            _StatusTimeline(status: status, color: color),
          ],
        ],
      ),
    );
  }
}

/// Pending -> Accepted -> In progress -> Completed. Not shown for cancelled or
/// disputed bookings (the header text explains those).
class _StatusTimeline extends StatelessWidget {
  const _StatusTimeline({required this.status, required this.color});

  static const List<BookingStatus> steps = [
    BookingStatus.pending,
    BookingStatus.accepted,
    BookingStatus.inProgress,
    BookingStatus.completed,
  ];

  final BookingStatus status;
  final Color color;

  @override
  Widget build(BuildContext context) {
    final current = steps.indexOf(status);
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        for (var i = 0; i < steps.length; i++)
          Expanded(
            child: _TimelineStep(
              label: context.tr(steps[i].labelKey),
              color: color,
              reached: i <= current,
              isCurrent: i == current,
              lineBefore: i == 0 ? null : i <= current,
              lineAfter: i == steps.length - 1 ? null : i < current,
            ),
          ),
      ],
    );
  }
}

class _TimelineStep extends StatelessWidget {
  const _TimelineStep({
    required this.label,
    required this.color,
    required this.reached,
    required this.isCurrent,
    required this.lineBefore,
    required this.lineAfter,
  });

  final String label;
  final Color color;
  final bool reached;
  final bool isCurrent;

  /// null = no line on that side; otherwise whether the line is "done".
  final bool? lineBefore;
  final bool? lineAfter;

  Widget _line(bool? done) {
    return Expanded(
      child: Container(
        height: 2,
        color: done == null
            ? Colors.transparent
            : (done ? color : AppColors.border),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Row(
          children: [
            _line(lineBefore),
            // Fixed-height slot: the larger current dot must not shift the
            // line of its row against the other steps.
            SizedBox(
              height: 18,
              child: Center(
                child: Container(
                  height: isCurrent ? 18 : 14,
                  width: isCurrent ? 18 : 14,
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    color: reached ? color : AppColors.white,
                    border: Border.all(
                      color: reached ? color : AppColors.border,
                      width: 2,
                    ),
                  ),
                  child: reached
                      ? Icon(
                          Icons.check,
                          size: isCurrent ? 11 : 9,
                          color: AppColors.white,
                        )
                      : null,
                ),
              ),
            ),
            _line(lineAfter),
          ],
        ),
        const SizedBox(height: AppSpacing.sm),
        Text(
          label,
          textAlign: TextAlign.center,
          maxLines: 2,
          overflow: TextOverflow.ellipsis,
          style: AppTheme.textStyle(
            context,
            fontSize: 11,
            fontWeight: isCurrent ? FontWeight.w700 : FontWeight.w400,
            color: reached ? AppColors.navy : AppColors.textSecondary,
          ),
        ),
      ],
    );
  }
}

class _RoundIcon extends StatelessWidget {
  const _RoundIcon({required this.icon});

  final IconData icon;

  @override
  Widget build(BuildContext context) {
    return Container(
      height: 48,
      width: 48,
      decoration: const BoxDecoration(
        color: AppColors.goldSoft,
        shape: BoxShape.circle,
      ),
      child: Icon(icon, color: AppColors.gold, size: 24),
    );
  }
}

class _Notice extends StatelessWidget {
  const _Notice({required this.icon, required this.color, required this.text});

  final IconData icon;
  final Color color;
  final String text;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(AppSpacing.md),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(AppRadius.control),
        border: Border.all(color: color.withValues(alpha: 0.3)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(icon, color: color, size: 20),
          const SizedBox(width: AppSpacing.md),
          Expanded(
            child: Text(text, style: AppTheme.textStyle(context, color: color)),
          ),
        ],
      ),
    );
  }
}

class _ReviewSheet extends StatefulWidget {
  const _ReviewSheet();

  @override
  State<_ReviewSheet> createState() => _ReviewSheetState();
}

class _ReviewSheetState extends State<_ReviewSheet> {
  int _rating = 5;
  final _commentController = TextEditingController();

  @override
  void dispose() {
    _commentController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return SingleChildScrollView(
      keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
      padding: EdgeInsetsDirectional.only(
        start: AppSpacing.page,
        end: AppSpacing.page,
        top: AppSpacing.sm,
        bottom: MediaQuery.viewInsetsOf(context).bottom + AppSpacing.page,
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(
            context.tr('bookings.review.title'),
            textAlign: TextAlign.center,
            style: AppTheme.textStyle(
              context,
              fontSize: 18,
              fontWeight: FontWeight.w700,
              color: AppColors.navy,
            ),
          ),
          const SizedBox(height: AppSpacing.md),
          Wrap(
            alignment: WrapAlignment.center,
            children: List.generate(
              5,
              (i) => IconButton(
                tooltip: context.tr('bookings.review.star', {'n': i + 1}),
                onPressed: () => setState(() => _rating = i + 1),
                icon: Icon(
                  i < _rating ? Icons.star_rounded : Icons.star_border_rounded,
                  color: AppColors.gold,
                  size: 36,
                ),
              ),
            ),
          ),
          const SizedBox(height: AppSpacing.sm),
          AppTextField(
            label: context.tr('bookings.review.comment'),
            controller: _commentController,
            minLines: 3,
            maxLines: 5,
            keyboardType: TextInputType.multiline,
            textCapitalization: TextCapitalization.sentences,
          ),
          const SizedBox(height: AppSpacing.lg),
          PrimaryButton(
            label: context.tr('bookings.review.submit'),
            onPressed: () {
              final comment = _commentController.text.trim();
              context.popOnce((
                rating: _rating,
                comment: comment.isEmpty ? null : comment,
              ));
            },
          ),
        ],
      ),
    );
  }
}

class _DisputeDialog extends StatefulWidget {
  const _DisputeDialog();

  @override
  State<_DisputeDialog> createState() => _DisputeDialogState();
}

class _DisputeDialogState extends State<_DisputeDialog> {
  final _reasonController = TextEditingController();

  @override
  void dispose() {
    _reasonController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      scrollable: true,
      title: Text(context.tr('bookings.action.report')),
      content: AppTextField(
        label: context.tr('bookings.dispute.hint'),
        controller: _reasonController,
        autofocus: true,
        minLines: 3,
        maxLines: 5,
        keyboardType: TextInputType.multiline,
        textCapitalization: TextCapitalization.sentences,
      ),
      actions: [
        TextButton(
          onPressed: () => context.popOnce(),
          child: Text(context.tr('common.cancel')),
        ),
        ValueListenableBuilder<TextEditingValue>(
          valueListenable: _reasonController,
          builder: (context, value, _) => TextButton(
            onPressed: value.text.trim().isEmpty
                ? null
                : () => context.popOnce(value.text.trim()),
            child: Text(context.tr('common.send')),
          ),
        ),
      ],
    );
  }
}

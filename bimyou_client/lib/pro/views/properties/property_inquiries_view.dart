import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../../shared/chat/chat_inbox_view.dart';
import '../../helper/external_links.dart';
import '../../helper/property_format.dart';
import '../../l10n/l10n.dart';
import '../../models/property.dart';
import '../../services/property_service.dart';
import '../../themes/colors.dart';
import '../../../shared/ui/ui_kit.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../../utils/components/app_snack.dart';
import '../../utils/components/primary_button.dart';
import '../../utils/components/state_views.dart';

/// Messages and visit requests received on the pro's listings, newest first.
/// The sender's phone and email can be opened in one tap; a request can be
/// marked as read.
class PropertyInquiriesView extends StatefulWidget {
  const PropertyInquiriesView({super.key});

  @override
  State<PropertyInquiriesView> createState() => _PropertyInquiriesViewState();
}

class _PropertyInquiriesViewState extends State<PropertyInquiriesView> {
  static const List<String?> _filters = [
    null,
    'new',
    'read',
    'accepted',
    'declined',
  ];

  final _scrollController = ScrollController();
  bool _started = false;

  @override
  void initState() {
    super.initState();
    _scrollController.addListener(_onScroll);
    WidgetsBinding.instance.addPostFrameCallback((_) async {
      if (!mounted) return;
      await context.read<PropertyInquiryService>().load();
      if (!mounted) return;
      setState(() => _started = true);
    });
  }

  @override
  void dispose() {
    _scrollController.removeListener(_onScroll);
    _scrollController.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (!_scrollController.hasClients) return;
    final position = _scrollController.position;
    if (position.pixels >= position.maxScrollExtent - 400) {
      context.read<PropertyInquiryService>().loadMore();
    }
  }

  Future<void> _refresh() {
    final service = context.read<PropertyInquiryService>();
    return service.load(status: service.statusFilter);
  }

  Future<void> _markRead(PropertyInquiry inquiry) async {
    final service = context.read<PropertyInquiryService>();
    final ok = await service.markRead(inquiry);
    if (!mounted) return;
    if (!ok) {
      showAppSnackBar(
        context,
        service.markError ?? context.tr('properties.inquiries.markFailed'),
      );
    }
  }

  /// Asks for an optional note, then accepts or declines a visit request.
  Future<void> _respond(PropertyInquiry inquiry, bool accept) async {
    final service = context.read<PropertyInquiryService>();
    if (service.respondingId != null) return;
    final controller = TextEditingController();
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(
          dialogContext.tr(
            accept
                ? 'properties.inquiries.acceptTitle'
                : 'properties.inquiries.declineTitle',
          ),
        ),
        content: TextField(
          controller: controller,
          maxLines: 3,
          maxLength: 500,
          decoration: InputDecoration(
            hintText: dialogContext.tr('properties.inquiries.noteHint'),
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(false),
            child: Text(dialogContext.tr('common.cancel')),
          ),
          TextButton(
            onPressed: () => Navigator.of(dialogContext).pop(true),
            child: Text(
              dialogContext.tr(
                accept
                    ? 'properties.inquiries.accept'
                    : 'properties.inquiries.decline',
              ),
            ),
          ),
        ],
      ),
    );
    final note = controller.text;
    if (confirmed != true || !mounted) return;
    final ok = await service.respond(inquiry, accept: accept, note: note);
    if (!mounted) return;
    showAppSnackBar(
      context,
      ok
          ? context.tr('properties.inquiries.respondDone')
          : (service.respondError ??
                context.tr('properties.inquiries.respondFailed')),
    );
  }

  @override
  Widget build(BuildContext context) {
    final service = context.watch<PropertyInquiryService>();
    final items = service.items;

    final Widget body;
    if ((!_started || service.isLoading) && items.isEmpty) {
      body = const LoadingView();
    } else if (service.error != null && items.isEmpty) {
      body = ErrorRetryView(
        message: service.error!,
        onRetry: _refresh,
        refreshable: true,
      );
    } else if (items.isEmpty) {
      body = EmptyStateView(
        icon: Icons.mark_email_unread_outlined,
        title: context.tr('properties.inquiries.empty.title'),
        message: context.tr('properties.inquiries.empty.message'),
        onRefresh: _refresh,
      );
    } else {
      body = RefreshIndicator(
        onRefresh: _refresh,
        child: ListView.separated(
          controller: _scrollController,
          physics: const AlwaysScrollableScrollPhysics(),
          padding: EdgeInsets.fromLTRB(
            AppSpacing.page,
            AppSpacing.md,
            AppSpacing.page,
            AppSpacing.page + MediaQuery.paddingOf(context).bottom,
          ),
          itemCount: items.length + (service.hasMore ? 1 : 0),
          separatorBuilder: (_, _) => const SizedBox(height: AppSpacing.md),
          itemBuilder: (context, i) {
            if (i >= items.length) {
              return const Padding(
                padding: EdgeInsets.all(AppSpacing.lg),
                child: LoadingView(),
              );
            }
            final inquiry = items[i];
            return _InquiryCard(
              inquiry: inquiry,
              marking: service.markingId == inquiry.id,
              responding: service.respondingId == inquiry.id,
              onMarkRead: () => _markRead(inquiry),
              onAccept: () => _respond(inquiry, true),
              onDecline: () => _respond(inquiry, false),
            );
          },
        ),
      );
    }

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(title: Text(context.tr('properties.inquiries.title'))),
      body: SafeArea(
        bottom: false,
        child: Column(
          children: [
            UiFilterChips(
              labels: [
                for (final status in _filters)
                  context.tr('properties.inquiries.filter.${status ?? 'all'}'),
              ],
              selectedIndex: _filters.contains(service.statusFilter)
                  ? _filters.indexOf(service.statusFilter)
                  : 0,
              onSelected: (index) => context
                  .read<PropertyInquiryService>()
                  .load(status: _filters[index]),
            ),
            if (service.isLoading && items.isNotEmpty)
              const LinearProgressIndicator(minHeight: 2),
            Expanded(child: body),
          ],
        ),
      ),
    );
  }
}

class _InquiryCard extends StatelessWidget {
  const _InquiryCard({
    required this.inquiry,
    required this.marking,
    required this.responding,
    required this.onMarkRead,
    required this.onAccept,
    required this.onDecline,
  });

  final PropertyInquiry inquiry;
  final bool marking;
  final bool responding;
  final VoidCallback onMarkRead;
  final VoidCallback onAccept;
  final VoidCallback onDecline;

  @override
  Widget build(BuildContext context) {
    final i = inquiry;
    final title = i.propertyTitle;
    final email = i.email;
    final phone = i.phone;
    final preferred = i.preferredAt;
    final created = i.createdAt;
    final accent = i.isVisit ? AppColors.success : AppColors.primary;

    return UiCard(
      shadow: true,
      padding: const EdgeInsets.all(AppSpacing.md),
      borderColor: i.isNew
          ? AppColors.primary.withValues(alpha: 0.35)
          : AppColors.border,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              UiIconBadge(
                icon: i.isVisit
                    ? Icons.event_available_outlined
                    : Icons.mail_outline,
                color: accent,
                background: accent.withValues(alpha: 0.12),
                size: 44,
              ),
              const SizedBox(width: AppSpacing.md),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      i.name,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: AppTheme.textStyle(
                        context,
                        fontSize: 16,
                        fontWeight: FontWeight.w800,
                        color: AppColors.navy,
                      ),
                    ),
                    Text(
                      context.tr(
                        i.isVisit
                            ? 'properties.inquiries.type.visit'
                            : 'properties.inquiries.type.message',
                      ),
                      style: AppTheme.textStyle(
                        context,
                        fontSize: 13,
                        fontWeight: FontWeight.w700,
                        color: accent,
                      ),
                    ),
                  ],
                ),
              ),
              if (i.isNew)
                UiStatusPill(
                  label: context.tr('properties.inquiries.new'),
                  color: AppColors.gold,
                ),
            ],
          ),
          if (title != null && title.isNotEmpty) ...[
            const SizedBox(height: AppSpacing.sm),
            UiMeta(
              icon: Icons.home_work_outlined,
              text: context.tr('properties.inquiries.about', {'title': uiBidi(title)}),
            ),
          ],
          const SizedBox(height: AppSpacing.sm),
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(AppSpacing.md),
            decoration: BoxDecoration(
              color: AppColors.background,
              borderRadius: BorderRadius.circular(AppRadius.control),
            ),
            child: Text(
              uiBidi(i.message),
              style: AppTheme.textStyle(
                context,
                fontSize: 14,
                color: AppColors.navy,
                height: 1.45,
              ),
            ),
          ),
          if (i.isVisit && preferred != null) ...[
            const SizedBox(height: AppSpacing.sm),
            Row(
              children: [
                const Icon(Icons.schedule, size: 18, color: AppColors.primary),
                const SizedBox(width: 6),
                Expanded(
                  child: Text(
                    context.tr('properties.inquiries.preferredAt', {
                      'date': PropertyFormat.dateTime(context, preferred),
                    }),
                    style: AppTheme.textStyle(
                      context,
                      fontSize: 13.5,
                      fontWeight: FontWeight.w700,
                      color: AppColors.primary,
                    ),
                  ),
                ),
              ],
            ),
          ],
          if (created != null) ...[
            const SizedBox(height: AppSpacing.xs),
            Text(
              context.tr('properties.inquiries.receivedAt', {
                'date': PropertyFormat.dateTime(context, created),
              }),
              style: const TextStyle(
                color: AppColors.textSecondary,
                fontSize: 12,
              ),
            ),
          ],
          if (i.isAnswered) ...[
            const SizedBox(height: AppSpacing.sm),
            Text(
              context.tr(
                i.status == 'accepted'
                    ? 'properties.inquiries.answered.accepted'
                    : 'properties.inquiries.answered.declined',
              ),
              style: TextStyle(
                color: i.status == 'accepted'
                    ? AppColors.success
                    : AppColors.danger,
                fontWeight: FontWeight.w700,
              ),
            ),
            if (i.responseNote != null && i.responseNote!.trim().isNotEmpty)
              Text(
                i.responseNote!,
                style: const TextStyle(
                  color: AppColors.textSecondary,
                  fontSize: 13,
                ),
              ),
          ],
          if (i.isVisit && !i.isAnswered) ...[
            const SizedBox(height: AppSpacing.md),
            Row(
              children: [
                Expanded(
                  child: PrimaryButton(
                    label: context.tr('properties.inquiries.accept'),
                    icon: Icons.event_available_outlined,
                    isLoading: responding,
                    onPressed: responding ? null : onAccept,
                  ),
                ),
                const SizedBox(width: AppSpacing.sm),
                Expanded(
                  child: PrimaryButton(
                    label: context.tr('properties.inquiries.decline'),
                    icon: Icons.event_busy_outlined,
                    outlined: true,
                    onPressed: responding ? null : onDecline,
                  ),
                ),
              ],
            ),
          ],
          if ((phone != null && phone.isNotEmpty) ||
              (email != null && email.isNotEmpty) ||
              i.userId != null ||
              i.isNew) ...[
            const SizedBox(height: AppSpacing.md),
            Wrap(
              spacing: AppSpacing.sm,
              runSpacing: AppSpacing.sm,
              children: [
                if (phone != null && phone.isNotEmpty)
                  OutlinedButton.icon(
                    onPressed: () => openExternal(
                      context,
                      Uri(scheme: 'tel', path: phone.replaceAll(' ', '')),
                    ),
                    icon: const Icon(Icons.phone_outlined, size: 18),
                    label: Text(context.tr('properties.inquiries.call')),
                    style: OutlinedButton.styleFrom(
                      minimumSize: const Size(0, 44),
                    ),
                  ),
                if (i.userId != null)
                  OutlinedButton.icon(
                    onPressed: () => ChatLauncher.open(
                      context,
                      userId: i.userId!,
                      contextType: 'property',
                      contextId: i.propertyId,
                    ),
                    icon: const Icon(Icons.chat_bubble_outline, size: 18),
                    label: Text(context.tr('properties.inquiries.chat')),
                    style: OutlinedButton.styleFrom(
                      minimumSize: const Size(0, 44),
                    ),
                  ),
                if (email != null && email.isNotEmpty)
                  OutlinedButton.icon(
                    onPressed: () =>
                        openExternal(context, Uri(scheme: 'mailto', path: email)),
                    icon: const Icon(Icons.mail_outline, size: 18),
                    label: Text(context.tr('properties.inquiries.email')),
                    style: OutlinedButton.styleFrom(
                      minimumSize: const Size(0, 44),
                    ),
                  ),
                if (i.isNew)
                  SizedBox(
                    child: PrimaryButton(
                      label: context.tr('properties.inquiries.markRead'),
                      icon: Icons.done_all,
                      text: true,
                      isLoading: marking,
                      onPressed: onMarkRead,
                    ),
                  ),
              ],
            ),
          ],
        ],
      ),
    );
  }
}

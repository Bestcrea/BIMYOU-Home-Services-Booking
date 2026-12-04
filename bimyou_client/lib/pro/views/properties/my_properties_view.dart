import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../helper/property_format.dart';
import '../../l10n/l10n.dart';
import '../../models/property.dart';
import '../../services/property_service.dart';
import '../../themes/colors.dart';
import '../../../shared/ui/ui_kit.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../../utils/components/app_snack.dart';
import '../../utils/components/confirm_dialog.dart';
import '../../utils/components/state_views.dart';
import 'property_form_view.dart';

/// The pro's own real-estate listings with their review status, a status
/// filter, and per-listing actions: edit, archive (sold / rented / offline),
/// reopen and delete.
class MyPropertiesView extends StatefulWidget {
  const MyPropertiesView({super.key});

  @override
  State<MyPropertiesView> createState() => _MyPropertiesViewState();
}

class _MyPropertiesViewState extends State<MyPropertiesView> {
  static const List<String?> _filters = [
    null,
    PropertyKinds.pending,
    PropertyKinds.published,
    PropertyKinds.rejected,
    PropertyKinds.sold,
    PropertyKinds.rented,
    PropertyKinds.archived,
  ];

  final _scrollController = ScrollController();
  bool _started = false;

  @override
  void initState() {
    super.initState();
    _scrollController.addListener(_onScroll);
    WidgetsBinding.instance.addPostFrameCallback((_) async {
      if (!mounted) return;
      await context.read<PropertyService>().load();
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
      context.read<PropertyService>().loadMore();
    }
  }

  Future<void> _refresh() {
    final service = context.read<PropertyService>();
    return service.load(status: service.statusFilter);
  }

  void _openForm([Property? existing]) {
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => PropertyFormView(existing: existing),
      ),
    );
  }

  Future<void> _archive(Property property) async {
    final service = context.read<PropertyService>();
    if (service.isActing) return;
    final confirmed = await showConfirmDialog(
      context,
      title: context.tr('properties.archive.title'),
      message: context.tr('properties.archive.message', {
        'title': property.title,
      }),
      confirmLabel: context.tr('properties.action.archive'),
    );
    if (!confirmed || !mounted) return;
    final ok = await service.archive(property);
    if (!mounted) return;
    showAppSnackBar(
      context,
      ok
          ? context.tr('properties.archive.done')
          : (service.actionError ?? context.tr('properties.action.failed')),
    );
  }

  /// Marks a published listing as sold or rented; it leaves the public site.
  Future<void> _close(Property property, String status) async {
    final service = context.read<PropertyService>();
    if (service.isActing) return;
    final confirmed = await showConfirmDialog(
      context,
      title: context.tr('properties.close.title.$status'),
      message: context.tr('properties.close.message', {
        'title': property.title,
      }),
      confirmLabel: context.tr('properties.action.$status'),
    );
    if (!confirmed || !mounted) return;
    final ok = await service.close(property, status);
    if (!mounted) return;
    showAppSnackBar(
      context,
      ok
          ? context.tr('properties.close.done.$status')
          : (service.actionError ?? context.tr('properties.action.failed')),
    );
  }

  Future<void> _reopen(Property property) async {
    final service = context.read<PropertyService>();
    if (service.isActing) return;
    final confirmed = await showConfirmDialog(
      context,
      title: context.tr('properties.reopen.title'),
      message: context.tr('properties.reopen.message'),
      confirmLabel: context.tr('properties.action.reopen'),
    );
    if (!confirmed || !mounted) return;
    final ok = await service.reopen(property);
    if (!mounted) return;
    showAppSnackBar(
      context,
      ok
          ? context.tr('properties.reopen.done')
          : (service.actionError ?? context.tr('properties.action.failed')),
    );
  }

  Future<void> _delete(Property property) async {
    final service = context.read<PropertyService>();
    if (service.isActing) return;
    final confirmed = await showConfirmDialog(
      context,
      title: context.tr('properties.delete.title'),
      message: context.tr('properties.delete.message', {
        'title': property.title,
      }),
      confirmLabel: context.tr('common.delete'),
      destructive: true,
    );
    if (!confirmed || !mounted) return;
    final ok = await service.delete(property);
    if (!mounted) return;
    showAppSnackBar(
      context,
      ok
          ? context.tr('properties.delete.done')
          : (service.actionError ?? context.tr('properties.action.failed')),
    );
  }

  String _filterLabel(BuildContext context, String? status) {
    return status == null
        ? context.tr('properties.filter.all')
        : context.tr('properties.status.$status');
  }

  @override
  Widget build(BuildContext context) {
    final service = context.watch<PropertyService>();
    final items = service.items;
    final busy = service.isActing;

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
      final filtered = service.statusFilter != null;
      body = EmptyStateView(
        icon: Icons.real_estate_agent_outlined,
        title: filtered ? null : context.tr('properties.list.empty.title'),
        message: filtered
            ? context.tr('properties.list.emptyFiltered')
            : context.tr('properties.list.empty.message'),
        onRefresh: _refresh,
        action: filtered
            ? null
            : ElevatedButton(
                onPressed: _openForm,
                style: ElevatedButton.styleFrom(
                  minimumSize: const Size(160, AppSpacing.buttonHeight),
                ),
                child: Text(context.tr('properties.list.add')),
              ),
      );
    } else {
      body = RefreshIndicator(
        onRefresh: _refresh,
        child: ListView.separated(
          controller: _scrollController,
          physics: const AlwaysScrollableScrollPhysics(),
          padding: EdgeInsetsDirectional.fromSTEB(
            AppSpacing.page,
            AppSpacing.md,
            AppSpacing.page,
            AppSpacing.page + 72 + MediaQuery.paddingOf(context).bottom,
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
            final property = items[i];
            return _ListingCard(
              property: property,
              busy: busy,
              onOpen: () => _openForm(property),
              onArchive: () => _archive(property),
              onClose: (status) => _close(property, status),
              onReopen: () => _reopen(property),
              onDelete: () => _delete(property),
            );
          },
        ),
      );
    }

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(title: Text(context.tr('properties.list.title'))),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _openForm,
        backgroundColor: AppColors.primary,
        foregroundColor: AppColors.white,
        elevation: 2,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(AppRadius.control),
                side: BorderSide.none,
        ),
        icon: const Icon(Icons.add),
        label: Text(context.tr('properties.list.add')),
      ),
      body: SafeArea(
        bottom: false,
        child: Column(
          children: [
            UiFilterChips(
              labels: [for (final status in _filters) _filterLabel(context, status)],
              selectedIndex: _filters.contains(service.statusFilter)
                  ? _filters.indexOf(service.statusFilter)
                  : 0,
              onSelected: (index) =>
                  context.read<PropertyService>().load(status: _filters[index]),
            ),
            if (busy || (service.isLoading && items.isNotEmpty))
              const LinearProgressIndicator(minHeight: 2),
            Expanded(child: body),
          ],
        ),
      ),
    );
  }
}

class _ListingCard extends StatelessWidget {
  const _ListingCard({
    required this.property,
    required this.busy,
    required this.onOpen,
    required this.onArchive,
    required this.onClose,
    required this.onReopen,
    required this.onDelete,
  });

  final Property property;
  final bool busy;
  final VoidCallback onOpen;
  final VoidCallback onArchive;
  final void Function(String status) onClose;
  final VoidCallback onReopen;
  final VoidCallback onDelete;

  Color get _statusColor {
    switch (property.status) {
      case PropertyKinds.published:
      case PropertyKinds.sold:
      case PropertyKinds.rented:
        return AppColors.success;
      case PropertyKinds.rejected:
        return AppColors.danger;
      case PropertyKinds.archived:
        return AppColors.textSecondary;
      default:
        return AppColors.warning;
    }
  }

  @override
  Widget build(BuildContext context) {
    final p = property;
    final image = p.firstImageUrl;
    final views = p.viewsCount;
    final inquiries = p.inquiriesCount;
    final reason = p.rejectionReason;
    final color = _statusColor;
    final canArchive =
        p.status == PropertyKinds.published ||
        p.status == PropertyKinds.pending;
    final canClose = p.status == PropertyKinds.published;
    final isClosed =
        p.status == PropertyKinds.sold || p.status == PropertyKinds.rented;

    final placeholder = Container(
      height: 88,
      width: 88,
      color: AppColors.surfaceSoft,
      child: const Icon(
        Icons.home_work_outlined,
        color: AppColors.textSecondary,
      ),
    );

    return UiCard(
      shadow: true,
      onTap: onOpen,
      padding: const EdgeInsetsDirectional.fromSTEB(
        AppSpacing.md,
        AppSpacing.md,
        AppSpacing.xs,
        AppSpacing.md,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              ClipRRect(
                borderRadius: BorderRadius.circular(AppRadius.md),
                child: image == null
                    ? placeholder
                    : Image.network(
                        image,
                        height: 88,
                        width: 88,
                        fit: BoxFit.cover,
                        errorBuilder: (_, _, _) => placeholder,
                        loadingBuilder: (context, child, progress) =>
                            progress == null ? child : placeholder,
                      ),
              ),
              const SizedBox(width: AppSpacing.md),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      p.title,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: AppTheme.textStyle(
                        context,
                        fontSize: 15.5,
                        fontWeight: FontWeight.w800,
                        color: AppColors.navy,
                        height: 1.25,
                      ),
                    ),
                    const SizedBox(height: 3),
                    Text(
                      PropertyFormat.price(p),
                      style: AppTheme.textStyle(
                        context,
                        fontSize: 15,
                        fontWeight: FontWeight.w800,
                        color: AppColors.primary,
                      ),
                    ),
                    Text(
                      p.location,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        color: AppColors.textSecondary,
                        fontSize: 13,
                      ),
                    ),
                  ],
                ),
              ),
              PopupMenuButton<String>(
                tooltip: context.tr('properties.card.menu'),
                enabled: !busy,
                onSelected: (value) {
                  switch (value) {
                    case 'edit':
                      onOpen();
                    case 'archive':
                      onArchive();
                    case 'sold':
                      onClose(PropertyKinds.sold);
                    case 'rented':
                      onClose(PropertyKinds.rented);
                    case 'reopen':
                      onReopen();
                    case 'delete':
                      onDelete();
                  }
                },
                itemBuilder: (menuContext) => [
                  PopupMenuItem<String>(
                    value: 'edit',
                    child: Text(menuContext.tr('common.edit')),
                  ),
                  if (canArchive)
                    PopupMenuItem<String>(
                      value: 'archive',
                      child: Text(menuContext.tr('properties.action.archive')),
                    ),
                  if (canClose && !p.isRent)
                    PopupMenuItem<String>(
                      value: 'sold',
                      child: Text(menuContext.tr('properties.action.sold')),
                    ),
                  if (canClose && p.isRent)
                    PopupMenuItem<String>(
                      value: 'rented',
                      child: Text(menuContext.tr('properties.action.rented')),
                    ),
                  if (p.status == PropertyKinds.archived || isClosed)
                    PopupMenuItem<String>(
                      value: 'reopen',
                      child: Text(menuContext.tr('properties.action.reopen')),
                    ),
                  PopupMenuItem<String>(
                    value: 'delete',
                    child: Text(menuContext.tr('common.delete')),
                  ),
                ],
              ),
            ],
          ),
          const SizedBox(height: AppSpacing.md),
          Padding(
            padding: const EdgeInsetsDirectional.only(end: AppSpacing.md),
            child: Wrap(
              spacing: AppSpacing.md,
              runSpacing: AppSpacing.xs,
              crossAxisAlignment: WrapCrossAlignment.center,
              children: [
                UiStatusPill(
                  label: context.tr('properties.status.${p.status}'),
                  color: color,
                ),
                UiMeta(
                  icon: p.isRent ? Icons.key_outlined : Icons.sell_outlined,
                  text: context.tr(
                    p.isRent
                        ? 'properties.listing.rent'
                        : 'properties.listing.sale',
                  ),
                ),
                if (views != null)
                  UiMeta(
                    icon: Icons.visibility_outlined,
                    text: context.tr('properties.card.views', {'n': views}),
                  ),
                if (inquiries != null)
                  UiMeta(
                    icon: Icons.mail_outline,
                    text: context.tr('properties.card.inquiries', {'n': inquiries}),
                  ),
              ],
            ),
          ),
          if (p.status == PropertyKinds.rejected &&
              reason != null &&
              reason.trim().isNotEmpty)
            Padding(
              padding: const EdgeInsetsDirectional.only(
                top: AppSpacing.sm,
                end: AppSpacing.md,
              ),
              child: Text(
                context.tr('properties.card.rejectedReason', {
                  'reason': reason.trim(),
                }),
                style: const TextStyle(color: AppColors.danger, fontSize: 13),
              ),
            ),
        ],
      ),
    );
  }
}

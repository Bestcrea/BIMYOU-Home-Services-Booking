import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../../shared/ui/category_glyph.dart';
import '../../../shared/ui/ui_kit.dart';
import '../../helper/money.dart';
import '../../l10n/l10n.dart';
import '../../models/tradesperson_service.dart';
import '../../services/profile_service.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../../utils/components/app_snack.dart';
import '../../utils/components/confirm_dialog.dart';
import '../../utils/components/state_views.dart';
import 'service_form_view.dart';

class MyServicesView extends StatefulWidget {
  const MyServicesView({super.key});

  @override
  State<MyServicesView> createState() => _MyServicesViewState();
}

class _MyServicesViewState extends State<MyServicesView> {
  bool _started = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) async {
      if (!mounted) return;
      final profile = context.read<ProfileService>();
      await profile.load();
      if (!mounted) return;
      setState(() => _started = true);
    });
  }

  Future<void> _refresh() async {
    final profile = context.read<ProfileService>();
    await profile.load();
    if (!mounted) return;
    final error = profile.error;
    if (error != null && (profile.profile?.services.isNotEmpty ?? false)) {
      showAppSnackBar(context, error);
    }
  }

  void _openForm([TradespersonService? existing]) {
    Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => ServiceFormView(existing: existing),
      ),
    );
  }

  Future<void> _toggle(TradespersonService service) async {
    final profile = context.read<ProfileService>();
    if (profile.isSavingService) return;
    final ok = await profile.toggleServiceStatus(service);
    if (!mounted) return;
    if (!ok) {
      showAppSnackBar(
        context,
        profile.serviceError ?? context.tr('services.toggleFailed'),
      );
    }
  }

  Future<void> _delete(TradespersonService service) async {
    final profile = context.read<ProfileService>();
    if (profile.isSavingService) return;

    final name = service.displayTitle ?? context.tr('services.thisService');
    final confirmed = await showConfirmDialog(
      context,
      title: context.tr('services.delete.title'),
      message: context.tr('services.delete.message', {'name': name}),
      confirmLabel: context.tr('common.delete'),
      destructive: true,
    );
    if (!confirmed || !mounted) return;

    final ok = await profile.deleteService(service);
    if (!mounted) return;
    showAppSnackBar(
      context,
      ok
          ? context.tr('services.deleted')
          : (profile.serviceError ?? context.tr('services.deleteFailed')),
    );
  }

  String _priceText(TradespersonService s) {
    switch (s.priceType) {
      case 'hourly':
        return context.tr('services.price.hourly', {
          'price': uiBidi(Money.format(s.basePrice)),
        });
      case 'fixed':
        return context.tr('services.price.fixed', {
          'price': uiBidi(Money.format(s.basePrice)),
        });
      default:
        return context.tr('services.price.quote');
    }
  }

  @override
  Widget build(BuildContext context) {
    final profile = context.watch<ProfileService>();
    final services = profile.profile?.services ?? const <TradespersonService>[];
    final busy = profile.isSavingService;

    final Widget body;
    if ((!_started || profile.isLoading) && services.isEmpty) {
      body = const LoadingView();
    } else if (profile.error != null && services.isEmpty) {
      body = ErrorRetryView(
        message: profile.error!,
        onRetry: _refresh,
        refreshable: true,
      );
    } else if (services.isEmpty) {
      body = EmptyStateView(
        icon: Icons.build_outlined,
        title: context.tr('services.empty.title'),
        message: context.tr('services.empty.message'),
        onRefresh: _refresh,
        action: ElevatedButton(
          onPressed: _openForm,
          style: ElevatedButton.styleFrom(
            minimumSize: const Size(160, AppSpacing.buttonHeight),
          ),
          child: Text(context.tr('services.addFirst')),
        ),
      );
    } else {
      body = RefreshIndicator(
        onRefresh: _refresh,
        child: ListView.separated(
          physics: const AlwaysScrollableScrollPhysics(),
          // Room for the floating button so the last card is never covered.
          padding: EdgeInsetsDirectional.fromSTEB(
            AppSpacing.page,
            AppSpacing.page,
            AppSpacing.page,
            AppSpacing.page + 72 + MediaQuery.paddingOf(context).bottom,
          ),
          itemCount: services.length,
          separatorBuilder: (_, _) => const SizedBox(height: AppSpacing.md),
          itemBuilder: (context, i) => _buildCard(context, services[i], busy),
        ),
      );
    }

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(title: Text(context.tr('services.title'))),
      floatingActionButton: services.isEmpty
          ? null
          : FloatingActionButton.extended(
              onPressed: _openForm,
              backgroundColor: AppColors.primary,
              foregroundColor: AppColors.white,
              elevation: 2,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(AppRadius.control),
                side: BorderSide.none,
              ),
              icon: const Icon(Icons.add),
              label: Text(context.tr('services.add')),
            ),
      body: SafeArea(
        bottom: false,
        child: Column(
          children: [
            if (busy) const LinearProgressIndicator(minHeight: 2),
            Expanded(child: body),
          ],
        ),
      ),
    );
  }

  Widget _buildCard(BuildContext context, TradespersonService s, bool busy) {
    final kind = categoryIconKind(s.category?.slug ?? '', s.category?.name ?? '');
    final cover = s.coverUrl;
    final fallback = UiCategoryTile(kind: kind, size: 72);
    return UiCard(
      shadow: true,
      padding: const EdgeInsetsDirectional.fromSTEB(
        AppSpacing.md,
        AppSpacing.md,
        AppSpacing.xs,
        AppSpacing.sm,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              ClipRRect(
                borderRadius: BorderRadius.circular(16),
                child: SizedBox(
                  width: 72,
                  height: 72,
                  child: (cover != null && cover.isNotEmpty)
                      ? Image.network(
                          cover,
                          fit: BoxFit.cover,
                          errorBuilder: (_, _, _) => fallback,
                        )
                      : fallback,
                ),
              ),
              const SizedBox(width: AppSpacing.md),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      s.displayTitle ??
                          context.tr('services.category.fallback', {
                            'id': s.categoryId,
                          }),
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
                    if ((s.title ?? '').trim().isNotEmpty && s.category != null)
                      Padding(
                        padding: const EdgeInsets.only(top: 2),
                        child: Text(
                          s.category!.name,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: AppTheme.textStyle(
                            context,
                            fontSize: 12.5,
                            color: AppColors.textSecondary,
                          ),
                        ),
                      ),
                    const SizedBox(height: AppSpacing.xs),
                    Text(
                      _priceText(s),
                      style: AppTheme.textStyle(
                        context,
                        fontSize: 14,
                        fontWeight: FontWeight.w800,
                        color: AppColors.primary,
                      ),
                    ),
                  ],
                ),
              ),
              PopupMenuButton<String>(
                tooltip: context.tr('services.menu'),
                enabled: !busy,
                onSelected: (value) {
                  if (value == 'edit') {
                    _openForm(s);
                  } else if (value == 'delete') {
                    _delete(s);
                  }
                },
                itemBuilder: (menuContext) => [
                  PopupMenuItem<String>(
                    value: 'edit',
                    child: Text(menuContext.tr('common.edit')),
                  ),
                  PopupMenuItem<String>(
                    value: 'delete',
                    child: Text(menuContext.tr('common.delete')),
                  ),
                ],
              ),
            ],
          ),
          const SizedBox(height: AppSpacing.sm),
          Row(
            children: [
              UiStatusPill(
                label: s.isActive
                    ? context.tr('services.active')
                    : context.tr('services.inactive'),
                color: s.isActive ? AppColors.success : AppColors.textSecondary,
              ),
              if (s.images.isNotEmpty) ...[
                const SizedBox(width: AppSpacing.sm),
                UiMeta(
                  icon: Icons.photo_library_outlined,
                  text: '${s.images.length}',
                ),
              ],
              const Spacer(),
              Switch(
                value: s.isActive,
                onChanged: busy ? null : (_) => _toggle(s),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

import 'dart:io';

import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:provider/provider.dart';

import '../../l10n/l10n.dart';
import '../../models/portfolio_image.dart';
import '../../services/portfolio_service.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../utils/components/app_snack.dart';
import '../../utils/components/confirm_dialog.dart';
import '../../utils/components/state_views.dart';

/// Photos of the professional's past work, shown on the public profile.
class PortfolioView extends StatefulWidget {
  const PortfolioView({super.key});

  @override
  State<PortfolioView> createState() => _PortfolioViewState();
}

class _PortfolioViewState extends State<PortfolioView> {
  bool _started = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) async {
      if (!mounted) return;
      await context.read<PortfolioService>().load();
      if (!mounted) return;
      setState(() => _started = true);
    });
  }

  Future<void> _add() async {
    final service = context.read<PortfolioService>();
    final room = PortfolioService.limit - service.items.length;
    if (room <= 0) {
      showAppSnackBar(
        context,
        context.tr('portfolio.limit', {'n': PortfolioService.limit}),
      );
      return;
    }

    List<XFile> picked = const <XFile>[];
    try {
      picked = await ImagePicker().pickMultiImage(
        imageQuality: 85,
        maxWidth: 2000,
      );
    } catch (_) {
      if (!mounted) return;
      showAppSnackBar(context, context.tr('portfolio.pickerFailed'));
      return;
    }
    if (picked.isEmpty || !mounted) return;

    final files = picked.take(room).map((x) => File(x.path)).toList();
    final ok = await service.add(files);
    if (!mounted) return;
    showAppSnackBar(
      context,
      ok
          ? context.tr('portfolio.added')
          : (service.saveError ?? context.tr('portfolio.addFailed')),
    );
  }

  Future<void> _remove(PortfolioImage image) async {
    final confirmed = await showConfirmDialog(
      context,
      title: context.tr('portfolio.delete.title'),
      message: context.tr('portfolio.delete.message'),
      confirmLabel: context.tr('common.delete'),
      destructive: true,
    );
    if (!confirmed || !mounted) return;
    final service = context.read<PortfolioService>();
    final ok = await service.remove(image);
    if (!mounted) return;
    showAppSnackBar(
      context,
      ok
          ? context.tr('portfolio.deleted')
          : (service.saveError ?? context.tr('portfolio.deleteFailed')),
    );
  }

  @override
  Widget build(BuildContext context) {
    final service = context.watch<PortfolioService>();
    final items = service.items;

    final Widget body;
    if ((!_started || service.isLoading) && items.isEmpty) {
      body = const LoadingView();
    } else if (service.error != null && items.isEmpty) {
      body = ErrorRetryView(
        message: service.error!,
        onRetry: service.load,
        refreshable: true,
      );
    } else if (items.isEmpty) {
      body = EmptyStateView(
        icon: Icons.photo_library_outlined,
        title: context.tr('portfolio.empty.title'),
        message: context.tr('portfolio.empty.message'),
        onRefresh: service.load,
        action: ElevatedButton(
          onPressed: service.isSaving ? null : _add,
          style: ElevatedButton.styleFrom(
            minimumSize: const Size(160, AppSpacing.buttonHeight),
          ),
          child: Text(context.tr('portfolio.add')),
        ),
      );
    } else {
      body = RefreshIndicator(
        onRefresh: service.load,
        child: GridView.builder(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: EdgeInsetsDirectional.fromSTEB(
            AppSpacing.page,
            AppSpacing.page,
            AppSpacing.page,
            AppSpacing.page + 72 + MediaQuery.paddingOf(context).bottom,
          ),
          gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
            crossAxisCount: 2,
            mainAxisSpacing: AppSpacing.md,
            crossAxisSpacing: AppSpacing.md,
          ),
          itemCount: items.length,
          itemBuilder: (context, i) {
            final image = items[i];
            return Stack(
              fit: StackFit.expand,
              children: [
                DecoratedBox(
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(AppRadius.card),
                    border: Border.all(color: AppColors.border),
                    boxShadow: AppShadows.soft,
                  ),
                  child: ClipRRect(
                    borderRadius: BorderRadius.circular(AppRadius.card),
                    child: Image.network(
                      image.url,
                      fit: BoxFit.cover,
                      errorBuilder: (_, _, _) => Container(
                        color: AppColors.blueTint,
                        child: const Icon(
                          Icons.broken_image_outlined,
                          color: AppColors.primary,
                        ),
                      ),
                    ),
                  ),
                ),
                PositionedDirectional(
                  top: AppSpacing.xs,
                  end: AppSpacing.xs,
                  child: Material(
                    color: Colors.black54,
                    shape: const CircleBorder(),
                    child: IconButton(
                      tooltip: context.tr('common.delete'),
                      icon: const Icon(
                        Icons.delete_outline,
                        color: Colors.white,
                        size: 20,
                      ),
                      onPressed: service.isSaving ? null : () => _remove(image),
                    ),
                  ),
                ),
              ],
            );
          },
        ),
      );
    }

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(title: Text(context.tr('portfolio.title'))),
      floatingActionButton: items.isEmpty
          ? null
          : FloatingActionButton.extended(
              onPressed: service.isSaving ? null : _add,
              backgroundColor: AppColors.primary,
              foregroundColor: AppColors.white,
              icon: const Icon(Icons.add_a_photo_outlined),
              label: Text(
                context.tr('portfolio.addCount', {
                  'n': items.length,
                  'max': PortfolioService.limit,
                }),
              ),
            ),
      body: SafeArea(
        bottom: false,
        child: Column(
          children: [
            if (service.isSaving) const LinearProgressIndicator(minHeight: 2),
            Expanded(child: body),
          ],
        ),
      ),
    );
  }
}

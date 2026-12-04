import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../helper/extension/context_extension.dart';
import '../../helper/money.dart';
import '../../l10n/l10n.dart';
import '../../services/auth_service.dart';
import '../../services/dashboard_service.dart';
import '../../shared/ui/ui_kit.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../../utils/components/section_card.dart';
import '../../utils/components/state_views.dart';
import '../favorites/favorites_view.dart';

/// "My space" for clients: the same figures as the website dashboard
/// (bookings, favourites, reviews to write, amount spent) and a small chart
/// of the bookings of the last six months.
class AccountOverviewView extends StatefulWidget {
  const AccountOverviewView({super.key});

  @override
  State<AccountOverviewView> createState() => _AccountOverviewViewState();
}

class _AccountOverviewViewState extends State<AccountOverviewView> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) context.read<DashboardService>().load();
    });
  }

  @override
  Widget build(BuildContext context) {
    final dash = context.watch<DashboardService>();
    final name = context.watch<AuthService>().currentUser?.name.trim() ?? '';

    final Widget body;
    if (dash.isLoading && dash.data.isEmpty) {
      body = const LoadingView();
    } else if (dash.error != null && dash.data.isEmpty) {
      body = RefreshIndicator(
        onRefresh: dash.load,
        child: ErrorRetryView(message: dash.error!, onRetry: dash.load),
      );
    } else {
      final months = dash.months;
      final maxValue = months.fold<int>(1, (m, e) => e.value > m ? e.value : m);
      body = RefreshIndicator(
        onRefresh: dash.load,
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.all(AppSpacing.page),
          children: [
            Container(
              padding: const EdgeInsets.all(AppSpacing.xl),
              decoration: BoxDecoration(
                gradient: AppColors.primaryGradient,
                borderRadius: BorderRadius.circular(AppRadius.card),
              ),
              child: Text(
                name.isEmpty
                    ? context.tr('acct.welcome.anonymous')
                    : context.tr('acct.welcome', {'name': name}),
                style: AppTheme.textStyle(
                  context,
                  fontSize: 20,
                  color: AppColors.white,
                  fontWeight: FontWeight.w800,
                  height: 1.3,
                ),
              ),
            ),
            const SizedBox(height: AppSpacing.lg),
            UiStatGrid(
              tiles: [
                UiStatTile(
                  icon: Icons.pending_actions_outlined,
                  label: context.tr('acct.stat.active'),
                  value: '${dash.intOf('active')}',
                  color: AppColors.warning,
                ),
                UiStatTile(
                  icon: Icons.task_alt_outlined,
                  label: context.tr('acct.stat.completed'),
                  value: '${dash.intOf('completed')}',
                  color: AppColors.success,
                ),
                UiStatTile(
                  icon: Icons.favorite_border,
                  label: context.tr('acct.stat.favorites'),
                  value: '${dash.intOf('favorites')}',
                  color: AppColors.danger,
                  onTap: () => context.toPage<void>(const FavoritesView()),
                ),
                UiStatTile(
                  icon: Icons.rate_review_outlined,
                  label: context.tr('acct.stat.toReview'),
                  value: '${dash.intOf('unreviewed')}',
                  color: AppColors.primary,
                ),
              ],
            ),
            const SizedBox(height: AppSpacing.md),
            UiStatTile(
              icon: Icons.payments_outlined,
              label: context.tr('acct.stat.spent'),
              value: Money.format(dash.intOf('spent')),
              color: AppColors.success,
            ),
            if (months.isNotEmpty) ...[
              const SizedBox(height: AppSpacing.xl),
              SectionCard(
                title: context.tr('acct.chart.title'),
                child: SizedBox(
                  height: 120,
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.end,
                    children: [
                      for (final m in months)
                        Expanded(
                          child: Column(
                            mainAxisAlignment: MainAxisAlignment.end,
                            children: [
                              Text(
                                '${m.value}',
                                style: const TextStyle(fontSize: 11),
                              ),
                              const SizedBox(height: 2),
                              Container(
                                height: 8 + 72 * (m.value / maxValue),
                                margin: const EdgeInsets.symmetric(
                                  horizontal: 6,
                                ),
                                decoration: BoxDecoration(
                                  color: AppColors.primary,
                                  borderRadius: BorderRadius.circular(6),
                                ),
                              ),
                              const SizedBox(height: 4),
                              Text(
                                m.key.length >= 7 ? m.key.substring(5) : m.key,
                                style: const TextStyle(
                                  fontSize: 11,
                                  color: AppColors.textSecondary,
                                ),
                              ),
                            ],
                          ),
                        ),
                    ],
                  ),
                ),
              ),
            ],
          ],
        ),
      );
    }

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(title: Text(context.tr('acct.title'))),
      body: SafeArea(child: body),
    );
  }
}

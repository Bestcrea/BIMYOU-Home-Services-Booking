import 'package:fl_chart/fl_chart.dart';
import 'package:flutter/material.dart';
import 'package:intl/intl.dart' hide TextDirection;
import 'package:provider/provider.dart';

import '../../../shared/ui/category_glyph.dart';
import '../../../shared/ui/ui_kit.dart';
import '../../helper/money.dart';
import '../../l10n/l10n.dart';
import '../../models/payment.dart';
import '../../services/earnings_service.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../../utils/components/section_card.dart';
import '../../utils/components/section_title.dart';
import '../../utils/components/state_views.dart';

/// Payout totals, a weekly trend and the payout history. The first load is
/// started by the shell.
class EarningsView extends StatefulWidget {
  const EarningsView({super.key});

  @override
  State<EarningsView> createState() => _EarningsViewState();
}

class _EarningsViewState extends State<EarningsView> {
  static const _weeks = 6;

  final _scrollController = ScrollController();
  bool _loadMoreFailed = false;

  @override
  void initState() {
    super.initState();
    _scrollController.addListener(_onScroll);
  }

  @override
  void dispose() {
    _scrollController.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (!_scrollController.hasClients || _loadMoreFailed) return;
    final position = _scrollController.position;
    if (position.pixels > position.maxScrollExtent - 200) _loadMore();
  }

  Future<void> _loadMore() async {
    final service = context.read<EarningsService>();
    if (!service.hasMore || service.isLoadingMore) return;

    final pageBefore = service.currentPage;
    await service.loadMore();
    if (!mounted) return;
    // The service does not clear its error on a later success, so detect a
    // failed page by the page number not advancing.
    setState(
      () => _loadMoreFailed =
          service.hasMore && service.currentPage == pageBefore,
    );
  }

  Future<void> _refresh() async {
    final service = context.read<EarningsService>();
    await service.load();
    if (!mounted) return;
    setState(() => _loadMoreFailed = false);
  }

  @override
  Widget build(BuildContext context) {
    final service = context.watch<EarningsService>();

    if (service.isLoading && service.items.isEmpty) return const LoadingView();
    if (service.error != null && service.items.isEmpty) {
      return ErrorRetryView(
        message: service.error!,
        onRetry: _refresh,
        refreshable: true,
      );
    }
    if (service.items.isEmpty) {
      return EmptyStateView(
        icon: Icons.payments_outlined,
        title: context.tr('earnings.empty.title'),
        message: context.tr('earnings.empty.message'),
        onRefresh: _refresh,
      );
    }

    final weekly = _weeklyBuckets(service.items);
    final maxWeek = weekly.fold<int>(0, (max, v) => v > max ? v : max);
    final totalFees = service.items.fold<int>(
      0,
      (sum, p) => sum + p.platformFee,
    );

    return RefreshIndicator(
      onRefresh: _refresh,
      child: ListView(
        controller: _scrollController,
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(AppSpacing.page),
        children: [
          _TotalCard(
            total: Money.format(service.totalPayoutMinorUnits),
            partial: service.hasMore,
          ),
          const SizedBox(height: AppSpacing.md),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: UiStatTile(
                  icon: Icons.receipt_long_outlined,
                  label: context.tr('earnings.summary.count'),
                  value: '${service.items.length}',
                ),
              ),
              const SizedBox(width: AppSpacing.md),
              Expanded(
                child: UiStatTile(
                  icon: Icons.account_balance_outlined,
                  label: context.tr('earnings.summary.fees'),
                  value: Money.format(totalFees),
                  color: AppColors.gold,
                ),
              ),
            ],
          ),
          const SizedBox(height: AppSpacing.xl),
          SectionCard(
            title: context.tr('earnings.weekly.title'),
            child: maxWeek > 0
                ? Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Semantics(
                        label: context.tr('earnings.weekly.chart', {
                          'n': _weeks,
                        }),
                        // Time runs left to right in the chart in every
                        // language, so the bars and their labels stay aligned.
                        child: Directionality(
                          textDirection: TextDirection.ltr,
                          child: SizedBox(
                            height: 180,
                            child: _buildChart(weekly, maxWeek),
                          ),
                        ),
                      ),
                      const SizedBox(height: AppSpacing.sm),
                      Text(
                        context.tr('earnings.weekly.hint', {'n': _weeks}),
                        style: const TextStyle(
                          color: AppColors.textSecondary,
                          fontSize: 12,
                        ),
                      ),
                    ],
                  )
                : SizedBox(
                    width: double.infinity,
                    child: Text(
                      context.tr('earnings.weekly.empty', {'n': _weeks}),
                      textAlign: TextAlign.center,
                      style: const TextStyle(color: AppColors.textSecondary),
                    ),
                  ),
          ),
          const SizedBox(height: AppSpacing.xl),
          SectionTitle(context.tr('earnings.history.title')),
          const SizedBox(height: AppSpacing.md),
          for (final p in service.items)
            Padding(
              padding: const EdgeInsets.only(bottom: AppSpacing.sm),
              child: _PayoutCard(payment: p),
            ),
          if (service.isLoadingMore)
            const Padding(
              padding: EdgeInsets.symmetric(vertical: AppSpacing.lg),
              child: Center(child: CircularProgressIndicator()),
            )
          else if (_loadMoreFailed)
            Column(
              children: [
                Text(
                  context.tr('earnings.loadMore.failed'),
                  style: const TextStyle(color: AppColors.textSecondary),
                ),
                TextButton(
                  onPressed: () {
                    setState(() => _loadMoreFailed = false);
                    _loadMore();
                  },
                  child: Text(context.tr('common.retry')),
                ),
              ],
            )
          else if (service.hasMore)
            Center(
              child: TextButton(
                onPressed: _loadMore,
                child: Text(context.tr('earnings.loadMore')),
              ),
            ),
        ],
      ),
    );
  }

  Widget _buildChart(List<int> weekly, int maxWeek) {
    const labelStyle = TextStyle(color: AppColors.textSecondary, fontSize: 11);
    final nowLabel = context.tr('earnings.chart.now');
    final tooltipWeight = AppTheme.semiBold(context);

    return BarChart(
      BarChartData(
        minY: 0,
        maxY: maxWeek / 100 * 1.2,
        alignment: BarChartAlignment.spaceAround,
        gridData: const FlGridData(show: false),
        borderData: FlBorderData(show: false),
        titlesData: FlTitlesData(
          topTitles: const AxisTitles(
            sideTitles: SideTitles(showTitles: false),
          ),
          rightTitles: const AxisTitles(
            sideTitles: SideTitles(showTitles: false),
          ),
          leftTitles: const AxisTitles(
            sideTitles: SideTitles(showTitles: false),
          ),
          bottomTitles: AxisTitles(
            sideTitles: SideTitles(
              showTitles: true,
              reservedSize: 28,
              getTitlesWidget: (value, meta) {
                final i = value.toInt();
                return Padding(
                  padding: const EdgeInsets.only(top: AppSpacing.sm),
                  child: Text(
                    i == _weeks - 1
                        ? nowLabel
                        : context.tr('earnings.chart.weeksAgo', {
                            'n': _weeks - 1 - i,
                          }),
                    style: labelStyle,
                  ),
                );
              },
            ),
          ),
        ),
        barTouchData: BarTouchData(
          touchTooltipData: BarTouchTooltipData(
            fitInsideHorizontally: true,
            fitInsideVertically: true,
            getTooltipItem: (group, groupIndex, rod, rodIndex) =>
                BarTooltipItem(
                  Money.format((rod.toY * 100).round()),
                  TextStyle(color: AppColors.white, fontWeight: tooltipWeight),
                ),
          ),
        ),
        barGroups: [
          for (var i = 0; i < weekly.length; i++)
            BarChartGroupData(
              x: i,
              barRods: [
                BarChartRodData(
                  toY: weekly[i] / 100,
                  color: i == weekly.length - 1
                      ? AppColors.gold
                      : AppColors.primary,
                  width: 16,
                  borderRadius: const BorderRadius.vertical(
                    top: Radius.circular(4),
                  ),
                ),
              ],
            ),
        ],
      ),
    );
  }

  /// Payout totals (minor units) for the last 6 seven-day periods, oldest
  /// first.
  List<int> _weeklyBuckets(List<EarningsPayment> items) {
    final now = DateTime.now();
    final buckets = List<int>.filled(_weeks, 0);

    for (final p in items) {
      final paidAt = p.paidAt;
      if (paidAt == null) continue;
      final daysAgo = now.difference(paidAt).inDays;
      if (daysAgo < 0) continue;
      final bucketIndex = (_weeks - 1) - (daysAgo / 7).floor();
      if (bucketIndex >= 0 && bucketIndex < _weeks) {
        buckets[bucketIndex] += p.payoutAmount;
      }
    }

    return buckets;
  }
}

/// Blue hero card with the total of the loaded payouts. When more pages exist
/// the note explains that the totals only cover what is loaded so far.
class _TotalCard extends StatelessWidget {
  const _TotalCard({required this.total, required this.partial});

  final String total;
  final bool partial;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.all(AppSpacing.lg + 4),
      decoration: BoxDecoration(
        gradient: AppColors.brandGradient,
        borderRadius: BorderRadius.circular(AppRadius.card),
        boxShadow: AppShadows.soft,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                height: 36,
                width: 36,
                decoration: BoxDecoration(
                  color: AppColors.gold.withValues(alpha: 0.2),
                  borderRadius: BorderRadius.circular(AppRadius.control),
                ),
                child: const Icon(
                  Icons.account_balance_wallet_outlined,
                  color: AppColors.gold,
                  size: 20,
                ),
              ),
              const SizedBox(width: AppSpacing.md),
              Expanded(
                child: Text(
                  context.tr('earnings.total.label'),
                  style: TextStyle(
                    color: AppColors.white.withValues(alpha: 0.9),
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: AppSpacing.md),
          FittedBox(
            fit: BoxFit.scaleDown,
            alignment: AlignmentDirectional.centerStart,
            child: Text(
              total,
              style: const TextStyle(
                color: AppColors.white,
                fontSize: 30,
                fontWeight: FontWeight.w700,
              ),
            ),
          ),
          if (partial) ...[
            const SizedBox(height: AppSpacing.sm),
            Text(
              context.tr('earnings.total.partial'),
              style: TextStyle(
                color: AppColors.white.withValues(alpha: 0.85),
                fontSize: 12,
              ),
            ),
          ],
        ],
      ),
    );
  }
}

class _PayoutCard extends StatelessWidget {
  const _PayoutCard({required this.payment});

  final EarningsPayment payment;

  @override
  Widget build(BuildContext context) {
    final paidAt = payment.paidAt;
    return SectionCard(
      padding: const EdgeInsets.all(AppSpacing.md + 2),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          UiCategoryTile(
            kind: categoryIconKind(
              payment.booking?.category?.slug ?? '',
              payment.booking?.category?.name ?? '',
            ),
            size: 44,
          ),
          const SizedBox(width: AppSpacing.md),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  payment.booking?.category?.name ??
                      context.tr('earnings.history.booking', {
                        'id': payment.bookingId,
                      }),
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: AppTheme.textStyle(
                    context,
                    fontSize: 15,
                    fontWeight: FontWeight.w800,
                    color: AppColors.navy,
                  ),
                ),
                const SizedBox(height: AppSpacing.xs),
                Text(
                  paidAt != null
                      ? DateFormat.yMMMd(L10n.formatLocale).format(paidAt)
                      : context.tr('earnings.history.noDate'),
                  style: const TextStyle(color: AppColors.textSecondary),
                ),
                const SizedBox(height: AppSpacing.xs),
                Text(
                  context.tr('earnings.history.breakdown', {
                    'total': uiBidi(Money.format(payment.amount)),
                    'fee': uiBidi(Money.format(payment.platformFee)),
                  }),
                  style: const TextStyle(
                    color: AppColors.textSecondary,
                    fontSize: 12,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(width: AppSpacing.md),
          Text(
            Money.format(payment.payoutAmount),
            textDirection: TextDirection.ltr,
            style: AppTheme.textStyle(
              context,
              fontSize: 15,
              fontWeight: FontWeight.w800,
              color: AppColors.success,
            ),
          ),
        ],
      ),
    );
  }
}

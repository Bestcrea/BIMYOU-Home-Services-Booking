import 'package:flutter/material.dart';

import '../../../shared/shared_api.dart';
import '../../../shared/shared_nav.dart';
import '../../../shared/shared_strings.dart';
import '../../../shared/widgets/mini_bar_chart.dart';
import '../../../shared/widgets/period_filter.dart';
import '../../../shared/ui/ui_kit.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';

/// Revenue and bookings of the professional, for the period picked at the top
/// (today, this month, this year, custom range). Revenue is what the
/// professional actually receives (the 10 % commission is not part of it).
/// Figures come from `GET tradesperson/stats`.
class ProStatsPanel extends StatefulWidget {
  const ProStatsPanel({super.key});

  @override
  State<ProStatsPanel> createState() => _ProStatsPanelState();
}

class _ProStatsPanelState extends State<ProStatsPanel> {
  PeriodSelection _period = PeriodSelection.month;
  Map<String, dynamic>? _stats;
  bool _loading = true;
  String? _error;
  int _ticket = 0;

  String get _lang => Localizations.localeOf(context).languageCode;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  Future<void> _load() async {
    final ticket = ++_ticket;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final body = await SharedApi.get(
        'tradesperson/stats',
        lang: _lang,
        query: _period.toQuery(),
      );
      final data = body['data'];
      if (!mounted || ticket != _ticket) return;
      setState(() {
        _stats = data is Map<String, dynamic> ? data : <String, dynamic>{};
        _loading = false;
      });
    } catch (e) {
      if (!mounted || ticket != _ticket) return;
      setState(() {
        _loading = false;
        _error = stError(context, e);
      });
    }
  }

  num _n(Object? value) => value is num ? value : (num.tryParse('$value') ?? 0);

  Map<String, dynamic> _map(Object? value) =>
      value is Map<String, dynamic> ? value : <String, dynamic>{};

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        PeriodFilterBar(
          value: _period,
          onChanged: (value) {
            setState(() => _period = value);
            _load();
          },
        ),
        const SizedBox(height: AppSpacing.md),
        if (_loading && _stats == null)
          const Padding(
            padding: EdgeInsets.all(AppSpacing.xl),
            child: Center(child: CircularProgressIndicator()),
          )
        else if (_error != null && _stats == null)
          UiCard(
            child: Column(
              children: [
                Text(_error!, textAlign: TextAlign.center),
                const SizedBox(height: AppSpacing.sm),
                FilledButton(
                  onPressed: _load,
                  child: Text(st(context, 'shared.retry')),
                ),
              ],
            ),
          )
        else
          ..._content(context),
      ],
    );
  }

  List<Widget> _content(BuildContext context) {
    final stats = _stats ?? <String, dynamic>{};
    final revenue = _map(stats['revenue']);
    final bookings = _map(stats['bookings']);
    final series = _map(stats['series']);
    final rating = _n(stats['rating_avg']);
    String money(Object? v) => sharedMoney(_n(v), null);

    return [
      _title(context, 'pro.dash.revenue'),
      _grid([
        _tile(Icons.payments_outlined, st(context, 'pro.dash.revenue.period'), money(revenue['period']), color: AppColors.success),
        _tile(Icons.account_balance_wallet_outlined, st(context, 'pro.dash.revenue.total'), money(revenue['total'])),
        _tile(Icons.today_outlined, st(context, 'period.today'), money(revenue['today'])),
        _tile(Icons.calendar_month_outlined, st(context, 'period.month'), money(revenue['month'])),
        _tile(Icons.event_note_outlined, st(context, 'period.year'), money(revenue['year'])),
      ]),
      const SizedBox(height: AppSpacing.sm),
      _chart(ChartPoint.listFrom(series['revenue']), (v) => sharedMoney(v, null)),
      const SizedBox(height: AppSpacing.lg),
      _title(context, 'pro.dash.bookings'),
      _grid([
        _tile(Icons.assignment_outlined, st(context, 'pro.dash.bookings.total'), '${_n(bookings['total']).toInt()}'),
        _tile(Icons.hourglass_empty, st(context, 'pro.dash.bookings.pending'), '${_n(bookings['pending']).toInt()}', color: AppColors.warning),
        _tile(Icons.play_circle_outline, st(context, 'pro.dash.bookings.confirmed'), '${_n(bookings['confirmed']).toInt()}'),
        _tile(Icons.check_circle_outline, st(context, 'pro.dash.bookings.completed'), '${_n(bookings['completed']).toInt()}', color: AppColors.success),
        _tile(Icons.cancel_outlined, st(context, 'pro.dash.bookings.cancelled'), '${_n(bookings['cancelled']).toInt()}', color: AppColors.danger),
        _tile(
          Icons.star_border,
          st(context, 'pro.dash.rating'),
          rating > 0 ? rating.toStringAsFixed(1) : '—',
          caption: '${_n(stats['reviews_count']).toInt()}',
          color: AppColors.gold,
        ),
      ]),
      const SizedBox(height: AppSpacing.sm),
      _chart(ChartPoint.listFrom(series['bookings']), null),
    ];
  }

  Widget _chart(List<ChartPoint> points, String Function(num)? format) {
    return UiCard(
      padding: const EdgeInsets.all(AppSpacing.md),
      child: points.isEmpty
          ? const SizedBox(height: 40)
          : MiniBarChart(
              points: points,
              color: AppColors.primary,
              formatValue: format,
            ),
    );
  }

  Widget _title(BuildContext context, String key) {
    return Padding(
      padding: const EdgeInsets.only(bottom: AppSpacing.sm),
      child: Text(
        st(context, key),
        style: AppTheme.textStyle(
          context,
          fontSize: 16,
          fontWeight: FontWeight.w800,
          color: AppColors.navy,
        ),
      ),
    );
  }

  Widget _tile(
    IconData icon,
    String label,
    String value, {
    String? caption,
    Color color = AppColors.primary,
  }) {
    return UiStatTile(
      icon: icon,
      label: label,
      value: value,
      caption: caption,
      color: color,
    );
  }

  Widget _grid(List<Widget> items) => UiStatGrid(tiles: items);
}

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../../shared/shared_api.dart';
import '../../../shared/shared_strings.dart';
import '../../../shared/ui/ui_kit.dart';
import '../../../shared/widgets/mini_bar_chart.dart';
import '../../../shared/widgets/period_filter.dart';
import '../../services/auth_service.dart';
import '../../themes/agent_colors.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import 'agent_profile_view.dart';

/// Home of the agent space: listing counters, activity, visit requests, and a
/// chart of the requests received, all for the period picked at the top
/// (today, this month, this year, custom range). Figures come from
/// `GET agent/stats`.
class AgentDashboardView extends StatefulWidget {
  const AgentDashboardView({super.key, this.onOpenListings, this.onOpenVisits});

  final VoidCallback? onOpenListings;
  final VoidCallback? onOpenVisits;

  @override
  State<AgentDashboardView> createState() => _AgentDashboardViewState();
}

class _AgentDashboardViewState extends State<AgentDashboardView> {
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
        'agent/stats',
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
    final name = context.watch<AuthService>().currentUser?.name ?? '';
    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(
          AppSpacing.page,
          AppSpacing.lg,
          AppSpacing.page,
          AppSpacing.xxl,
        ),
        children: [
          _hero(context, name),
          const SizedBox(height: AppSpacing.lg),
          PeriodFilterBar(
            value: _period,
            onChanged: (value) {
              setState(() => _period = value);
              _load();
            },
          ),
          const SizedBox(height: AppSpacing.lg),
          if (_loading && _stats == null)
            const Padding(
              padding: EdgeInsets.all(40),
              child: Center(child: CircularProgressIndicator()),
            )
          else if (_error != null && _stats == null)
            _errorBox(context)
          else
            ..._content(context),
        ],
      ),
    );
  }

  Widget _hero(BuildContext context, String name) {
    return Container(
      padding: const EdgeInsets.all(AppSpacing.lg),
      decoration: BoxDecoration(
        gradient: AgentColors.gradient,
        borderRadius: BorderRadius.circular(AppRadius.card),
      ),
      child: Row(
        children: [
          const CircleAvatar(
            radius: 26,
            backgroundColor: Colors.white24,
            child: Icon(Icons.apartment_rounded, color: Colors.white, size: 28),
          ),
          const SizedBox(width: AppSpacing.md),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  st(context, 'agent.dash.title'),
                  style: AppTheme.textStyle(
                    context,
                    color: Colors.white70,
                    fontSize: 13,
                  ),
                ),
                Text(
                  name,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: AppTheme.textStyle(
                    context,
                    color: Colors.white,
                    fontSize: 20,
                    fontWeight: FontWeight.w800,
                  ),
                ),
              ],
            ),
          ),
          IconButton(
            tooltip: st(context, 'agent.dash.profileHint'),
            icon: const Icon(Icons.manage_accounts_outlined, color: Colors.white),
            onPressed: () => Navigator.of(context).push(
              MaterialPageRoute<void>(builder: (_) => const AgentProfileView()),
            ),
          ),
        ],
      ),
    );
  }

  Widget _errorBox(BuildContext context) {
    return UiCard(
      child: Column(
        children: [
          Text(_error!, textAlign: TextAlign.center),
          const SizedBox(height: AppSpacing.md),
          FilledButton(onPressed: _load, child: Text(st(context, 'shared.retry'))),
        ],
      ),
    );
  }

  List<Widget> _content(BuildContext context) {
    final stats = _stats ?? <String, dynamic>{};
    final listings = _map(stats['listings']);
    final visits = _map(stats['visits']);
    final series = ChartPoint.listFrom(_map(stats['series'])['requests']);

    return [
      _section(context, 'agent.dash.listings'),
      _grid([
        _stat(Icons.home_work_outlined, st(context, 'agent.dash.total'), _n(listings['total']), onTap: widget.onOpenListings),
        _stat(Icons.check_circle_outline, st(context, 'agent.dash.active'), _n(listings['active']), onTap: widget.onOpenListings),
        _stat(Icons.hourglass_empty, st(context, 'agent.dash.pending'), _n(listings['pending']), onTap: widget.onOpenListings),
        _stat(Icons.sell_outlined, st(context, 'agent.dash.sold'), _n(listings['sold']), onTap: widget.onOpenListings),
        _stat(Icons.key_outlined, st(context, 'agent.dash.rented'), _n(listings['rented']), onTap: widget.onOpenListings),
        _stat(Icons.visibility_outlined, st(context, 'agent.dash.views'), _n(stats['views_total'])),
      ]),
      const SizedBox(height: AppSpacing.xl),
      _section(context, 'agent.dash.activity'),
      _grid([
        _stat(Icons.mail_outline, st(context, 'agent.dash.contacts'), _n(stats['contact_requests']), onTap: widget.onOpenVisits),
        _stat(Icons.groups_outlined, st(context, 'agent.dash.interested'), _n(stats['interested_clients'])),
        _stat(Icons.favorite_border, st(context, 'agent.dash.favorites'), _n(stats['favorites_received'])),
        _stat(Icons.star_border, st(context, 'agent.dash.reviews'), _n(stats['reviews_count']), caption: _ratingLabel(stats['rating_avg'])),
      ]),
      const SizedBox(height: AppSpacing.xl),
      _section(context, 'agent.dash.visits'),
      _grid([
        _stat(Icons.event_outlined, st(context, 'agent.dash.visits'), _n(visits['requested']), onTap: widget.onOpenVisits),
        _stat(Icons.pending_actions_outlined, st(context, 'agent.dash.visits.pending'), _n(visits['pending']), onTap: widget.onOpenVisits),
        _stat(Icons.event_available_outlined, st(context, 'agent.dash.visits.accepted'), _n(visits['accepted'])),
        _stat(Icons.event_busy_outlined, st(context, 'agent.dash.visits.declined'), _n(visits['declined'])),
      ]),
      const SizedBox(height: AppSpacing.xl),
      _section(context, 'agent.dash.chart'),
      UiCard(
        padding: const EdgeInsets.all(AppSpacing.md),
        child: series.isEmpty
            ? const SizedBox(height: 60)
            : MiniBarChart(points: series, color: AgentColors.primary),
      ),
    ];
  }

  String? _ratingLabel(Object? value) {
    final rating = _n(value);
    return rating > 0 ? '★ ${rating.toStringAsFixed(1)}' : null;
  }

  Widget _section(BuildContext context, String key) {
    return Padding(
      padding: const EdgeInsets.only(bottom: AppSpacing.md),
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

  Widget _stat(
    IconData icon,
    String label,
    num value, {
    String? caption,
    VoidCallback? onTap,
  }) {
    return UiStatTile(
      icon: icon,
      label: label,
      value: value % 1 == 0 ? '${value.toInt()}' : value.toStringAsFixed(1),
      caption: caption,
      color: AgentColors.primary,
      onTap: onTap,
    );
  }

  Widget _grid(List<Widget> items) => UiStatGrid(tiles: items);
}

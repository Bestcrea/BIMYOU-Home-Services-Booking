import 'dart:async';

import 'package:flutter/material.dart';

import '../../pro/themes/agent_colors.dart';
import '../../themes/colors.dart';
import '../../themes/theme.dart';
import '../../utils/components/state_views.dart';
import '../shared_api.dart';
import '../shared_nav.dart';
import '../shared_strings.dart';
import '../ui/ui_kit.dart';
import 'agent_detail_view.dart';

/// Directory of the verified real-estate agents, with a search box
/// (name or agency). Reads `GET agents`.
class AgentsView extends StatefulWidget {
  const AgentsView({super.key, required this.nav});

  final SharedNav nav;

  @override
  State<AgentsView> createState() => _AgentsViewState();
}

class _AgentsViewState extends State<AgentsView> {
  final TextEditingController _search = TextEditingController();
  Timer? _debounce;
  List<Map<String, dynamic>> _agents = <Map<String, dynamic>>[];
  bool _loading = true;
  String? _error;
  String _query = '';
  int _ticket = 0;

  String get _lang => Localizations.localeOf(context).languageCode;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _search.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    final ticket = ++_ticket;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final body = await SharedApi.get(
        'agents',
        lang: _lang,
        query: _query.isEmpty ? null : <String, String>{'q': _query},
      );
      final data = body['data'];
      if (!mounted || ticket != _ticket) return;
      setState(() {
        _agents = data is List
            ? data.whereType<Map<String, dynamic>>().toList()
            : <Map<String, dynamic>>[];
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

  void _onChanged(String value) {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 350), () {
      final next = value.trim();
      if (next == _query) return;
      _query = next;
      _load();
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(title: Text(st(context, 'agents.title'))),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 4, 16, 8),
            child: TextField(
              controller: _search,
              onChanged: _onChanged,
              textInputAction: TextInputAction.search,
              decoration: InputDecoration(
                hintText: st(context, 'agents.search'),
                prefixIcon: const Icon(Icons.search_rounded),
              ),
            ),
          ),
          Expanded(
            child: _loading
                ? const LoadingView()
                : _error != null
                    ? ErrorRetryView(message: _error!, onRetry: _load)
                    : _agents.isEmpty
                        ? RefreshIndicator(
                            onRefresh: _load,
                            child: EmptyStateView(
                              icon: Icons.apartment_outlined,
                              title: st(context, 'agents.title'),
                              message: st(context, 'chat.noResult'),
                            ),
                          )
                        : RefreshIndicator(
                            onRefresh: _load,
                            child: ListView.separated(
                              physics: const AlwaysScrollableScrollPhysics(),
                              padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
                              itemCount: _agents.length,
                              separatorBuilder: (_, _) => const SizedBox(height: 12),
                              itemBuilder: (context, index) => _tile(context, _agents[index]),
                            ),
                          ),
          ),
        ],
      ),
    );
  }

  Widget _tile(BuildContext context, Map<String, dynamic> agent) {
    final avatar = agent['avatar_url'];
    final name = '${agent['name'] ?? ''}';
    final agency = '${agent['agency_name'] ?? ''}';
    final city = '${agent['city'] ?? ''}';
    final rating = agent['rating_avg'] is num ? (agent['rating_avg'] as num).toDouble() : 0.0;
    final count = agent['listings_count'];
    return UiCard(
      shadow: true,
      padding: const EdgeInsets.all(12),
      onTap: () {
        final id = agent['id'];
        if (id is! num) return;
        Navigator.of(context).push(
          MaterialPageRoute<void>(
            builder: (_) => AgentDetailView(agentId: id.toInt(), nav: widget.nav),
          ),
        );
      },
      child: Row(
        children: [
          CircleAvatar(
            radius: 30,
            backgroundColor: AgentColors.soft,
            foregroundImage: avatar is String && avatar.isNotEmpty ? NetworkImage(avatar) : null,
            onForegroundImageError: avatar is String && avatar.isNotEmpty ? (_, _) {} : null,
            child: Text(
              name.isEmpty ? '?' : String.fromCharCode(name.runes.first).toUpperCase(),
              style: AppTheme.textStyle(
                context,
                fontSize: 22,
                fontWeight: FontWeight.w800,
                color: AgentColors.primary,
              ),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  name,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: AppTheme.textStyle(
                    context,
                    fontSize: 16,
                    fontWeight: FontWeight.w800,
                    color: AppColors.navy,
                  ),
                ),
                if (agency.isNotEmpty)
                  Padding(
                    padding: const EdgeInsets.only(top: 2),
                    child: UiMeta(icon: Icons.apartment_outlined, text: agency),
                  ),
                if (city.isNotEmpty)
                  Padding(
                    padding: const EdgeInsets.only(top: 2),
                    child: UiMeta(icon: Icons.place_outlined, text: city),
                  ),
                const SizedBox(height: 6),
                Wrap(
                  spacing: 8,
                  runSpacing: 4,
                  children: [
                    if (count is num)
                      UiStatusPill(
                        label: '${count.toInt()} ${st(context, 'agents.listings')}',
                        color: AgentColors.primary,
                      ),
                    if (rating > 0)
                      UiStatusPill(
                        label: '★ ${rating.toStringAsFixed(1)}',
                        color: AppColors.gold,
                      ),
                  ],
                ),
              ],
            ),
          ),
          const Icon(Icons.chevron_right, color: AppColors.textSecondary),
        ],
      ),
    );
  }
}

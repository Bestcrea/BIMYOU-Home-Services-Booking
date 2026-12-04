import 'package:flutter/material.dart';

import '../../themes/colors.dart';
import '../../themes/theme.dart';
import '../../utils/components/state_views.dart';
import '../shared_api.dart';
import '../shared_nav.dart';
import '../shared_strings.dart';
import '../agents/agent_detail_view.dart';
import '../ui/ui_kit.dart';

/// Everything the client saved, in one place and saved on the account (so the
/// website shows the same list): services, professionals, listings, agents.
/// Reads `GET favorites`; the heart removes with `POST favorites/toggle`.
class FavoritesHubView extends StatefulWidget {
  const FavoritesHubView({super.key, required this.nav});

  final SharedNav nav;

  @override
  State<FavoritesHubView> createState() => _FavoritesHubViewState();
}

class _FavoritesHubViewState extends State<FavoritesHubView> {
  static const List<String> _kinds = <String>[
    'services',
    'professionals',
    'properties',
    'agents',
  ];
  // API type names used by `favorites/toggle`.
  static const Map<String, String> _toggleType = <String, String>{
    'services': 'service',
    'professionals': 'professional',
    'properties': 'property',
    'agents': 'agent',
  };

  int _index = 0;
  final Map<String, List<Map<String, dynamic>>> _data = <String, List<Map<String, dynamic>>>{};
  bool _loading = true;
  String? _error;

  String get _lang => Localizations.localeOf(context).languageCode;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final body = await SharedApi.get('favorites', lang: _lang);
      final data = body['data'];
      final next = <String, List<Map<String, dynamic>>>{};
      for (final kind in _kinds) {
        final list = data is Map<String, dynamic> ? data[kind] : null;
        next[kind] = list is List
            ? list.whereType<Map<String, dynamic>>().toList()
            : <Map<String, dynamic>>[];
      }
      if (!mounted) return;
      setState(() {
        _data
          ..clear()
          ..addAll(next);
        _loading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _error = stError(context, e);
      });
    }
  }

  int _idOf(String kind, Map<String, dynamic> item) {
    final value = item['id'];
    return value is num ? value.toInt() : 0;
  }

  Future<void> _remove(String kind, Map<String, dynamic> item) async {
    final id = _idOf(kind, item);
    try {
      await SharedApi.post(
        'favorites/toggle',
        body: <String, dynamic>{'type': _toggleType[kind], 'id': id},
        lang: _lang,
      );
      if (!mounted) return;
      setState(() => _data[kind]?.removeWhere((entry) => _idOf(kind, entry) == id));
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(stError(context, e))),
      );
    }
  }

  void _open(String kind, Map<String, dynamic> item) {
    final id = _idOf(kind, item);
    switch (kind) {
      case 'services':
        final pro = item['tradesperson'];
        final userId = pro is Map<String, dynamic> && pro['id'] is num
            ? (pro['id'] as num).toInt()
            : 0;
        if (userId > 0) widget.nav.openProfessional(context, userId);
      case 'professionals':
        widget.nav.openProfessional(context, id);
      case 'properties':
        widget.nav.openProperty(context, id);
      case 'agents':
        Navigator.of(context).push(
          MaterialPageRoute<void>(
            builder: (_) => AgentDetailView(agentId: id, nav: widget.nav),
          ),
        );
    }
  }

  String _title(String kind, Map<String, dynamic> item) =>
      '${item[kind == 'services' || kind == 'properties' ? 'title' : 'name'] ?? ''}';

  String _subtitle(String kind, Map<String, dynamic> item) {
    switch (kind) {
      case 'services':
        final pro = item['tradesperson'];
        final who = pro is Map<String, dynamic> ? '${pro['name'] ?? ''}' : '';
        final total = item['total_price'];
        final price = total is num ? sharedMoney(total, null) : '';
        return [who, price].where((part) => part.isNotEmpty).join(' · ');
      case 'professionals':
        return '${item['city'] ?? ''}';
      case 'properties':
        final price = item['price'];
        final money = price is num ? sharedMoney(price, item['currency'] as String?) : '';
        return [money, '${item['city'] ?? ''}'].where((part) => part.isNotEmpty).join(' · ');
      default:
        return [
          '${item['agency_name'] ?? ''}',
          '${item['city'] ?? ''}',
        ].where((part) => part.isNotEmpty).join(' · ');
    }
  }

  String? _image(String kind, Map<String, dynamic> item) {
    final value = switch (kind) {
      'services' || 'properties' => item['cover_url'] ?? item['cover'],
      _ => item['avatar_url'],
    };
    return value is String && value.isNotEmpty ? value : null;
  }

  IconData _fallbackIcon(String kind) => switch (kind) {
        'services' => Icons.handyman_outlined,
        'properties' => Icons.home_work_outlined,
        'agents' => Icons.apartment_outlined,
        _ => Icons.person_outline,
      };

  Widget _list(BuildContext context, String kind) {
    final items = _data[kind] ?? <Map<String, dynamic>>[];
    if (items.isEmpty) {
      return RefreshIndicator(
        onRefresh: _load,
        child: EmptyStateView(
          icon: Icons.favorite_border_rounded,
          title: st(context, 'fav.hub.$kind'),
          message: st(context, 'fav.hub.empty'),
        ),
      );
    }
    final list = ListView.separated(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
      itemCount: items.length,
      separatorBuilder: (_, _) => const SizedBox(height: 12),
      itemBuilder: (context, index) {
        final item = items[index];
        final image = _image(kind, item);
        final subtitle = _subtitle(kind, item);
        final fallback = ColoredBox(
          color: AppColors.blueTint,
          child: Icon(_fallbackIcon(kind), color: AppColors.primary),
        );
        return UiCard(
          padding: const EdgeInsets.all(10),
          onTap: () => _open(kind, item),
          child: Row(
            children: [
              ClipRRect(
                borderRadius: BorderRadius.circular(16),
                child: SizedBox(
                  width: 72,
                  height: 72,
                  child: image == null
                      ? fallback
                      : Image.network(
                          image,
                          fit: BoxFit.cover,
                          errorBuilder: (_, _, _) => fallback,
                        ),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      _title(kind, item),
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: AppTheme.textStyle(
                        context,
                        fontSize: 15.5,
                        fontWeight: FontWeight.w700,
                        color: AppColors.navy,
                        height: 1.3,
                      ),
                    ),
                    if (subtitle.isNotEmpty) ...[
                      const SizedBox(height: 4),
                      Text(
                        subtitle,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: AppTheme.textStyle(
                          context,
                          fontSize: 13,
                          color: AppColors.textSecondary,
                          height: 1.3,
                        ),
                      ),
                    ],
                  ],
                ),
              ),
              const SizedBox(width: 6),
              Material(
                color: AppColors.blueTint,
                shape: const CircleBorder(),
                child: IconButton(
                  tooltip: st(context, 'fav.hub.remove'),
                  icon: const Icon(Icons.favorite, color: AppColors.danger),
                  onPressed: () => _remove(kind, item),
                ),
              ),
            ],
          ),
        );
      },
    );
    return RefreshIndicator(onRefresh: _load, child: list);
  }

  @override
  Widget build(BuildContext context) {
    final kind = _kinds[_index];
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(title: Text(st(context, 'fav.hub.title'))),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.only(top: 4, bottom: 8),
            child: UiFilterChips(
              labels: [for (final k in _kinds) st(context, 'fav.hub.$k')],
              counts: [for (final k in _kinds) _data[k]?.length ?? 0],
              selectedIndex: _index,
              onSelected: (value) => setState(() => _index = value),
            ),
          ),
          Expanded(
            child: _loading
                ? const LoadingView()
                : _error != null
                    ? ErrorRetryView(message: _error!, onRetry: _load)
                    : _list(context, kind),
          ),
        ],
      ),
    );
  }
}

import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../pro/themes/agent_colors.dart';
import '../../themes/colors.dart';
import '../../themes/theme.dart';
import '../../utils/components/state_views.dart';
import '../chat/chat_inbox_view.dart';
import '../shared_api.dart';
import '../shared_nav.dart';
import '../shared_strings.dart';
import '../ui/ui_kit.dart';

/// Public page of a real-estate agent: contact (message, WhatsApp, call),
/// favourite heart, presentation, their published listings and the verified
/// reviews, with the form to leave one (only clients whose visit request the
/// agent accepted can; the server decides and says why when refused).
class AgentDetailView extends StatefulWidget {
  const AgentDetailView({super.key, required this.agentId, required this.nav});

  final int agentId;
  final SharedNav nav;

  @override
  State<AgentDetailView> createState() => _AgentDetailViewState();
}

class _AgentDetailViewState extends State<AgentDetailView> {
  Map<String, dynamic>? _agent;
  List<Map<String, dynamic>> _listings = <Map<String, dynamic>>[];
  List<Map<String, dynamic>> _reviews = <Map<String, dynamic>>[];
  bool _loading = true;
  bool _favorite = false;
  bool _signedIn = false;
  String? _error;

  String get _lang => Localizations.localeOf(context).languageCode;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  List<Map<String, dynamic>> _maps(Object? value) =>
      value is List ? value.whereType<Map<String, dynamic>>().toList() : <Map<String, dynamic>>[];

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final id = widget.agentId;
      final signedIn = await SharedApi.hasToken();
      final agentBody = await SharedApi.get('agents/$id', lang: _lang);
      final data = agentBody['data'];
      if (data is! Map<String, dynamic>) throw SharedApiException('error');

      var listings = <Map<String, dynamic>>[];
      var reviews = <Map<String, dynamic>>[];
      var favorite = false;
      try {
        final list = await SharedApi.get(
          'properties',
          lang: _lang,
          query: <String, String>{'agent_id': '$id', 'per_page': '10'},
        );
        listings = _maps(list['data']);
        final review = await SharedApi.get('agents/$id/reviews', lang: _lang);
        reviews = _maps(review['data']);
        if (signedIn) {
          final ids = await SharedApi.get('favorites/ids', lang: _lang);
          final all = ids['data'];
          final agents = all is Map<String, dynamic> ? all['agent'] : null;
          favorite = agents is List && agents.any((value) => value == id);
        }
      } catch (_) {
        // The extras are optional: the agent card alone is still useful.
      }
      if (!mounted) return;
      setState(() {
        _agent = data;
        _listings = listings;
        _reviews = reviews;
        _favorite = favorite;
        _signedIn = signedIn;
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

  void _toast(String text) =>
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(text)));

  Future<bool> _needSignIn() async {
    if (_signedIn) return false;
    _toast(st(context, 'agents.signIn'));
    return true;
  }

  Future<void> _toggleFavorite() async {
    if (await _needSignIn() || !mounted) return;
    try {
      final body = await SharedApi.post(
        'favorites/toggle',
        body: <String, dynamic>{'type': 'agent', 'id': widget.agentId},
        lang: _lang,
      );
      if (!mounted) return;
      setState(() => _favorite = body['is_favorite'] == true);
    } catch (e) {
      if (mounted) _toast(stError(context, e));
    }
  }

  Future<void> _message() async {
    if (await _needSignIn() || !mounted) return;
    await ChatLauncher.open(context, userId: widget.agentId);
  }

  Future<void> _open(Uri uri) async {
    final failed = st(context, 'menu.openFailed');
    var ok = false;
    try {
      ok = await launchUrl(uri, mode: LaunchMode.externalApplication);
    } catch (_) {
      ok = false;
    }
    if (!ok && mounted) _toast(failed);
  }

  Future<void> _writeReview() async {
    if (await _needSignIn() || !mounted) return;
    final result = await showModalBottomSheet<_ReviewDraft>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (_) => const _ReviewSheet(),
    );
    if (result == null || !mounted) return;
    try {
      await SharedApi.post(
        'agents/${widget.agentId}/reviews',
        body: <String, dynamic>{
          'rating': result.rating,
          if (result.comment.isNotEmpty) 'comment': result.comment,
        },
        lang: _lang,
      );
      if (!mounted) return;
      _toast(st(context, 'agents.review.thanks'));
      _load();
    } catch (e) {
      // 403 (no accepted visit) and 422 (already reviewed) carry the reason.
      if (mounted) _toast(stError(context, e));
    }
  }

  @override
  Widget build(BuildContext context) {
    final agent = _agent;
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: Text(agent?['name'] as String? ?? st(context, 'agents.title')),
        actions: [
          if (agent != null)
            IconButton(
              tooltip: st(context, 'fav.hub.remove'),
              icon: Icon(
                _favorite ? Icons.favorite : Icons.favorite_border,
                color: _favorite ? AppColors.danger : null,
              ),
              onPressed: _toggleFavorite,
            ),
        ],
      ),
      body: _loading
          ? const LoadingView()
          : _error != null || agent == null
              ? ErrorRetryView(message: _error ?? '', onRetry: _load)
              : _content(context, agent),
    );
  }

  Widget _heading(BuildContext context, String text) {
    return Text(
      text,
      style: AppTheme.textStyle(
        context,
        fontSize: 17,
        fontWeight: FontWeight.w800,
        color: AppColors.navy,
      ),
    );
  }

  Widget _action(IconData icon, String label, VoidCallback onTap, {bool filled = false, bool expand = false}) {
    final style = filled
        ? FilledButton.styleFrom(
            backgroundColor: AgentColors.primary,
            minimumSize: Size(expand ? double.infinity : 0, 46),
          )
        : OutlinedButton.styleFrom(
            foregroundColor: AgentColors.primary,
            side: const BorderSide(color: AgentColors.primary),
            minimumSize: Size(expand ? double.infinity : 0, 46),
          );
    return filled
        ? FilledButton.icon(onPressed: onTap, style: style, icon: Icon(icon), label: Text(label))
        : OutlinedButton.icon(onPressed: onTap, style: style, icon: Icon(icon), label: Text(label));
  }

  Widget _content(BuildContext context, Map<String, dynamic> agent) {
    final avatar = agent['avatar_url'];
    final name = '${agent['name'] ?? ''}';
    final agency = '${agent['agency_name'] ?? ''}';
    final city = '${agent['city'] ?? ''}';
    final bio = '${agent['bio'] ?? ''}';
    final rating = agent['rating_avg'] is num ? (agent['rating_avg'] as num).toDouble() : 0.0;
    final phone = '${agent['phone'] ?? ''}'.replaceAll(RegExp(r'[^0-9+]'), '');
    final whatsapp = '${agent['whatsapp'] ?? ''}'.replaceAll(RegExp(r'[^0-9]'), '');

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(16),
        children: [
          Container(
            padding: const EdgeInsets.all(18),
            decoration: BoxDecoration(
              gradient: AgentColors.gradient,
              borderRadius: BorderRadius.circular(24),
            ),
            child: Column(
              children: [
                Row(
                  children: [
                    CircleAvatar(
                      radius: 38,
                      backgroundColor: Colors.white24,
                      foregroundImage: avatar is String && avatar.isNotEmpty ? NetworkImage(avatar) : null,
                      onForegroundImageError: avatar is String && avatar.isNotEmpty ? (_, _) {} : null,
                      child: Text(
                        name.isEmpty ? '?' : String.fromCharCode(name.runes.first).toUpperCase(),
                        style: AppTheme.textStyle(
                          context,
                          fontSize: 28,
                          fontWeight: FontWeight.w800,
                          color: Colors.white,
                        ),
                      ),
                    ),
                    const SizedBox(width: 14),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            name,
                            style: AppTheme.textStyle(
                              context,
                              fontSize: 20,
                              fontWeight: FontWeight.w800,
                              color: Colors.white,
                              height: 1.2,
                            ),
                          ),
                          if (agency.isNotEmpty)
                            Text(
                              agency,
                              style: AppTheme.textStyle(context, fontSize: 14, color: Colors.white),
                            ),
                          if (city.isNotEmpty)
                            Text(
                              city,
                              style: AppTheme.textStyle(context, fontSize: 13, color: Colors.white70),
                            ),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 14),
                Container(
                  padding: const EdgeInsets.symmetric(vertical: 10),
                  decoration: BoxDecoration(
                    color: Colors.white.withValues(alpha: 0.14),
                    borderRadius: BorderRadius.circular(16),
                  ),
                  child: IntrinsicHeight(
                    child: Row(
                      children: [
                        Expanded(
                          child: _heroStat(
                            context,
                            rating > 0 ? rating.toStringAsFixed(1) : '—',
                            st(context, 'reviews.count', {'n': _reviews.length}),
                            star: rating > 0,
                          ),
                        ),
                        const VerticalDivider(width: 1, color: Colors.white24),
                        Expanded(
                          child: _heroStat(
                            context,
                            '${_listings.length}',
                            st(context, 'agents.listingsTitle'),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: 14),
          _action(Icons.chat_bubble_outline, st(context, 'chat.write.contact'), _message, filled: true, expand: true),
          if (whatsapp.isNotEmpty || phone.isNotEmpty) ...[
            const SizedBox(height: 8),
            Row(
              children: [
                if (whatsapp.isNotEmpty)
                  Expanded(
                    child: _action(
                      Icons.chat_outlined,
                      'WhatsApp',
                      () => _open(Uri.parse('https://wa.me/$whatsapp')),
                      expand: true,
                    ),
                  ),
                if (whatsapp.isNotEmpty && phone.isNotEmpty) const SizedBox(width: 8),
                if (phone.isNotEmpty)
                  Expanded(
                    child: _action(
                      Icons.phone_outlined,
                      st(context, 'agents.call'),
                      () => _open(Uri(scheme: 'tel', path: phone)),
                      expand: true,
                    ),
                  ),
              ],
            ),
          ],
          if (bio.isNotEmpty) ...[
            const SizedBox(height: 16),
            UiCard(
              shadow: true,
              child: Text(
                bio,
                style: AppTheme.textStyle(context, fontSize: 14.5, color: AppColors.navy, height: 1.55),
              ),
            ),
          ],
          const SizedBox(height: 22),
          _heading(context, '${st(context, 'agents.listingsTitle')} (${_listings.length})'),
          const SizedBox(height: 10),
          if (_listings.isEmpty)
            UiCard(
              child: Text(
                st(context, 'agents.noListings'),
                style: const TextStyle(color: AppColors.textSecondary),
              ),
            )
          else
            for (final property in _listings)
              Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: UiCard(
                  shadow: true,
                  padding: const EdgeInsets.all(10),
                  onTap: () {
                    final id = property['id'];
                    if (id is num) widget.nav.openProperty(context, id.toInt());
                  },
                  child: Row(
                    children: [
                      ClipRRect(
                        borderRadius: BorderRadius.circular(14),
                        child: SizedBox(
                          width: 72,
                          height: 72,
                          child: property['cover_url'] is String
                              ? Image.network(
                                  property['cover_url'] as String,
                                  fit: BoxFit.cover,
                                  errorBuilder: (_, _, _) => const ColoredBox(
                                    color: AppColors.blueTint,
                                    child: Icon(Icons.home_work_outlined, color: AppColors.primary),
                                  ),
                                )
                              : const ColoredBox(
                                  color: AppColors.blueTint,
                                  child: Icon(Icons.home_work_outlined, color: AppColors.primary),
                                ),
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              '${property['title'] ?? ''}',
                              maxLines: 2,
                              overflow: TextOverflow.ellipsis,
                              style: AppTheme.textStyle(
                                context,
                                fontSize: 15,
                                fontWeight: FontWeight.w700,
                                color: AppColors.navy,
                                height: 1.25,
                              ),
                            ),
                            const SizedBox(height: 3),
                            if (property['price'] is num)
                              Text(
                                sharedMoney(property['price'] as num, property['currency'] as String?),
                                style: AppTheme.textStyle(
                                  context,
                                  fontSize: 14.5,
                                  fontWeight: FontWeight.w800,
                                  color: AppColors.primary,
                                ),
                              ),
                            if ('${property['city'] ?? ''}'.isNotEmpty)
                              UiMeta(icon: Icons.place_outlined, text: '${property['city']}'),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              ),
          const SizedBox(height: 22),
          Row(
            children: [
              Expanded(child: _heading(context, st(context, 'agents.reviews'))),
              TextButton.icon(
                onPressed: _writeReview,
                icon: const Icon(Icons.rate_review_outlined),
                label: Text(st(context, 'agents.review.write')),
              ),
            ],
          ),
          const SizedBox(height: 6),
          if (_reviews.isEmpty)
            UiCard(
              child: Text(
                st(context, 'agents.noReviews'),
                style: const TextStyle(color: AppColors.textSecondary),
              ),
            )
          else
            for (final review in _reviews)
              Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: UiCard(
                  padding: const EdgeInsets.all(14),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Expanded(
                            child: Text(
                              review['client'] is Map ? '${(review['client'] as Map)['name'] ?? ''}' : '',
                              style: AppTheme.textStyle(
                                context,
                                fontSize: 15,
                                fontWeight: FontWeight.w700,
                                color: AppColors.navy,
                              ),
                            ),
                          ),
                          if (review['verified'] == true)
                            Tooltip(
                              message: st(context, 'agents.review.verified'),
                              child: const Icon(Icons.verified, size: 18, color: AppColors.success),
                            ),
                          const SizedBox(width: 8),
                          Row(
                            mainAxisSize: MainAxisSize.min,
                            textDirection: TextDirection.ltr,
                            children: [
                              for (var i = 1; i <= 5; i++)
                                Icon(
                                  i <= ((review['rating'] is num) ? (review['rating'] as num).toInt() : 0)
                                      ? Icons.star_rounded
                                      : Icons.star_outline_rounded,
                                  size: 16,
                                  color: AppColors.gold,
                                ),
                            ],
                          ),
                        ],
                      ),
                      if ('${review['comment'] ?? ''}'.isNotEmpty)
                        Padding(
                          padding: const EdgeInsets.only(top: 6),
                          child: Text(
                            '${review['comment']}',
                            style: AppTheme.textStyle(context, fontSize: 14, color: AppColors.navy, height: 1.45),
                          ),
                        ),
                    ],
                  ),
                ),
              ),
        ],
      ),
    );
  }

  Widget _heroStat(BuildContext context, String value, String label, {bool star = false}) {
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Row(
          mainAxisSize: MainAxisSize.min,
          textDirection: TextDirection.ltr,
          children: [
            if (star) ...[
              const Icon(Icons.star_rounded, size: 18, color: AppColors.gold),
              const SizedBox(width: 4),
            ],
            Text(
              value,
              textDirection: TextDirection.ltr,
              style: AppTheme.textStyle(context, fontSize: 18, fontWeight: FontWeight.w800, color: Colors.white),
            ),
          ],
        ),
        Text(
          label,
          style: AppTheme.textStyle(context, fontSize: 12, color: Colors.white70),
        ),
      ],
    );
  }
}

class _ReviewDraft {
  const _ReviewDraft(this.rating, this.comment);

  final int rating;
  final String comment;
}

class _ReviewSheet extends StatefulWidget {
  const _ReviewSheet();

  @override
  State<_ReviewSheet> createState() => _ReviewSheetState();
}

class _ReviewSheetState extends State<_ReviewSheet> {
  int _rating = 5;
  final TextEditingController _comment = TextEditingController();

  @override
  void dispose() {
    _comment.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final inset = MediaQuery.of(context).viewInsets.bottom;
    return Padding(
      padding: EdgeInsets.fromLTRB(16, 0, 16, 16 + inset),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(
            st(context, 'agents.review.write'),
            style: AppTheme.textStyle(
              context,
              fontSize: 18,
              fontWeight: FontWeight.w800,
              color: AppColors.navy,
            ),
          ),
          const SizedBox(height: 8),
          Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              for (var i = 1; i <= 5; i++)
                IconButton(
                  onPressed: () => setState(() => _rating = i),
                  icon: Icon(
                    i <= _rating ? Icons.star_rounded : Icons.star_border_rounded,
                    size: 34,
                    color: AppColors.gold,
                  ),
                ),
            ],
          ),
          TextField(
            controller: _comment,
            minLines: 2,
            maxLines: 5,
            maxLength: 2000,
            decoration: InputDecoration(
              hintText: st(context, 'agents.review.comment'),
            ),
          ),
          const SizedBox(height: 8),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: AgentColors.primary),
            onPressed: () => Navigator.of(context).pop(
              _ReviewDraft(_rating, _comment.text.trim()),
            ),
            child: Text(st(context, 'agents.review.send')),
          ),
        ],
      ),
    );
  }
}

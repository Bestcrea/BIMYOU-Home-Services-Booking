import 'package:flutter/material.dart';

import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../../utils/components/state_views.dart';
import '../shared_api.dart';
import '../shared_strings.dart';
import '../ui/ui_kit.dart';

/// "My reviews" of a professional or an agent: the average, the spread of the
/// stars and every review received (10 per page). Reads the public endpoint
/// `tradespeople/{id}/reviews` or `agents/{id}/reviews`.
class ReviewsView extends StatefulWidget {
  const ReviewsView({
    super.key,
    required this.userId,
    required this.agent,
    this.accent = AppColors.primary,
    this.accentSoft = AppColors.blueTint,
  });

  final int userId;

  /// True for a real-estate agent, false for a professional.
  final bool agent;
  final Color accent;
  final Color accentSoft;

  @override
  State<ReviewsView> createState() => _ReviewsViewState();
}

class _ReviewsViewState extends State<ReviewsView> {
  final List<Map<String, dynamic>> _items = <Map<String, dynamic>>[];
  bool _loading = true;
  bool _loadingMore = false;
  String? _error;
  int _page = 1;
  int _lastPage = 1;
  int _total = 0;
  double? _metaAvg;

  String get _lang => Localizations.localeOf(context).languageCode;

  String get _path => widget.agent
      ? 'agents/${widget.userId}/reviews'
      : 'tradespeople/${widget.userId}/reviews';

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
      final body = await SharedApi.get(_path, lang: _lang);
      if (!mounted) return;
      _apply(body, reset: true);
      setState(() => _loading = false);
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _error = stError(context, e);
      });
    }
  }

  Future<void> _more() async {
    if (_loadingMore || _page >= _lastPage) return;
    setState(() => _loadingMore = true);
    try {
      final body = await SharedApi.get(
        _path,
        lang: _lang,
        query: <String, String>{'page': '${_page + 1}'},
      );
      if (!mounted) return;
      _apply(body, reset: false);
      setState(() => _loadingMore = false);
    } catch (e) {
      if (!mounted) return;
      setState(() => _loadingMore = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(stError(context, e))),
      );
    }
  }

  void _apply(Map<String, dynamic> body, {required bool reset}) {
    final data = body['data'];
    final meta = body['meta'];
    if (reset) _items.clear();
    if (data is List) {
      _items.addAll(data.whereType<Map<String, dynamic>>());
    }
    if (meta is Map<String, dynamic>) {
      _page = (meta['current_page'] as num?)?.toInt() ?? 1;
      _lastPage = (meta['last_page'] as num?)?.toInt() ?? 1;
      _total = (meta['total'] as num?)?.toInt() ?? _items.length;
      final avg = meta['rating_avg'];
      if (avg is num) _metaAvg = avg.toDouble();
    } else {
      _total = _items.length;
    }
  }

  int _stars(Map<String, dynamic> review) {
    final value = review['rating'];
    final n = value is num ? value.toInt() : 0;
    return n < 0 ? 0 : (n > 5 ? 5 : n);
  }

  double get _average {
    final fromMeta = _metaAvg;
    if (fromMeta != null && fromMeta > 0) return fromMeta;
    if (_items.isEmpty) return 0;
    final sum = _items.fold<int>(0, (s, r) => s + _stars(r));
    return sum / _items.length;
  }

  @override
  Widget build(BuildContext context) {
    final Widget body;
    if (_loading) {
      body = const LoadingView();
    } else if (_error != null) {
      body = ErrorRetryView(message: _error!, onRetry: _load);
    } else if (_items.isEmpty) {
      body = RefreshIndicator(
        onRefresh: _load,
        child: EmptyStateView(
          icon: Icons.star_outline_rounded,
          title: st(context, 'reviews.title'),
          message: st(context, 'reviews.empty'),
        ),
      );
    } else {
      body = RefreshIndicator(
        onRefresh: _load,
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.all(AppSpacing.page),
          children: [
            _summary(context),
            const SizedBox(height: AppSpacing.lg),
            for (final review in _items)
              Padding(
                padding: const EdgeInsets.only(bottom: AppSpacing.md),
                child: _card(context, review),
              ),
            if (_page < _lastPage)
              Center(
                child: _loadingMore
                    ? const Padding(
                        padding: EdgeInsets.all(AppSpacing.md),
                        child: CircularProgressIndicator(),
                      )
                    : TextButton(
                        onPressed: _more,
                        child: Text(st(context, 'reviews.more')),
                      ),
              ),
          ],
        ),
      );
    }
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(title: Text(st(context, 'reviews.title'))),
      body: SafeArea(child: body),
    );
  }

  Widget _stars5(int filled, {double size = 18}) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      textDirection: TextDirection.ltr,
      children: [
        for (var i = 1; i <= 5; i++)
          Icon(
            i <= filled ? Icons.star_rounded : Icons.star_outline_rounded,
            size: size,
            color: AppColors.gold,
          ),
      ],
    );
  }

  Widget _summary(BuildContext context) {
    final counts = List<int>.filled(6, 0);
    for (final r in _items) {
      counts[_stars(r)]++;
    }
    final maxCount = counts.skip(1).fold<int>(1, (m, c) => c > m ? c : m);
    final avg = _average;
    return UiCard(
      shadow: true,
      padding: const EdgeInsets.all(AppSpacing.lg),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Text(
                avg.toStringAsFixed(1),
                textDirection: TextDirection.ltr,
                style: AppTheme.textStyle(
                  context,
                  fontSize: 40,
                  fontWeight: FontWeight.w800,
                  color: AppColors.navy,
                  height: 1.1,
                ),
              ),
              const SizedBox(height: 4),
              _stars5(avg.round()),
              const SizedBox(height: 6),
              Text(
                st(context, 'reviews.count', {'n': _total}),
                style: AppTheme.textStyle(
                  context,
                  fontSize: 12.5,
                  color: AppColors.textSecondary,
                ),
              ),
            ],
          ),
          const SizedBox(width: AppSpacing.xl),
          Expanded(
            child: Column(
              children: [
                for (var star = 5; star >= 1; star--)
                  Padding(
                    padding: const EdgeInsets.symmetric(vertical: 3),
                    child: Row(
                      textDirection: TextDirection.ltr,
                      children: [
                        SizedBox(
                          width: 12,
                          child: Text(
                            '$star',
                            style: const TextStyle(
                              fontSize: 12,
                              color: AppColors.textSecondary,
                            ),
                          ),
                        ),
                        const SizedBox(width: 6),
                        Expanded(
                          child: ClipRRect(
                            borderRadius: BorderRadius.circular(4),
                            child: LinearProgressIndicator(
                              value: counts[star] / maxCount,
                              minHeight: 6,
                              backgroundColor: widget.accentSoft,
                              valueColor: AlwaysStoppedAnimation<Color>(
                                widget.accent,
                              ),
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _card(BuildContext context, Map<String, dynamic> review) {
    final client = review['client'];
    final name = client is Map ? '${client['name'] ?? ''}'.trim() : '';
    final comment = '${review['comment'] ?? ''}'.trim();
    final verified = review['verified'] == true;
    final created = DateTime.tryParse('${review['created_at'] ?? ''}')?.toLocal();
    final initial = name.isEmpty
        ? '?'
        : String.fromCharCode(name.runes.first).toUpperCase();
    return UiCard(
      padding: const EdgeInsets.all(AppSpacing.md),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              CircleAvatar(
                radius: 20,
                backgroundColor: widget.accentSoft,
                child: Text(
                  initial,
                  style: AppTheme.textStyle(
                    context,
                    fontSize: 16,
                    fontWeight: FontWeight.w800,
                    color: widget.accent,
                  ),
                ),
              ),
              const SizedBox(width: AppSpacing.md),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      name.isEmpty ? st(context, 'chat.kind.client') : name,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: AppTheme.textStyle(
                        context,
                        fontSize: 15,
                        fontWeight: FontWeight.w700,
                        color: AppColors.navy,
                      ),
                    ),
                    if (created != null)
                      Text(
                        '${created.day.toString().padLeft(2, '0')}/'
                        '${created.month.toString().padLeft(2, '0')}/${created.year}',
                        textDirection: TextDirection.ltr,
                        style: const TextStyle(
                          fontSize: 12,
                          color: AppColors.textSecondary,
                        ),
                      ),
                  ],
                ),
              ),
              _stars5(_stars(review), size: 16),
            ],
          ),
          if (comment.isNotEmpty) ...[
            const SizedBox(height: AppSpacing.sm),
            Text(
              comment,
              style: AppTheme.textStyle(
                context,
                fontSize: 14,
                color: AppColors.navy,
                height: 1.45,
              ),
            ),
          ],
          if (verified) ...[
            const SizedBox(height: AppSpacing.sm),
            Row(
              children: [
                const Icon(Icons.verified_outlined, size: 16, color: AppColors.success),
                const SizedBox(width: 6),
                Expanded(
                  child: Text(
                    st(context, widget.agent ? 'agents.review.verified' : 'reviews.verifiedMission'),
                    style: const TextStyle(fontSize: 12, color: AppColors.success),
                  ),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }
}

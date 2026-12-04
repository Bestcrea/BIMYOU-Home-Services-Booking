import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../helper/extension/context_extension.dart';
import '../../l10n/l10n.dart';
import '../../models/service_category.dart';
import '../../models/tradesperson_summary.dart';
import '../../services/category_service.dart';
import '../../services/discovery_service.dart';
import '../../shared/ui/category_glyph.dart';
import '../../shared/ui/ui_kit.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../../utils/components/app_text_field.dart';
import '../../utils/components/choice_chip_bar.dart';
import '../../utils/components/location_field.dart';
import '../../utils/components/pro_card.dart';
import '../../utils/components/state_views.dart';
import '../booking/booking_form_view.dart';
import 'tradesperson_profile_view.dart';

/// Search/browse tradespeople near the device's current location, optionally
/// pre-filtered to one category (arriving from a home-screen category tile).
/// No map picker — see AGENTS.md: same "use current location" decision as
/// bimyou_provider, no Google Maps API key configured yet.
class DiscoveryView extends StatefulWidget {
  const DiscoveryView({super.key, this.initialCategory});

  final ServiceCategory? initialCategory;

  @override
  State<DiscoveryView> createState() => _DiscoveryViewState();
}

class _DiscoveryViewState extends State<DiscoveryView> {
  ServiceCategory? _category;
  double _radiusKm = 25;
  double? _lat;
  double? _lng;
  bool _locating = false;

  final _searchController = TextEditingController();

  /// Lower-cased text typed in the search field; filters the loaded results
  /// by name, service and bio (the API has no text search).
  String _query = '';

  /// Why we are not filtering by distance (permission denied, services off…).
  LocationResult? _locationProblem;

  @override
  void initState() {
    super.initState();
    _category = widget.initialCategory;
    WidgetsBinding.instance.addPostFrameCallback((_) async {
      final categories = context.read<CategoryService>();
      if (categories.items.isEmpty) await categories.load();
      if (!mounted) return;
      await _locate();
    });
  }

  @override
  void dispose() {
    _searchController.dispose();
    super.dispose();
  }

  Future<void> _locate() async {
    setState(() {
      _locating = true;
      _locationProblem = null;
    });

    final result = await resolveCurrentLocation();
    if (!mounted) return;

    setState(() {
      if (result.isOk) {
        _lat = result.lat;
        _lng = result.lng;
        _locationProblem = null;
      } else {
        _lat = null;
        _lng = null;
        _locationProblem = result;
      }
    });

    // Without a location the search still works: it just lists every pro.
    await _search();
    if (mounted) setState(() => _locating = false);
  }

  Future<void> _search() {
    return context.read<DiscoveryService>().search(
      categoryId: _category?.id,
      lat: _lat,
      lng: _lng,
      radiusKm: _lat != null ? _radiusKm : null,
    );
  }

  bool _matchesQuery(TradespersonSummary s) {
    if (_query.isEmpty) return true;
    final haystack = [
      s.name ?? '',
      s.bio ?? '',
      for (final service in s.services) service.category?.name ?? '',
    ].join(' ').toLowerCase();
    return haystack.contains(_query);
  }

  @override
  Widget build(BuildContext context) {
    final categories = context.watch<CategoryService>();
    final discovery = context.watch<DiscoveryService>();
    final problem = _locationProblem;
    final results = discovery.results;
    final visible = results.where(_matchesQuery).toList();

    final Widget body;
    if (_locating || (discovery.isSearching && results.isEmpty)) {
      body = const LoadingView();
    } else if (discovery.searchError != null && results.isEmpty) {
      body = RefreshIndicator(
        onRefresh: _search,
        child: ErrorRetryView(
          message: discovery.searchError!,
          onRetry: _search,
        ),
      );
    } else if (results.isEmpty) {
      body = RefreshIndicator(
        onRefresh: _search,
        child: EmptyStateView(
          message: _lat != null
              ? context.tr('discovery.empty.radius', {'km': _radiusKm.round()})
              : context.tr('discovery.empty.category'),
          icon: Icons.search_off,
        ),
      );
    } else if (visible.isEmpty) {
      body = RefreshIndicator(
        onRefresh: _search,
        child: EmptyStateView(
          message: context.tr('discovery.empty.no_match'),
          icon: Icons.search_off,
        ),
      );
    } else {
      body = RefreshIndicator(
        onRefresh: _search,
        child: ListView.separated(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.all(AppSpacing.lg),
          itemCount: visible.length,
          separatorBuilder: (_, _) => const SizedBox(height: AppSpacing.md),
          itemBuilder: (context, i) => _TradespersonCard(summary: visible[i]),
        ),
      );
    }

    // Real-estate categories list properties, not tradespeople: they are
    // reached from the home screen, not from these chips.
    final categoryList = categories.items
        .where((c) => !c.isRealEstate)
        .toList();
    final selectedIndex = _category == null
        ? 0
        : categoryList.indexWhere((c) => c.id == _category!.id) + 1;

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(title: Text(context.tr('discovery.title'))),
      body: SafeArea(
        child: Column(
          children: [
            if (problem != null)
              Container(
                width: double.infinity,
                color: AppColors.warning.withValues(alpha: 0.12),
                padding: const EdgeInsets.symmetric(
                  horizontal: AppSpacing.lg,
                  vertical: AppSpacing.sm,
                ),
                child: Wrap(
                  crossAxisAlignment: WrapCrossAlignment.center,
                  spacing: AppSpacing.sm,
                  children: [
                    Text(
                      context.tr('discovery.location.showing_all', {
                        'message': problem.message,
                      }),
                      style: const TextStyle(color: AppColors.warning),
                    ),
                    TextButton(
                      onPressed: _locating
                          ? null
                          : () async {
                              if (problem.needsSettings) {
                                await openLocationFix(problem);
                              } else {
                                await _locate();
                              }
                            },
                      child: Text(
                        problem.outcome == LocationOutcome.servicesOff
                            ? context.tr(
                                'common.location.open_location_settings',
                              )
                            : problem.outcome == LocationOutcome.deniedForever
                            ? context.tr('common.location.open_app_settings')
                            : context.tr('common.retry'),
                      ),
                    ),
                  ],
                ),
              ),
            AnimatedSize(
              duration: const Duration(milliseconds: 250),
              alignment: Alignment.topCenter,
              child: _category == null
                  ? const SizedBox(width: double.infinity)
                  : Padding(
                      padding: const EdgeInsetsDirectional.fromSTEB(
                        AppSpacing.lg,
                        AppSpacing.sm,
                        AppSpacing.lg,
                        0,
                      ),
                      child: _CategoryHeader(
                        key: ValueKey<int>(_category!.id),
                        kind: categoryIconKind(
                          _category!.slug,
                          _category!.name,
                        ),
                        label: _category!.name,
                      ),
                    ),
            ),
            Padding(
              padding: const EdgeInsetsDirectional.fromSTEB(
                AppSpacing.lg,
                AppSpacing.sm,
                AppSpacing.lg,
                0,
              ),
              child: AppTextField(
                label: context.tr('discovery.search.hint'),
                controller: _searchController,
                prefixIcon: Icons.search,
                textInputAction: TextInputAction.search,
                onChanged: (v) =>
                    setState(() => _query = v.trim().toLowerCase()),
                suffixIcon: _query.isEmpty
                    ? null
                    : IconButton(
                        tooltip: context.tr('discovery.search.clear'),
                        icon: const Icon(
                          Icons.close,
                          color: AppColors.textSecondary,
                        ),
                        onPressed: () {
                          _searchController.clear();
                          setState(() => _query = '');
                        },
                      ),
              ),
            ),
            ChoiceChipBar(
              labels: [
                context.tr('discovery.filter.all'),
                for (final c in categoryList) c.name,
              ],
              selectedIndex: selectedIndex < 0 ? 0 : selectedIndex,
              onSelected: (i) {
                setState(() => _category = i == 0 ? null : categoryList[i - 1]);
                _search();
              },
            ),
            if (_lat != null)
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: AppSpacing.lg),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      context.tr('discovery.radius.within', {
                        'km': _radiusKm.round(),
                      }),
                      style: const TextStyle(color: AppColors.textSecondary),
                    ),
                    Slider(
                      value: _radiusKm,
                      min: 5,
                      max: 100,
                      divisions: 19,
                      activeColor: AppColors.primary,
                      label: context.tr('discovery.radius.km', {
                        'km': _radiusKm.round(),
                      }),
                      onChanged: (v) => setState(() => _radiusKm = v),
                      onChangeEnd: (_) => _search(),
                    ),
                  ],
                ),
              ),
            SizedBox(
              height: 2,
              child: discovery.isSearching && !_locating
                  ? const LinearProgressIndicator(minHeight: 2)
                  : null,
            ),
            Expanded(child: body),
          ],
        ),
      ),
    );
  }
}

class _TradespersonCard extends StatelessWidget {
  const _TradespersonCard({required this.summary});

  final TradespersonSummary summary;

  @override
  Widget build(BuildContext context) {
    final name = summary.name ?? context.tr('discovery.card.fallback_name');
    final serviceNames = summary.services
        .map((s) => s.category?.name ?? '')
        .where((n) => n.isNotEmpty)
        .join(', ');
    final distance = summary.distanceKm;
    final bio = summary.bio;

    return ProCard(
      name: name,
      subtitle: serviceNames,
      city: distance == null
          ? null
          : context.tr('discovery.card.distance', {
              'km': distance.toStringAsFixed(1),
            }),
      description: bio,
      rating: (summary.ratingAvg ?? 0) > 0 ? summary.ratingAvg : null,
      actionLabel: context.tr('common.pro.book'),
      // Same booking form (and data) the profile screen opens. Guests are
      // asked to sign in first and then continue into the form.
      onAction: summary.services.isEmpty
          ? null
          : () => BookingFormView.open(
              context,
              tradespersonId: summary.id,
              tradespersonName: name,
              services: summary.services,
            ),
      onTap: () =>
          context.toPage<void>(TradespersonProfileView(userId: summary.id)),
    );
  }
}

/// Compact banner above the results: the category's website icon and name.
class _CategoryHeader extends StatelessWidget {
  const _CategoryHeader({super.key, required this.kind, required this.label});

  final String kind;
  final String label;

  @override
  Widget build(BuildContext context) {
    return UiCard(
      color: AppColors.blueTint,
      borderColor: AppColors.blueTint,
      padding: const EdgeInsets.all(AppSpacing.md),
      child: Row(
        children: [
          Container(
            width: 52,
            height: 52,
            decoration: BoxDecoration(
              color: AppColors.white,
              borderRadius: BorderRadius.circular(16),
            ),
            alignment: Alignment.center,
            child: CategoryGlyph(
              kind: kind,
              size: 28,
              color: AppColors.primary,
            ),
          ),
          const SizedBox(width: AppSpacing.md),
          Expanded(
            child: Text(
              label,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: AppTheme.textStyle(
                context,
                fontSize: 17,
                fontWeight: FontWeight.w800,
                color: AppColors.navy,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

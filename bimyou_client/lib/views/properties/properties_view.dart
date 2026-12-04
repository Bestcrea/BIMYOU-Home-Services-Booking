import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../helper/extension/context_extension.dart';
import '../../l10n/l10n.dart';
import '../../models/property.dart';
import '../../services/property_service.dart';
import '../../shared/ui/category_glyph.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../../utils/components/app_text_field.dart';
import '../../utils/components/choice_chip_bar.dart';
import '../../utils/components/property_card.dart';
import '../../utils/components/state_views.dart';
import 'property_detail_view.dart';
import 'property_filters_sheet.dart';

/// Real-estate listings: sale / rent switch, property type chips, text search
/// and a filter sheet (price, area, bedrooms, sort). Opened from the home
/// screen and from the "Land & Houses for Sale" category.
class PropertiesView extends StatefulWidget {
  const PropertiesView({
    super.key,
    this.initialListingType = PropertyKinds.sale,
    this.initialPropertyType,
  });

  /// `sale`, `rent` or null for both.
  final String? initialListingType;
  final String? initialPropertyType;

  @override
  State<PropertiesView> createState() => _PropertiesViewState();
}

class _PropertiesViewState extends State<PropertiesView> {
  final _searchController = TextEditingController();
  final _scrollController = ScrollController();

  String? _listingType;
  String? _propertyType;
  String _search = '';
  PropertyFilters _filters = const PropertyFilters();

  @override
  void initState() {
    super.initState();
    _listingType = widget.initialListingType;
    _propertyType = widget.initialPropertyType;
    _scrollController.addListener(_onScroll);
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  @override
  void dispose() {
    _scrollController.removeListener(_onScroll);
    _scrollController.dispose();
    _searchController.dispose();
    super.dispose();
  }

  PropertyQuery get _query => PropertyQuery(
    listingType: _listingType,
    propertyType: _propertyType,
    city: _filters.city,
    search: _search.isEmpty ? null : _search,
    minPrice: _filters.minPriceMinor,
    maxPrice: _filters.maxPriceMinor,
    minSurface: _filters.minSurface,
    bedrooms: _filters.bedrooms,
    sort: _filters.sort,
  );

  Future<void> _load() {
    if (!mounted) return Future<void>.value();
    return context.read<PropertyService>().load(_query);
  }

  void _onScroll() {
    if (!_scrollController.hasClients) return;
    final position = _scrollController.position;
    if (position.pixels >= position.maxScrollExtent - 400) {
      context.read<PropertyService>().loadMore();
    }
  }

  Future<void> _openFilters() async {
    final result = await showPropertyFiltersSheet(context, _filters);
    if (result == null || !mounted) return;
    setState(() => _filters = result);
    await _load();
  }

  @override
  Widget build(BuildContext context) {
    final service = context.watch<PropertyService>();
    final items = service.items;

    final listingLabels = [
      context.tr('properties.listing.all'),
      context.tr('properties.listing.sale'),
      context.tr('properties.listing.rent'),
    ];
    final listingIndex = switch (_listingType) {
      PropertyKinds.sale => 1,
      PropertyKinds.rent => 2,
      _ => 0,
    };
    final typeLabels = [
      context.tr('properties.type.all'),
      for (final t in PropertyKinds.types) context.tr('properties.type.$t'),
    ];
    final typeIndex = _propertyType == null
        ? 0
        : PropertyKinds.types.indexOf(_propertyType!) + 1;

    final Widget body;
    if (service.isLoading && items.isEmpty) {
      body = const LoadingView();
    } else if (service.error != null && items.isEmpty) {
      body = RefreshIndicator(
        onRefresh: _load,
        child: ErrorRetryView(message: service.error!, onRetry: _load),
      );
    } else if (items.isEmpty) {
      body = RefreshIndicator(
        onRefresh: _load,
        child: EmptyStateView(
          message: context.tr('properties.empty'),
          icon: Icons.home_work_outlined,
        ),
      );
    } else {
      body = RefreshIndicator(
        onRefresh: _load,
        child: ListView.separated(
          controller: _scrollController,
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.all(AppSpacing.lg),
          itemCount: items.length + (service.hasMore ? 1 : 0),
          separatorBuilder: (_, _) => const SizedBox(height: AppSpacing.md),
          itemBuilder: (context, i) {
            if (i >= items.length) {
              return const Padding(
                padding: EdgeInsets.all(AppSpacing.lg),
                child: LoadingView(),
              );
            }
            final property = items[i];
            return PropertyCard(
              property: property,
              onTap: () => context.toPage<void>(
                PropertyDetailView(propertyId: property.id, initial: property),
              ),
            );
          },
        ),
      );
    }

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: Text(context.tr('properties.title')),
        actions: [
          IconButton(
            tooltip: context.tr('properties.filters.button'),
            icon: Badge(
              isLabelVisible: _filters.isActive,
              smallSize: 8,
              backgroundColor: AppColors.gold,
              child: const Icon(Icons.tune),
            ),
            onPressed: _openFilters,
          ),
        ],
      ),
      body: SafeArea(
        child: Column(
          children: [
            const _PropertiesBanner(),
            Padding(
              padding: const EdgeInsetsDirectional.fromSTEB(
                AppSpacing.lg,
                AppSpacing.sm,
                AppSpacing.lg,
                0,
              ),
              child: AppTextField(
                label: context.tr('properties.search.hint'),
                controller: _searchController,
                prefixIcon: Icons.search,
                textInputAction: TextInputAction.search,
                onChanged: (value) => setState(() {}),
                onFieldSubmitted: (value) {
                  setState(() => _search = value.trim());
                  _load();
                },
                suffixIcon: _searchController.text.isEmpty
                    ? null
                    : IconButton(
                        tooltip: context.tr('properties.search.clear'),
                        icon: const Icon(
                          Icons.close,
                          color: AppColors.textSecondary,
                        ),
                        onPressed: () {
                          _searchController.clear();
                          setState(() => _search = '');
                          _load();
                        },
                      ),
              ),
            ),
            ChoiceChipBar(
              labels: listingLabels,
              selectedIndex: listingIndex,
              onSelected: (i) {
                setState(() {
                  _listingType = switch (i) {
                    1 => PropertyKinds.sale,
                    2 => PropertyKinds.rent,
                    _ => null,
                  };
                });
                _load();
              },
            ),
            ChoiceChipBar(
              labels: typeLabels,
              selectedIndex: typeIndex < 0 ? 0 : typeIndex,
              onSelected: (i) {
                setState(() {
                  _propertyType = i == 0 ? null : PropertyKinds.types[i - 1];
                });
                _load();
              },
            ),
            SizedBox(
              height: 2,
              child: service.isLoading && items.isNotEmpty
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

/// Slim animated banner above the listings: the animated house illustration
/// next to the section title.
class _PropertiesBanner extends StatelessWidget {
  const _PropertiesBanner();

  @override
  Widget build(BuildContext context) {
    return Container(
      margin: const EdgeInsetsDirectional.fromSTEB(
        AppSpacing.lg,
        AppSpacing.sm,
        AppSpacing.lg,
        0,
      ),
      padding: const EdgeInsets.all(AppSpacing.md),
      decoration: BoxDecoration(
        gradient: AppColors.primaryGradient,
        borderRadius: BorderRadius.circular(AppRadius.card),
      ),
      child: Row(
        children: [
          Container(
            width: 56,
            height: 56,
            decoration: BoxDecoration(
              color: AppColors.white.withValues(alpha: 0.14),
              borderRadius: BorderRadius.circular(16),
            ),
            alignment: Alignment.center,
            child: const CategoryGlyph(
              kind: 'realestate',
              size: 30,
              color: AppColors.white,
            ),
          ),
          const SizedBox(width: AppSpacing.md),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  context.tr('properties.home.title'),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: AppTheme.textStyle(
                    context,
                    fontSize: 15,
                    fontWeight: FontWeight.w700,
                    color: AppColors.white,
                  ),
                ),
                Text(
                  context.tr('properties.home.subtitle'),
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: AppTheme.textStyle(
                    context,
                    fontSize: 12,
                    color: AppColors.white.withValues(alpha: 0.85),
                    height: 1.3,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

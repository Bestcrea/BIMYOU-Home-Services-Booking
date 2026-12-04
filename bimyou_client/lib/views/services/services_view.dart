import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../helper/extension/context_extension.dart';
import '../../helper/money.dart';
import '../../l10n/l10n.dart';
import '../../models/service_category.dart';
import '../../models/service_listing.dart';
import '../../services/category_service.dart';
import '../../shared/ui/category_glyph.dart';
import '../../services/service_listing_service.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../../utils/components/section_card.dart';
import '../../utils/components/state_views.dart';
import '../discovery/tradesperson_profile_view.dart';
import '../properties/properties_view.dart';

/// The "Services" tab: categories as a slider of icons, then the services
/// (missions) published by professionals as cards (cover, title, price, city).
/// Real estate is a separate sector and has its own block at the bottom.
class ServicesView extends StatefulWidget {
  const ServicesView({super.key});

  @override
  State<ServicesView> createState() => _ServicesViewState();
}

class _ServicesViewState extends State<ServicesView> {
  final _scroll = ScrollController();
  final _search = TextEditingController();
  int? _categoryId;

  @override
  void initState() {
    super.initState();
    _scroll.addListener(_onScroll);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      final categories = context.read<CategoryService>();
      if (categories.items.isEmpty) categories.load();
      _load();
    });
  }

  @override
  void dispose() {
    _scroll.removeListener(_onScroll);
    _scroll.dispose();
    _search.dispose();
    super.dispose();
  }

  Future<void> _load() {
    return context.read<ServiceListingService>().load(
      categoryId: _categoryId,
      query: _search.text,
    );
  }

  void _onScroll() {
    if (!_scroll.hasClients) return;
    if (_scroll.position.pixels >= _scroll.position.maxScrollExtent - 300) {
      context.read<ServiceListingService>().loadMore();
    }
  }

  void _select(int? id) {
    if (_categoryId == id) return;
    setState(() => _categoryId = id);
    _load();
  }

  @override
  Widget build(BuildContext context) {
    final listings = context.watch<ServiceListingService>();
    final categories = context
        .watch<CategoryService>()
        .items
        .where((c) => !c.isRealEstate)
        .toList();
    final realEstate = context
        .watch<CategoryService>()
        .items
        .where((c) => c.isRealEstate)
        .toList();

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        controller: _scroll,
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(
          AppSpacing.page,
          AppSpacing.sm,
          AppSpacing.page,
          AppSpacing.xxl,
        ),
        children: [
          TextField(
            controller: _search,
            textInputAction: TextInputAction.search,
            onSubmitted: (_) => _load(),
            decoration: InputDecoration(
              hintText: context.tr('svc.search.hint'),
              prefixIcon: const Icon(Icons.search),
              suffixIcon: _search.text.isEmpty
                  ? null
                  : IconButton(
                      tooltip: context.tr('svc.search.clear'),
                      icon: const Icon(Icons.close),
                      onPressed: () {
                        _search.clear();
                        setState(() {});
                        _load();
                      },
                    ),
            ),
            onChanged: (_) => setState(() {}),
          ),
          const SizedBox(height: AppSpacing.lg),
          _CategorySlider(
            categories: categories,
            selectedId: _categoryId,
            onSelect: _select,
          ),
          const SizedBox(height: AppSpacing.lg),
          if (listings.isLoading && listings.items.isEmpty)
            const Padding(
              padding: EdgeInsets.symmetric(vertical: AppSpacing.xxl),
              child: Center(child: CircularProgressIndicator()),
            )
          else if (listings.error != null && listings.items.isEmpty)
            ErrorRetryView(
              message: listings.error!,
              onRetry: _load,
              compact: true,
            )
          else if (listings.items.isEmpty)
            EmptyStateView(
              icon: Icons.handyman_outlined,
              message: context.tr('svc.empty'),
              compact: true,
            )
          else ...[
            for (final s in listings.items)
              Padding(
                padding: const EdgeInsets.only(bottom: AppSpacing.lg),
                child: _ServiceCard(listing: s),
              ),
            if (listings.isLoadingMore)
              const Padding(
                padding: EdgeInsets.symmetric(vertical: AppSpacing.lg),
                child: Center(child: CircularProgressIndicator()),
              ),
          ],
          const SizedBox(height: AppSpacing.md),
          _RealEstateBlock(categories: realEstate),
        ],
      ),
    );
  }
}

/// Horizontal slider of category icons ("All" first).
class _CategorySlider extends StatelessWidget {
  const _CategorySlider({
    required this.categories,
    required this.selectedId,
    required this.onSelect,
  });

  final List<ServiceCategory> categories;
  final int? selectedId;
  final ValueChanged<int?> onSelect;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      height: 96,
      child: ListView(
        scrollDirection: Axis.horizontal,
        children: [
          _CategoryTile(
            icon: Icons.apps_rounded,
            label: context.tr('svc.category.all'),
            selected: selectedId == null,
            onTap: () => onSelect(null),
          ),
          for (final c in categories)
            _CategoryTile(
              kind: categoryIconKind(c.slug, c.name),
              label: c.name,
              selected: selectedId == c.id,
              onTap: () => onSelect(c.id),
            ),
        ],
      ),
    );
  }
}

class _CategoryTile extends StatelessWidget {
  const _CategoryTile({
    this.icon,
    this.kind,
    required this.label,
    required this.selected,
    required this.onTap,
  });

  /// Material icon (the 'all' tile) or, for a category, its website kind.
  final IconData? icon;
  final String? kind;
  final String label;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: 82,
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(AppRadius.control),
        child: Column(
          children: [
            Container(
              height: 56,
              width: 56,
              decoration: BoxDecoration(
                color: selected ? AppColors.primary : AppColors.surfaceSoft,
                shape: BoxShape.circle,
                border: Border.all(
                  color: selected ? AppColors.gold : AppColors.border,
                  width: selected ? 2 : 1,
                ),
              ),
              alignment: Alignment.center,
              child: kind != null
                  ? CategoryGlyph(
                      kind: kind!,
                      size: 26,
                      color: selected ? AppColors.white : AppColors.primary,
                    )
                  : Icon(
                      icon,
                      size: 26,
                      color: selected ? AppColors.white : AppColors.primary,
                    ),
            ),
            const SizedBox(height: 6),
            Text(
              label,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              textAlign: TextAlign.center,
              style: AppTheme.textStyle(
                context,
                fontSize: 12,
                fontWeight: selected ? FontWeight.w700 : FontWeight.w500,
                color: AppColors.navy,
                height: 1.2,
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// One published service: cover, title, price and city.
class _ServiceCard extends StatelessWidget {
  const _ServiceCard({required this.listing});

  final ServiceListing listing;

  String _price(BuildContext context) {
    final price = '\u2066${Money.format(listing.basePrice)}\u2069';
    switch (listing.priceType) {
      case 'hourly':
        return context.tr('discovery.profile.price.hourly', {'price': price});
      case 'fixed':
        return context.tr('discovery.profile.price.fixed', {'price': price});
      default:
        return context.tr('discovery.profile.price.quote');
    }
  }

  @override
  Widget build(BuildContext context) {
    final cover = listing.coverUrl;
    return SectionCard(
      padding: EdgeInsets.zero,
      onTap: listing.tradespersonId == 0
          ? null
          : () => context.toPage<void>(
              TradespersonProfileView(userId: listing.tradespersonId),
            ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          ClipRRect(
            borderRadius: const BorderRadius.vertical(
              top: Radius.circular(AppRadius.card),
            ),
            child: AspectRatio(
              aspectRatio: 16 / 9,
              child: (cover != null && cover.isNotEmpty)
                  ? Image.network(
                      cover,
                      fit: BoxFit.cover,
                      errorBuilder: (_, _, _) => _CoverFallback(listing),
                    )
                  : _CoverFallback(listing),
            ),
          ),
          Padding(
            padding: const EdgeInsets.all(AppSpacing.lg),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  listing.title,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: AppTheme.textStyle(
                    context,
                    fontSize: 16,
                    fontWeight: FontWeight.w700,
                    color: AppColors.navy,
                  ),
                ),
                const SizedBox(height: AppSpacing.xs),
                Text(
                  _price(context),
                  style: const TextStyle(
                    color: AppColors.primary,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                const SizedBox(height: AppSpacing.sm),
                Row(
                  children: [
                    const Icon(
                      Icons.location_on_outlined,
                      size: 16,
                      color: AppColors.textSecondary,
                    ),
                    const SizedBox(width: 4),
                    Flexible(
                      child: Text(
                        (listing.city ?? '').isEmpty ? '—' : listing.city!,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(color: AppColors.textSecondary),
                      ),
                    ),
                    if ((listing.tradespersonName ?? '').isNotEmpty) ...[
                      const SizedBox(width: AppSpacing.md),
                      const Icon(
                        Icons.person_outline,
                        size: 16,
                        color: AppColors.textSecondary,
                      ),
                      const SizedBox(width: 4),
                      Flexible(
                        child: Text(
                          listing.tradespersonName!,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                            color: AppColors.textSecondary,
                          ),
                        ),
                      ),
                    ],
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

/// Shown when a service has no cover: the category icon on a soft background.
class _CoverFallback extends StatelessWidget {
  const _CoverFallback(this.listing);

  final ServiceListing listing;

  @override
  Widget build(BuildContext context) {
    return Container(
      color: AppColors.surfaceSoft,
      alignment: Alignment.center,
      child: CategoryGlyph(
        kind: categoryIconKind(listing.categorySlug ?? ''),
        size: 48,
        color: AppColors.primary.withValues(alpha: 0.6),
      ),
    );
  }
}

/// Real estate is its own sector (listings for sale), apart from the trades.
class _RealEstateBlock extends StatelessWidget {
  const _RealEstateBlock({required this.categories});

  final List<ServiceCategory> categories;

  @override
  Widget build(BuildContext context) {
    return SectionCard(
      title: context.tr('svc.realestate.title'),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(
            context.tr('svc.realestate.subtitle'),
            style: const TextStyle(color: AppColors.textSecondary),
          ),
          const SizedBox(height: AppSpacing.md),
          Wrap(
            spacing: AppSpacing.sm,
            runSpacing: AppSpacing.sm,
            children: [
              ActionChip(
                avatar: const Icon(Icons.real_estate_agent_outlined, size: 18),
                label: Text(context.tr('svc.realestate.all')),
                onPressed: () =>
                    context.toPage<void>(const PropertiesView()),
              ),
              for (final c in categories.expand((c) => c.children))
                ActionChip(
                  label: Text(c.name),
                  onPressed: () => context.toPage<void>(
                    PropertiesView(initialPropertyType: c.realEstatePropertyType),
                  ),
                ),
            ],
          ),
        ],
      ),
    );
  }
}

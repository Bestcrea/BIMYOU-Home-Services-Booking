import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';

import '../../helper/extension/context_extension.dart';
import '../../helper/external_links.dart';
import '../../l10n/l10n.dart';
import '../../models/offer.dart';
import '../../models/service_category.dart';
import '../../models/slider.dart';
import '../../services/category_service.dart';
import '../../services/marketing_service.dart';
import '../../shared/ui/ui_kit.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../../utils/components/category_strip.dart';
import '../../utils/components/properties_showcase.dart';
import '../../utils/components/section_card.dart';
import '../../utils/components/service_carousel.dart';
import '../../utils/components/state_views.dart';
import '../../utils/components/trade_art.dart';
import '../../utils/components/trust_strip.dart';
import '../discovery/discovery_view.dart';
import '../properties/properties_view.dart';

/// Trades shown as banners, in the website's slider order.
const List<TradeKind> _bannerOrder = [
  TradeKind.painting,
  TradeKind.carpentry,
  TradeKind.ironwork,
  TradeKind.aluminium,
  TradeKind.plumbing,
  TradeKind.electricity,
  TradeKind.cleaning,
  TradeKind.plastering,
  TradeKind.construction,
  TradeKind.realEstate,
];

/// Home tab: hero card with the search entry, service categories (each tile
/// jumps straight into a location-based search for that category), trust
/// points, promotional sliders and current offers. The header (bell + logo) is
/// drawn by the landing shell, not here.
class HomeView extends StatefulWidget {
  const HomeView({super.key});

  @override
  State<HomeView> createState() => _HomeViewState();
}

class _HomeViewState extends State<HomeView> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      context.read<MarketingService>().load();
      final categories = context.read<CategoryService>();
      if (categories.items.isEmpty) categories.load();
    });
  }

  Future<void> _refresh() {
    return Future.wait([
      context.read<MarketingService>().load(),
      context.read<CategoryService>().load(),
    ]);
  }

  Widget _categoriesSection(BuildContext context, CategoryService categories) {
    final title = context.tr('home.categories.title');

    if (categories.isLoading && categories.items.isEmpty) {
      return SectionCard(
        title: title,
        child: const SizedBox(height: 96, child: LoadingView()),
      );
    }
    if (categories.error != null && categories.items.isEmpty) {
      return SectionCard(
        title: title,
        child: ErrorRetryView(
          message: categories.error!,
          onRetry: () => context.read<CategoryService>().load(),
          compact: true,
        ),
      );
    }
    if (categories.items.isEmpty) {
      return SectionCard(
        title: title,
        child: EmptyStateView(
          message: context.tr('home.categories.empty'),
          icon: Icons.home_repair_service_outlined,
          compact: true,
        ),
      );
    }
    void open(ServiceCategory c) => context.toPage<void>(
      c.isRealEstate
          ? PropertiesView(initialPropertyType: c.realEstatePropertyType)
          : DiscoveryView(initialCategory: c),
    );

    // The website's own look: the animated illustration of each trade (same
    // drawings as bimyou.ma), then one promotional banner per trade.
    final strip = <CategoryStripItem>[
      for (final c in categories.items)
        CategoryStripItem(
          label: c.name,
          kind: tradeKindFor(c.slug),
          onTap: () => open(c),
        ),
    ];
    final banners = <ServiceCarouselItem>[];
    for (final kind in _bannerOrder) {
      for (final c in categories.items) {
        if (tradeKindFor(c.slug) == kind) {
          banners.add(
            ServiceCarouselItem(
              label: c.name,
              kind: kind,
              onTap: () => open(c),
            ),
          );
          break;
        }
      }
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        UiSectionHeader(title: title),
        const SizedBox(height: AppSpacing.md),
        CategoryStrip(items: strip),
        if (banners.isNotEmpty) ...[
          const SizedBox(height: AppSpacing.lg),
          ServiceCarousel(items: banners),
        ],
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final marketing = context.watch<MarketingService>();
    final categories = context.watch<CategoryService>();

    return Scaffold(
      backgroundColor: AppColors.background,
      body: RefreshIndicator(
        onRefresh: _refresh,
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsetsDirectional.fromSTEB(
            AppSpacing.page,
            AppSpacing.sm,
            AppSpacing.page,
            AppSpacing.xl,
          ),
          children: [
            _HeroCard(
              onSearch: () => context.toPage<void>(const DiscoveryView()),
            ),
            const SizedBox(height: AppSpacing.lg),
            _categoriesSection(context, categories),
            const SizedBox(height: AppSpacing.lg),
            PropertiesShowcase(
              onOpen: () => context.toPage<void>(const PropertiesView()),
              onOpenType: (type) => context.toPage<void>(
                PropertiesView(initialPropertyType: type),
              ),
            ),
            const SizedBox(height: AppSpacing.lg),
            const TrustStrip(),
            if (marketing.sliders.isNotEmpty) ...[
              const SizedBox(height: AppSpacing.xl),
              _SliderCarousel(sliders: marketing.sliders),
            ],
            if (marketing.offers.isNotEmpty) ...[
              const SizedBox(height: AppSpacing.xl),
              Text(
                context.tr('home.offers.title'),
                style: AppTheme.textStyle(
                  context,
                  fontSize: 16,
                  fontWeight: FontWeight.w700,
                  color: AppColors.navy,
                ),
              ),
              const SizedBox(height: AppSpacing.md),
              for (final o in marketing.offers)
                Padding(
                  padding: const EdgeInsetsDirectional.only(
                    bottom: AppSpacing.md,
                  ),
                  child: _OfferCard(offer: o),
                ),
            ],
          ],
        ),
      ),
    );
  }
}

/// Greeting (big title + subtitle) with the search entry that opens the
/// discovery screen.
class _HeroCard extends StatelessWidget {
  const _HeroCard({required this.onSearch});

  final VoidCallback onSearch;

  @override
  Widget build(BuildContext context) {
    final hint = context.tr('home.hero.search');

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          context.tr('home.hero.title'),
          style: AppTheme.textStyle(
            context,
            fontSize: 26,
            fontWeight: FontWeight.w800,
            color: AppColors.navy,
            height: 1.2,
          ),
        ),
        const SizedBox(height: AppSpacing.xs),
        Text(
          context.tr('home.hero.subtitle'),
          style: AppTheme.textStyle(
            context,
            fontSize: 14.5,
            color: AppColors.textSecondary,
            height: 1.4,
          ),
        ),
        const SizedBox(height: AppSpacing.lg),
        Semantics(
          button: true,
          label: hint,
          excludeSemantics: true,
          child: Material(
            color: AppColors.white,
            elevation: 0,
            borderRadius: BorderRadius.circular(AppRadius.control),
            child: InkWell(
              onTap: onSearch,
              borderRadius: BorderRadius.circular(AppRadius.control),
              child: Container(
                height: AppSpacing.buttonHeight,
                padding: const EdgeInsetsDirectional.only(
                  start: AppSpacing.lg,
                  end: 6,
                ),
                decoration: BoxDecoration(
                  color: AppColors.white,
                  borderRadius: BorderRadius.circular(AppRadius.control),
                  border: Border.all(color: AppColors.border),
                  boxShadow: AppShadows.card,
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: Text(
                        hint,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: AppTheme.textStyle(
                          context,
                          fontSize: 14.5,
                          color: AppColors.textSecondary,
                        ),
                      ),
                    ),
                    Container(
                      width: 42,
                      height: 42,
                      decoration: BoxDecoration(
                        color: AppColors.primary,
                        borderRadius: BorderRadius.circular(
                          AppRadius.control - 4,
                        ),
                      ),
                      child: const Icon(
                        Icons.search_rounded,
                        color: AppColors.white,
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ],
    );
  }
}

/// Rounded banner carousel of the CMS sliders (one banner per page, the next
/// one peeking in) with gold page dots. Tapping a banner opens its https link.
class _SliderCarousel extends StatefulWidget {
  const _SliderCarousel({required this.sliders});

  final List<AppSlider> sliders;

  @override
  State<_SliderCarousel> createState() => _SliderCarouselState();
}

class _SliderCarouselState extends State<_SliderCarousel> {
  final _controller = PageController(viewportFraction: 0.92);
  int _page = 0;

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final sliders = widget.sliders;
    final active = _page < sliders.length ? _page : sliders.length - 1;

    return Column(
      children: [
        SizedBox(
          height: 160,
          child: PageView.builder(
            controller: _controller,
            itemCount: sliders.length,
            onPageChanged: (i) => setState(() => _page = i),
            itemBuilder: (context, i) => Padding(
              padding: const EdgeInsets.symmetric(horizontal: AppSpacing.xs),
              child: _SliderCard(slider: sliders[i]),
            ),
          ),
        ),
        if (sliders.length > 1) ...[
          const SizedBox(height: AppSpacing.sm),
          ExcludeSemantics(
            child: Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                for (var i = 0; i < sliders.length; i++)
                  AnimatedContainer(
                    duration: const Duration(milliseconds: 200),
                    margin: const EdgeInsets.symmetric(horizontal: 3),
                    height: 6,
                    width: i == active ? 18 : 6,
                    decoration: BoxDecoration(
                      color: i == active ? AppColors.gold : AppColors.border,
                      borderRadius: BorderRadius.circular(AppRadius.pill),
                    ),
                  ),
              ],
            ),
          ),
        ],
      ],
    );
  }
}

class _SliderCard extends StatelessWidget {
  const _SliderCard({required this.slider});

  final AppSlider slider;

  @override
  Widget build(BuildContext context) {
    final parsed = Uri.tryParse(slider.linkUrl ?? '');
    final link = (parsed != null && parsed.scheme == 'https') ? parsed : null;

    return Semantics(
      image: true,
      button: link != null,
      label: slider.title.isEmpty
          ? context.tr('home.slider.promotion')
          : slider.title,
      child: ClipRRect(
        borderRadius: BorderRadius.circular(AppRadius.card),
        child: InkWell(
          onTap: link == null ? null : () => openExternal(context, link),
          child: CachedNetworkImage(
            imageUrl: slider.imageUrl,
            width: double.infinity,
            height: double.infinity,
            fit: BoxFit.cover,
            placeholder: (_, _) => Container(color: AppColors.surfaceSoft),
            errorWidget: (_, _, _) => Container(
              color: AppColors.surfaceSoft,
              child: const Icon(
                Icons.image_not_supported_outlined,
                color: AppColors.textSecondary,
              ),
            ),
          ),
        ),
      ),
    );
  }
}

class _OfferCard extends StatelessWidget {
  const _OfferCard({required this.offer});

  final Offer offer;

  static String _formatEnd(DateTime date) {
    try {
      return DateFormat.MMMd().format(date);
    } catch (_) {
      // Date symbols of the formatting language not loaded: show a plain date.
      return date.toIso8601String().substring(0, 10);
    }
  }

  @override
  Widget build(BuildContext context) {
    final imageUrl = offer.imageUrl;
    final description = offer.description;
    final endsAt = offer.endsAt;
    final category = offer.category;

    Widget iconTile() => Container(
      height: 56,
      width: 56,
      decoration: BoxDecoration(
        color: AppColors.goldSoft,
        borderRadius: BorderRadius.circular(AppRadius.control),
      ),
      child: const Icon(Icons.local_offer_outlined, color: AppColors.gold),
    );

    return SectionCard(
      onTap: category == null
          ? null
          : () => context.toPage<void>(
              category.isRealEstate
                  ? PropertiesView(
                      initialPropertyType: category.realEstatePropertyType,
                    )
                  : DiscoveryView(initialCategory: category),
            ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          if (imageUrl != null && imageUrl.isNotEmpty)
            ClipRRect(
              borderRadius: BorderRadius.circular(AppRadius.control),
              child: CachedNetworkImage(
                imageUrl: imageUrl,
                width: 56,
                height: 56,
                fit: BoxFit.cover,
                placeholder: (_, _) =>
                    Container(width: 56, height: 56, color: AppColors.border),
                errorWidget: (_, _, _) => iconTile(),
              ),
            )
          else
            iconTile(),
          const SizedBox(width: AppSpacing.md),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  offer.title,
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: AppTheme.textStyle(
                    context,
                    fontWeight: FontWeight.w700,
                    color: AppColors.navy,
                  ),
                ),
                if (description != null && description.trim().isNotEmpty)
                  Text(
                    description.trim(),
                    maxLines: 3,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(color: AppColors.textSecondary),
                  ),
                if (endsAt != null)
                  Padding(
                    padding: const EdgeInsetsDirectional.only(
                      top: AppSpacing.xs,
                    ),
                    child: Text(
                      context.tr('home.offers.until', {
                        'date': _formatEnd(endsAt),
                      }),
                      style: const TextStyle(
                        color: AppColors.gold,
                        fontSize: 12,
                        fontWeight: FontWeight.w500,
                      ),
                    ),
                  ),
              ],
            ),
          ),
          if (category != null)
            const Padding(
              padding: EdgeInsetsDirectional.only(start: AppSpacing.sm),
              child: Icon(Icons.chevron_right, color: AppColors.textSecondary),
            ),
        ],
      ),
    );
  }
}

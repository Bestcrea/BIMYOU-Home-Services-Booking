import 'package:flutter/material.dart';
import 'package:intl/intl.dart' hide TextDirection;
import 'package:provider/provider.dart';

import '../../helper/auth_gate.dart';
import '../../helper/money.dart';
import '../../l10n/l10n.dart';
import '../../models/review.dart';
import '../../models/tradesperson_public_profile.dart';
import '../../models/tradesperson_service.dart';
import '../../services/auth_service.dart';
import '../../services/discovery_service.dart';
import '../../services/favorite_service.dart';
import '../../shared/chat/chat_inbox_view.dart';
import '../../shared/shared_strings.dart';
import '../../shared/ui/category_glyph.dart';
import '../../shared/ui/ui_kit.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../../utils/components/primary_button.dart';
import '../../utils/components/state_views.dart';
import '../../utils/components/user_avatar.dart';
import '../booking/booking_form_view.dart';

class TradespersonProfileView extends StatefulWidget {
  const TradespersonProfileView({super.key, required this.userId});

  final int userId;

  @override
  State<TradespersonProfileView> createState() =>
      _TradespersonProfileViewState();
}

class _TradespersonProfileViewState extends State<TradespersonProfileView> {
  final _scrollController = ScrollController();

  // True until the first load finishes, so a previously viewed profile (the
  // service keeps one) is never flashed.
  bool _initialising = true;

  // Favourite state chosen on this screen (null = use what the API said).
  bool? _favorite;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
    _scrollController.addListener(_onScroll);
  }

  @override
  void dispose() {
    _scrollController.removeListener(_onScroll);
    _scrollController.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    await context.read<DiscoveryService>().loadProfile(widget.userId);
    if (!mounted) return;
    setState(() {
      _favorite = null;
      _initialising = false;
    });
  }

  /// In-app conversation with the professional (sign in first).
  Future<void> _message() async {
    final signedIn = await AuthGate.require(
      context,
      reasonKey: 'auth.gate.favorites',
    );
    if (!signedIn || !mounted) return;
    await ChatLauncher.open(context, userId: widget.userId);
  }

  /// Heart in the app bar: guests sign in first (the profile is reloaded after
  /// that, so the heart shows the real state before it is toggled).
  Future<void> _toggleFavorite() async {
    final wasGuest = !context.read<AuthService>().isLoggedIn;
    final signedIn = await AuthGate.require(
      context,
      reasonKey: 'auth.gate.favorites',
    );
    if (!signedIn || !mounted) return;
    if (wasGuest) {
      await _load();
      return;
    }
    final result = await context.read<FavoriteService>().toggle(widget.userId);
    if (!mounted) return;
    if (result == null) {
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text(context.tr('fav.failed'))));
      return;
    }
    setState(() => _favorite = result);
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(context.tr(result ? 'fav.added' : 'fav.removed')),
      ),
    );
  }

  void _onScroll() {
    if (!_scrollController.hasClients) return;
    final position = _scrollController.position;
    if (position.pixels >= position.maxScrollExtent - 200) {
      context.read<DiscoveryService>().loadMoreReviews(widget.userId);
    }
  }

  @override
  Widget build(BuildContext context) {
    final discovery = context.watch<DiscoveryService>();
    final profile = discovery.profile;

    final Widget body;
    if (_initialising || (discovery.isLoadingProfile && profile == null)) {
      body = const LoadingView();
    } else if (discovery.profileError != null && profile == null) {
      body = RefreshIndicator(
        onRefresh: _load,
        child: ErrorRetryView(message: discovery.profileError!, onRetry: _load),
      );
    } else if (profile == null) {
      body = RefreshIndicator(
        onRefresh: _load,
        child: EmptyStateView(
          message: context.tr('discovery.profile.not_found'),
        ),
      );
    } else {
      body = RefreshIndicator(
        onRefresh: _load,
        child: _buildContent(context, discovery, profile),
      );
    }

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: Text(
          _initialising
              ? context.tr('discovery.profile.title')
              : (profile?.name ?? context.tr('discovery.profile.title')),
        ),
        actions: [
          if (profile != null && !_initialising)
            IconButton(
              tooltip: st(context, 'chat.message'),
              icon: const Icon(Icons.chat_bubble_outline),
              onPressed: _message,
            ),
          if (profile != null && !_initialising)
            IconButton(
              tooltip: context.tr('fav.title'),
              icon: Icon(
                (_favorite ?? profile.isFavorite)
                    ? Icons.favorite
                    : Icons.favorite_border,
                color: (_favorite ?? profile.isFavorite)
                    ? AppColors.danger
                    : null,
              ),
              onPressed: _toggleFavorite,
            ),
        ],
      ),
      body: SafeArea(child: body),
      bottomNavigationBar: (profile == null || _initialising)
          ? null
          : _RequestBar(profile: profile),
    );
  }

  Widget _buildContent(
    BuildContext context,
    DiscoveryService discovery,
    TradespersonPublicProfile profile,
  ) {
    final bio = profile.bio;
    final canLoadMore =
        discovery.reviewsPage < discovery.reviewsLastPage &&
        !discovery.isLoadingMoreReviews;
    final rating = profile.ratingAvg ?? 0;
    final verified = profile.verificationStatus == 'approved';

    return ListView(
      controller: _scrollController,
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.all(AppSpacing.page),
      children: [
        UiCard(
          shadow: true,
          padding: const EdgeInsets.all(AppSpacing.lg),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Row(
                children: [
                  UserAvatar(
                    name: profile.name,
                    radius: 38,
                    imageUrl: profile.avatarUrl,
                  ),
                  const SizedBox(width: AppSpacing.lg),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          profile.name,
                          maxLines: 3,
                          overflow: TextOverflow.ellipsis,
                          style: AppTheme.textStyle(
                            context,
                            fontSize: 21,
                            fontWeight: FontWeight.w800,
                            color: AppColors.navy,
                            height: 1.2,
                          ),
                        ),
                        if ((profile.city ?? '').isNotEmpty) ...[
                          const SizedBox(height: 4),
                          UiMeta(
                            icon: Icons.place_outlined,
                            text: profile.city!,
                          ),
                        ],
                        if (verified) ...[
                          const SizedBox(height: AppSpacing.sm),
                          Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 10,
                              vertical: 4,
                            ),
                            decoration: BoxDecoration(
                              color: AppColors.blueTint,
                              borderRadius: BorderRadius.circular(
                                AppRadius.pill,
                              ),
                            ),
                            child: Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                Icon(
                                  Icons.verified,
                                  size: 15,
                                  color: AppColors.primary,
                                  semanticLabel: context.tr(
                                    'discovery.profile.verified_pro',
                                  ),
                                ),
                                const SizedBox(width: 5),
                                Flexible(
                                  child: Text(
                                    context.tr('discovery.profile.verified_pro'),
                                    style: AppTheme.textStyle(
                                      context,
                                      fontSize: 12,
                                      fontWeight: FontWeight.w700,
                                      color: AppColors.primary,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ],
                    ),
                  ),
                ],
              ),
              const SizedBox(height: AppSpacing.lg),
              Container(
                padding: const EdgeInsets.symmetric(vertical: 12),
                decoration: BoxDecoration(
                  color: AppColors.background,
                  borderRadius: BorderRadius.circular(AppRadius.control),
                ),
                child: IntrinsicHeight(
                  child: Row(
                    children: [
                      Expanded(
                        child: _ProStat(
                          icon: Icons.star_rounded,
                          iconColor: AppColors.gold,
                          value: rating > 0 ? rating.toStringAsFixed(1) : '—',
                          label: st(context, 'pro.stat.rating'),
                        ),
                      ),
                      const VerticalDivider(width: 1, color: AppColors.border),
                      Expanded(
                        child: _ProStat(
                          icon: Icons.task_alt_outlined,
                          iconColor: AppColors.success,
                          value: '${profile.jobsCompleted ?? 0}',
                          label: st(context, 'pro.stat.jobs'),
                        ),
                      ),
                      if ((profile.yearsExperience ?? 0) > 0) ...[
                        const VerticalDivider(width: 1, color: AppColors.border),
                        Expanded(
                          child: _ProStat(
                            icon: Icons.workspace_premium_outlined,
                            iconColor: AppColors.primary,
                            value: '${profile.yearsExperience}',
                            label: st(context, 'pro.stat.years'),
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
              ),
              if (bio != null && bio.trim().isNotEmpty) ...[
                const SizedBox(height: AppSpacing.lg),
                Text(
                  bio.trim(),
                  style: AppTheme.textStyle(
                    context,
                    fontSize: 14.5,
                    color: AppColors.navy,
                    height: 1.5,
                  ),
                ),
              ],
            ],
          ),
        ),
        const SizedBox(height: AppSpacing.xl),
        UiSectionHeader(title: context.tr('discovery.profile.services')),
        const SizedBox(height: AppSpacing.md),
        if (profile.services.isEmpty)
          UiCard(
            child: Text(
              context.tr('discovery.profile.no_services'),
              style: const TextStyle(color: AppColors.textSecondary),
            ),
          )
        else
          for (final service in profile.services)
            Padding(
              padding: const EdgeInsets.only(bottom: AppSpacing.md),
              child: UiCard(
                shadow: true,
                padding: const EdgeInsets.all(AppSpacing.md),
                child: _ServiceRow(service: service),
              ),
            ),
        if (profile.portfolio.isNotEmpty) ...[
          const SizedBox(height: AppSpacing.md),
          UiSectionHeader(title: context.tr('discovery.profile.portfolio')),
          const SizedBox(height: AppSpacing.md),
          SizedBox(
            height: 130,
            child: ListView.separated(
              scrollDirection: Axis.horizontal,
              itemCount: profile.portfolio.length,
              separatorBuilder: (_, _) => const SizedBox(width: AppSpacing.sm),
              itemBuilder: (context, i) => GestureDetector(
                onTap: () => showDialog<void>(
                  context: context,
                  builder: (dialogContext) => Dialog(
                    insetPadding: const EdgeInsets.all(AppSpacing.md),
                    child: InteractiveViewer(
                      child: Image.network(profile.portfolio[i]),
                    ),
                  ),
                ),
                child: ClipRRect(
                  borderRadius: BorderRadius.circular(18),
                  child: Image.network(
                    profile.portfolio[i],
                    width: 160,
                    height: 130,
                    fit: BoxFit.cover,
                    errorBuilder: (_, _, _) => Container(
                      width: 160,
                      color: AppColors.blueTint,
                      child: const Icon(
                        Icons.broken_image_outlined,
                        color: AppColors.primary,
                      ),
                    ),
                  ),
                ),
              ),
            ),
          ),
        ],
        const SizedBox(height: AppSpacing.xl),
        UiSectionHeader(title: context.tr('discovery.profile.reviews')),
        const SizedBox(height: AppSpacing.md),
        if (discovery.reviews.isEmpty)
          UiCard(
            child: Text(
              context.tr('discovery.profile.no_reviews'),
              style: const TextStyle(color: AppColors.textSecondary),
            ),
          )
        else
          for (final review in discovery.reviews)
            Padding(
              padding: const EdgeInsets.only(bottom: AppSpacing.md),
              child: UiCard(
                padding: const EdgeInsets.all(AppSpacing.md),
                child: _ReviewTile(review: review),
              ),
            ),
        if (discovery.isLoadingMoreReviews)
          const Padding(
            padding: EdgeInsets.symmetric(vertical: AppSpacing.lg),
            child: Center(child: CircularProgressIndicator()),
          )
        else if (canLoadMore)
          Center(
            child: TextButton(
              onPressed: () => context.read<DiscoveryService>().loadMoreReviews(
                widget.userId,
              ),
              child: Text(context.tr('discovery.profile.more_reviews')),
            ),
          ),
      ],
    );
  }
}

class _ProStat extends StatelessWidget {
  const _ProStat({
    required this.icon,
    required this.iconColor,
    required this.value,
    required this.label,
  });

  final IconData icon;
  final Color iconColor;
  final String value;
  final String label;

  @override
  Widget build(BuildContext context) {
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(icon, size: 18, color: iconColor),
            const SizedBox(width: 4),
            Text(
              value,
              textDirection: TextDirection.ltr,
              style: AppTheme.textStyle(
                context,
                fontSize: 17,
                fontWeight: FontWeight.w800,
                color: AppColors.navy,
              ),
            ),
          ],
        ),
        const SizedBox(height: 2),
        Text(
          label,
          textAlign: TextAlign.center,
          maxLines: 2,
          style: AppTheme.textStyle(
            context,
            fontSize: 11.5,
            color: AppColors.textSecondary,
            height: 1.2,
          ),
        ),
      ],
    );
  }
}

/// One listed service: category icon tile, name and price.
class _ServiceRow extends StatelessWidget {
  const _ServiceRow({required this.service});

  final TradespersonService service;

  @override
  Widget build(BuildContext context) {
    final category = service.category;
    final slug = category?.slug ?? '';
    final name =
        service.displayTitle ??
        context.tr('discovery.profile.service_fallback');
    final cover = service.coverUrl;
    final fallback = UiCategoryTile(kind: categoryIconKind(slug), size: 64);
    return Row(
      children: [
        ClipRRect(
          borderRadius: BorderRadius.circular(18),
          child: SizedBox(
            height: 64,
            width: 64,
            child: (cover != null && cover.isNotEmpty)
                ? Image.network(
                    cover,
                    fit: BoxFit.cover,
                    errorBuilder: (_, _, _) => fallback,
                  )
                : fallback,
          ),
        ),
        const SizedBox(width: AppSpacing.md),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                name,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: AppTheme.textStyle(
                  context,
                  fontSize: 15.5,
                  fontWeight: FontWeight.w800,
                  color: AppColors.navy,
                  height: 1.25,
                ),
              ),
              const SizedBox(height: 3),
              Text(
                _priceLabel(context, service.priceType, service.basePrice),
                style: AppTheme.textStyle(
                  context,
                  fontSize: 13.5,
                  fontWeight: FontWeight.w700,
                  color: AppColors.primary,
                ),
              ),
            ],
          ),
        ),
      ],
    );
  }
}

/// Amounts are isolated (LRI..PDI) so they keep their order inside Arabic text.
String _priceLabel(BuildContext context, String priceType, int minorUnits) {
  final price = '\u2066${Money.format(minorUnits)}\u2069';
  switch (priceType) {
    case 'hourly':
      return context.tr('discovery.profile.price.hourly', {'price': price});
    case 'fixed':
      return context.tr('discovery.profile.price.fixed', {'price': price});
    default:
      return context.tr('discovery.profile.price.quote');
  }
}

String _formatReviewDate(DateTime date) {
  try {
    return DateFormat.yMMMd(L10n.formatLocale).format(date);
  } catch (_) {
    // Date symbols of the formatting language not loaded: show a plain date.
    return date.toIso8601String().substring(0, 10);
  }
}

/// Bottom-pinned call to action, so it is always reachable on long profiles.
class _RequestBar extends StatelessWidget {
  const _RequestBar({required this.profile});

  final TradespersonPublicProfile profile;

  @override
  Widget build(BuildContext context) {
    return Container(
      decoration: const BoxDecoration(
        color: AppColors.white,
        border: Border(top: BorderSide(color: AppColors.border)),
      ),
      child: SafeArea(
        top: false,
        minimum: const EdgeInsets.all(AppSpacing.lg),
        child: PrimaryButton(
          label: context.tr('discovery.profile.book'),
          // Guests are asked to sign in first and then continue into the form.
          onPressed: profile.services.isEmpty
              ? null
              : () => BookingFormView.open(
                  context,
                  tradespersonId: profile.id,
                  tradespersonName: profile.name,
                  services: profile.services,
                ),
        ),
      ),
    );
  }
}

class _ReviewTile extends StatelessWidget {
  const _ReviewTile({required this.review});

  final Review review;

  @override
  Widget build(BuildContext context) {
    final comment = review.comment;
    final created = review.createdAt;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Expanded(
              child: Text(
                review.clientName ??
                    context.tr('discovery.review.client_fallback'),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: AppTheme.textStyle(
                  context,
                  fontWeight: FontWeight.w700,
                  color: AppColors.navy,
                ),
              ),
            ),
            const SizedBox(width: AppSpacing.sm),
            Semantics(
              label: context.tr('discovery.review.stars', {'n': review.rating}),
              child: ExcludeSemantics(
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: List.generate(
                    5,
                    (i) => Icon(
                      i < review.rating
                          ? Icons.star_rounded
                          : Icons.star_border_rounded,
                      size: 18,
                      color: AppColors.gold,
                    ),
                  ),
                ),
              ),
            ),
          ],
        ),
        if (created != null)
          Text(
            _formatReviewDate(created),
            style: const TextStyle(
              color: AppColors.textSecondary,
              fontSize: 12,
            ),
          ),
        if (comment != null && comment.trim().isNotEmpty)
          Padding(
            padding: const EdgeInsetsDirectional.only(top: AppSpacing.xs),
            child: Text(comment.trim()),
          ),
      ],
    );
  }
}

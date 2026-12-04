import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../data/network/app_exceptions.dart';
import '../../helper/auth_gate.dart';
import '../../helper/client_nav.dart';
import '../../helper/extension/context_extension.dart';
import '../../services/auth_service.dart';
import '../../shared/agents/agent_detail_view.dart';
import '../../shared/chat/chat_inbox_view.dart';
import '../../shared/shared_api.dart';
import '../../shared/shared_strings.dart';
import '../../helper/property_format.dart';
import '../../l10n/l10n.dart';
import '../../models/property.dart';
import '../../services/property_service.dart';
import '../../shared/ui/ui_kit.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../../utils/components/primary_button.dart';
import '../../utils/components/state_views.dart';
import 'property_inquiry_view.dart';

/// One listing: photo gallery, price, key figures, description, amenities and
/// the two ways to reach the advertiser (message, visit request). The listing
/// passed as [initial] (from the list) is shown at once and refreshed from the
/// API; opening the screen without it shows a spinner first.
class PropertyDetailView extends StatefulWidget {
  const PropertyDetailView({
    super.key,
    required this.propertyId,
    this.initial,
  });

  final int propertyId;
  final Property? initial;

  @override
  State<PropertyDetailView> createState() => _PropertyDetailViewState();
}

class _PropertyDetailViewState extends State<PropertyDetailView> {
  Property? _property;
  String? _error;
  bool _loading = false;
  bool _favorite = false;

  @override
  void initState() {
    super.initState();
    _property = widget.initial;
    WidgetsBinding.instance.addPostFrameCallback((_) => _refresh());
  }

  Future<void> _refresh() async {
    if (!mounted) return;
    final service = context.read<PropertyService>();
    setState(() {
      _loading = _property == null;
      _error = null;
    });
    try {
      final fresh = await service.fetch(widget.propertyId);
      if (!mounted) return;
      setState(() {
        _property = fresh;
        _loading = false;
      });
      _loadFavorite();
    } on AppException catch (e) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        if (_property == null) _error = e.toString();
      });
    } catch (e, st) {
      debugPrint('PropertyDetailView._refresh: $e\n$st');
      if (!mounted) return;
      setState(() {
        _loading = false;
        if (_property == null) _error = kUnexpectedErrorMessage;
      });
    }
  }

  /// Whether the signed-in client already saved this listing (hearts are kept
  /// on the account, so the website shows the same ones).
  Future<void> _loadFavorite() async {
    if (!context.read<AuthService>().isLoggedIn) return;
    try {
      final body = await SharedApi.get('favorites/ids', lang: context.languageCode);
      final data = body['data'];
      final ids = data is Map<String, dynamic> ? data['property'] : null;
      if (!mounted) return;
      setState(() {
        _favorite = ids is List && ids.any((v) => v == widget.propertyId);
      });
    } catch (_) {
      // The heart simply stays empty.
    }
  }

  Future<void> _toggleFavorite() async {
    final wasGuest = !context.read<AuthService>().isLoggedIn;
    final signedIn = await AuthGate.require(
      context,
      reasonKey: 'auth.gate.favorites',
    );
    if (!signedIn || !mounted) return;
    if (wasGuest) {
      await _loadFavorite();
      return;
    }
    try {
      final body = await SharedApi.post(
        'favorites/toggle',
        body: <String, dynamic>{'type': 'property', 'id': widget.propertyId},
        lang: context.languageCode,
      );
      if (!mounted) return;
      setState(() => _favorite = body['is_favorite'] == true);
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(stError(context, e))));
    }
  }

  /// In-app conversation with whoever published the listing.
  Future<void> _chat(Property property) async {
    final ownerId = property.ownerId;
    if (ownerId == null) {
      _contact(property, 'message');
      return;
    }
    final signedIn = await AuthGate.require(
      context,
      reasonKey: 'auth.gate.favorites',
    );
    if (!signedIn || !mounted) return;
    await ChatLauncher.open(
      context,
      userId: ownerId,
      contextType: 'property',
      contextId: property.id,
    );
  }

  Future<void> _whatsapp(Property property) async {
    final digits = (property.contactWhatsapp ?? '').replaceAll(RegExp(r'[^0-9]'), '');
    if (digits.isEmpty) return;
    final text = Uri.encodeComponent(property.title);
    final ok = await launchUrl(
      Uri.parse('https://wa.me/$digits?text=$text'),
      mode: LaunchMode.externalApplication,
    );
    if (!ok && mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(st(context, 'menu.openFailed'))),
      );
    }
  }

  void _openAgent(Property property) {
    final ownerId = property.ownerId;
    if (ownerId == null) return;
    context.toPage<void>(AgentDetailView(agentId: ownerId, nav: clientNav));
  }

  void _contact(Property property, String type) {
    context.toPage<void>(
      PropertyInquiryView(
        propertyId: property.id,
        propertyTitle: property.title,
        initialType: type,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final property = _property;

    final Widget body;
    if (property == null) {
      body = _loading
          ? const LoadingView()
          : ErrorRetryView(
              message: _error ?? kUnexpectedErrorMessage,
              onRetry: _refresh,
            );
    } else {
      body = RefreshIndicator(
        onRefresh: _refresh,
        child: _Content(
          property: property,
          onOpenAgent: property.contactIsAgent && property.ownerId != null
              ? () => _openAgent(property)
              : null,
        ),
      );
    }

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: Text(context.tr('properties.detail.title')),
        actions: [
          if (property != null)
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
      body: SafeArea(top: false, child: body),
      bottomNavigationBar: property == null
          ? null
          : SafeArea(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(
                  AppSpacing.page,
                  AppSpacing.sm,
                  AppSpacing.page,
                  AppSpacing.md,
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: PrimaryButton(
                        label: context.tr('properties.detail.message'),
                        icon: Icons.chat_bubble_outline,
                        outlined: true,
                        onPressed: () => _chat(property),
                      ),
                    ),
                    if ((property.contactWhatsapp ?? '').isNotEmpty) ...[
                      const SizedBox(width: AppSpacing.sm),
                      IconButton.outlined(
                        tooltip: st(context, 'chat.whatsapp'),
                        icon: const Icon(Icons.chat),
                        onPressed: () => _whatsapp(property),
                      ),
                    ],
                    const SizedBox(width: AppSpacing.md),
                    Expanded(
                      child: PrimaryButton(
                        label: context.tr('properties.detail.visit'),
                        icon: Icons.event_available_outlined,
                        onPressed: () => _contact(property, 'visit'),
                      ),
                    ),
                  ],
                ),
              ),
            ),
    );
  }
}

class _Content extends StatelessWidget {
  const _Content({required this.property, this.onOpenAgent});

  final Property property;
  final VoidCallback? onOpenAgent;

  @override
  Widget build(BuildContext context) {
    final p = property;
    final owner = p.ownerName;
    final year = p.yearBuilt;
    final surface = p.surfaceM2;
    final land = p.landAreaM2;
    final bedrooms = p.bedrooms;
    final bathrooms = p.bathrooms;
    final floor = p.floor;

    final facts = <MapEntry<String, String>>[
      MapEntry(
        context.tr('properties.detail.type'),
        PropertyFormat.typeLabel(p.propertyType),
      ),
      if (surface != null)
        MapEntry(
          context.tr('properties.detail.area'),
          PropertyFormat.area(surface),
        ),
      if (land != null)
        MapEntry(
          context.tr('properties.detail.land_area'),
          PropertyFormat.area(land),
        ),
      if (p.hasRooms && bedrooms != null)
        MapEntry(context.tr('properties.detail.bedrooms'), '$bedrooms'),
      if (p.hasRooms && bathrooms != null)
        MapEntry(context.tr('properties.detail.bathrooms'), '$bathrooms'),
      if (p.hasRooms && floor != null)
        MapEntry(context.tr('properties.detail.floor'), '$floor'),
      if (year != null)
        MapEntry(context.tr('properties.detail.year_built'), '$year'),
    ];

    final quick = <_QuickFactData>[
      if (p.hasRooms && bedrooms != null && bedrooms > 0)
        _QuickFactData(
          Icons.bed_outlined,
          '$bedrooms',
          context.tr('properties.detail.bedrooms'),
        ),
      if (p.hasRooms && bathrooms != null && bathrooms > 0)
        _QuickFactData(
          Icons.bathtub_outlined,
          '$bathrooms',
          context.tr('properties.detail.bathrooms'),
        ),
      if (surface != null)
        _QuickFactData(
          Icons.square_foot,
          PropertyFormat.area(surface),
          context.tr('properties.detail.area'),
        ),
      if (surface == null && land != null)
        _QuickFactData(
          Icons.landscape_outlined,
          PropertyFormat.area(land),
          context.tr('properties.detail.land_area'),
        ),
    ];

    final urls = <String>[
      for (final image in p.images)
        if (image.url.isNotEmpty) image.url,
    ];
    final cover = p.coverUrl;
    if (urls.isEmpty && cover != null && cover.isNotEmpty) urls.add(cover);

    return ListView(
      physics: const AlwaysScrollableScrollPhysics(),
      padding: const EdgeInsets.only(bottom: AppSpacing.xl),
      children: [
        _Gallery(urls: urls),
        Padding(
          padding: const EdgeInsets.all(AppSpacing.page),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Expanded(
                    child: Text(
                      PropertyFormat.price(p),
                      style: AppTheme.textStyle(
                        context,
                        fontSize: 26,
                        fontWeight: FontWeight.w800,
                        color: AppColors.primary,
                      ),
                    ),
                  ),
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: AppSpacing.md,
                      vertical: 6,
                    ),
                    decoration: BoxDecoration(
                      color: AppColors.goldSoft,
                      borderRadius: BorderRadius.circular(AppRadius.pill),
                    ),
                    child: Text(
                      context.tr(
                        p.isRent
                            ? 'properties.listing.rent'
                            : 'properties.listing.sale',
                      ),
                      style: AppTheme.textStyle(
                        context,
                        fontSize: 12.5,
                        fontWeight: FontWeight.w800,
                        color: AppColors.navy,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: AppSpacing.sm),
              Text(
                p.title,
                style: AppTheme.textStyle(
                  context,
                  fontSize: 19,
                  fontWeight: FontWeight.w800,
                  color: AppColors.navy,
                  height: 1.3,
                ),
              ),
              const SizedBox(height: AppSpacing.sm),
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Icon(
                    Icons.place_outlined,
                    size: 18,
                    color: AppColors.primary,
                  ),
                  const SizedBox(width: AppSpacing.xs),
                  Expanded(
                    child: Text(
                      p.location,
                      style: AppTheme.textStyle(
                        context,
                        fontSize: 14,
                        color: AppColors.textSecondary,
                        height: 1.35,
                      ),
                    ),
                  ),
                ],
              ),
              if (quick.isNotEmpty) ...[
                const SizedBox(height: AppSpacing.lg),
                Row(
                  children: [
                    for (var i = 0; i < quick.length; i++) ...[
                      if (i > 0) const SizedBox(width: AppSpacing.sm),
                      Expanded(child: _QuickFact(fact: quick[i])),
                    ],
                  ],
                ),
              ],
              const SizedBox(height: AppSpacing.lg),
              UiCard(
                shadow: true,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Text(
                      context.tr('properties.detail.features'),
                      style: AppTheme.textStyle(
                        context,
                        fontSize: 16,
                        fontWeight: FontWeight.w800,
                        color: AppColors.navy,
                      ),
                    ),
                    const SizedBox(height: AppSpacing.sm),
                    for (var i = 0; i < facts.length; i++)
                      Container(
                        padding: const EdgeInsets.symmetric(vertical: 11),
                        decoration: BoxDecoration(
                          border: i == facts.length - 1
                              ? null
                              : const Border(
                                  bottom: BorderSide(color: AppColors.border),
                                ),
                        ),
                        child: Row(
                          children: [
                            Expanded(
                              child: Text(
                                facts[i].key,
                                style: AppTheme.textStyle(
                                  context,
                                  fontSize: 14,
                                  color: AppColors.textSecondary,
                                ),
                              ),
                            ),
                            Text(
                              facts[i].value,
                              style: AppTheme.textStyle(
                                context,
                                fontSize: 14.5,
                                fontWeight: FontWeight.w700,
                                color: AppColors.navy,
                              ),
                            ),
                          ],
                        ),
                      ),
                  ],
                ),
              ),
              if (p.description.trim().isNotEmpty) ...[
                const SizedBox(height: AppSpacing.lg),
                UiCard(
                  shadow: true,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Text(
                        context.tr('properties.detail.description'),
                        style: AppTheme.textStyle(
                          context,
                          fontSize: 16,
                          fontWeight: FontWeight.w800,
                          color: AppColors.navy,
                        ),
                      ),
                      const SizedBox(height: AppSpacing.sm),
                      Text(
                        p.description.trim(),
                        style: AppTheme.textStyle(
                          context,
                          fontSize: 14.5,
                          color: AppColors.navy,
                          height: 1.55,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
              if (p.amenities.isNotEmpty) ...[
                const SizedBox(height: AppSpacing.lg),
                UiCard(
                  shadow: true,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.stretch,
                    children: [
                      Text(
                        context.tr('properties.detail.amenities'),
                        style: AppTheme.textStyle(
                          context,
                          fontSize: 16,
                          fontWeight: FontWeight.w800,
                          color: AppColors.navy,
                        ),
                      ),
                      const SizedBox(height: AppSpacing.md),
                      Wrap(
                        spacing: AppSpacing.sm,
                        runSpacing: AppSpacing.sm,
                        children: [
                          for (final a in p.amenities)
                            Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 12,
                                vertical: 8,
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
                                  const Icon(
                                    Icons.check_circle_outline,
                                    size: 16,
                                    color: AppColors.success,
                                  ),
                                  const SizedBox(width: 6),
                                  Flexible(
                                    child: Text(
                                      PropertyFormat.amenityLabel(a),
                                      style: AppTheme.textStyle(
                                        context,
                                        fontSize: 13,
                                        fontWeight: FontWeight.w600,
                                        color: AppColors.navy,
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                        ],
                      ),
                    ],
                  ),
                ),
              ],
              if ((owner != null && owner.isNotEmpty) ||
                  onOpenAgent != null) ...[
                const SizedBox(height: AppSpacing.lg),
                UiCard(
                  shadow: true,
                  onTap: onOpenAgent,
                  child: Row(
                    children: [
                      const UiIconBadge(
                        icon: Icons.badge_outlined,
                        size: 44,
                      ),
                      const SizedBox(width: AppSpacing.md),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            if (owner != null && owner.isNotEmpty)
                              Text(
                                owner,
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: AppTheme.textStyle(
                                  context,
                                  fontSize: 15.5,
                                  fontWeight: FontWeight.w800,
                                  color: AppColors.navy,
                                ),
                              ),
                            Text(
                              onOpenAgent != null
                                  ? st(context, 'prop.viewAgent')
                                  : context.tr('properties.detail.listed_by', {
                                      'name': owner ?? '',
                                    }),
                              style: AppTheme.textStyle(
                                context,
                                fontSize: 13,
                                color: AppColors.textSecondary,
                              ),
                            ),
                          ],
                        ),
                      ),
                      if (onOpenAgent != null)
                        const Icon(
                          Icons.chevron_right,
                          color: AppColors.textSecondary,
                        ),
                    ],
                  ),
                ),
              ],
            ],
          ),
        ),
      ],
    );
  }
}

class _QuickFactData {
  const _QuickFactData(this.icon, this.value, this.label);

  final IconData icon;
  final String value;
  final String label;
}

/// Small rounded tile of the key figures strip (bedrooms, bathrooms, area).
class _QuickFact extends StatelessWidget {
  const _QuickFact({required this.fact});

  final _QuickFactData fact;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 6),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(AppRadius.control),
        border: Border.all(color: AppColors.border),
      ),
      child: Column(
        children: [
          Icon(fact.icon, size: 22, color: AppColors.primary),
          const SizedBox(height: 6),
          FittedBox(
            fit: BoxFit.scaleDown,
            child: Text(
              fact.value,
              textDirection: TextDirection.ltr,
              style: AppTheme.textStyle(
                context,
                fontSize: 15,
                fontWeight: FontWeight.w800,
                color: AppColors.navy,
              ),
            ),
          ),
          Text(
            fact.label,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: AppTheme.textStyle(
              context,
              fontSize: 11.5,
              color: AppColors.textSecondary,
            ),
          ),
        ],
      ),
    );
  }
}

/// Swipeable photos with a counter; a tap opens them full screen.
class _Gallery extends StatefulWidget {
  const _Gallery({required this.urls});

  final List<String> urls;

  @override
  State<_Gallery> createState() => _GalleryState();
}

class _GalleryState extends State<_Gallery> {
  final _controller = PageController();
  int _page = 0;

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  Widget _placeholder(BuildContext context) {
    return Container(
      color: AppColors.surfaceSoft,
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          const Icon(
            Icons.home_work_outlined,
            size: 56,
            color: AppColors.textSecondary,
          ),
          const SizedBox(height: AppSpacing.sm),
          Text(
            context.tr('properties.detail.no_photo'),
            style: const TextStyle(color: AppColors.textSecondary),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final urls = widget.urls;

    return AspectRatio(
      aspectRatio: 4 / 3,
      child: urls.isEmpty
          ? _placeholder(context)
          : Stack(
              fit: StackFit.expand,
              children: [
                PageView.builder(
                  controller: _controller,
                  itemCount: urls.length,
                  onPageChanged: (i) => setState(() => _page = i),
                  itemBuilder: (context, i) => GestureDetector(
                    onTap: () => context.toPage<void>(
                      _FullScreenGallery(urls: urls, initialIndex: i),
                    ),
                    child: CachedNetworkImage(
                      imageUrl: urls[i],
                      fit: BoxFit.cover,
                      placeholder: (_, _) =>
                          Container(color: AppColors.surfaceSoft),
                      errorWidget: (_, _, _) => _placeholder(context),
                    ),
                  ),
                ),
                if (urls.length > 1)
                  PositionedDirectional(
                    bottom: AppSpacing.md,
                    end: AppSpacing.md,
                    child: Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: AppSpacing.md,
                        vertical: 4,
                      ),
                      decoration: BoxDecoration(
                        color: Colors.black54,
                        borderRadius: BorderRadius.circular(AppRadius.pill),
                      ),
                      child: Text(
                        context.tr('properties.detail.photo_count', {
                          'current': _page + 1,
                          'total': urls.length,
                        }),
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 12,
                        ),
                      ),
                    ),
                  ),
              ],
            ),
    );
  }
}

class _FullScreenGallery extends StatefulWidget {
  const _FullScreenGallery({required this.urls, required this.initialIndex});

  final List<String> urls;
  final int initialIndex;

  @override
  State<_FullScreenGallery> createState() => _FullScreenGalleryState();
}

class _FullScreenGalleryState extends State<_FullScreenGallery> {
  late final PageController _controller;
  late int _page;

  @override
  void initState() {
    super.initState();
    _page = widget.initialIndex;
    _controller = PageController(initialPage: widget.initialIndex);
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.black,
      appBar: AppBar(
        backgroundColor: Colors.black,
        foregroundColor: Colors.white,
        title: Text(
          context.tr('properties.detail.photo_count', {
            'current': _page + 1,
            'total': widget.urls.length,
          }),
        ),
      ),
      body: PageView.builder(
        controller: _controller,
        itemCount: widget.urls.length,
        onPageChanged: (i) => setState(() => _page = i),
        itemBuilder: (context, i) => InteractiveViewer(
          minScale: 1,
          maxScale: 4,
          child: Center(
            child: CachedNetworkImage(
              imageUrl: widget.urls[i],
              fit: BoxFit.contain,
              placeholder: (_, _) =>
                  const Center(child: CircularProgressIndicator()),
              errorWidget: (_, _, _) => const Icon(
                Icons.image_not_supported_outlined,
                color: Colors.white70,
                size: 48,
              ),
            ),
          ),
        ),
      ),
    );
  }
}

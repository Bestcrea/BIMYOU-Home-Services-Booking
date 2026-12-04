class ServiceCategory {
  ServiceCategory({
    required this.id,
    required this.name,
    required this.slug,
    this.icon,
    this.children = const [],
  });

  final int id;
  final String name;
  final String slug;
  final String? icon;
  final List<ServiceCategory> children;

  /// Slug of the "Land & Houses for Sale" category on the backend.
  static const String realEstateSlug = 'land-houses-for-sale';

  /// Specialisms of that category: slug => property type of the listings.
  static const Map<String, String> _realEstateTypes = {
    'land-houses-for-sale-land-for-sale': 'land',
    'land-houses-for-sale-houses-for-sale': 'house',
    'land-houses-for-sale-villas-for-sale': 'villa',
    'land-houses-for-sale-apartments-for-sale': 'apartment',
    'land-houses-for-sale-riads-for-sale': 'riad',
    'land-houses-for-sale-farms-for-sale': 'farm',
  };

  /// True for the real-estate category and its specialisms: they open the
  /// listings screen, not the tradespeople search.
  bool get isRealEstate =>
      slug == realEstateSlug || slug.startsWith('$realEstateSlug-');

  /// Property type to pre-select for a real-estate specialism, if any.
  String? get realEstatePropertyType => _realEstateTypes[slug];

  factory ServiceCategory.fromJson(Map<String, dynamic> json) {
    final kids = json['children'];
    return ServiceCategory(
      id: json['id'] as int,
      name: json['name'] as String? ?? '',
      slug: json['slug'] as String? ?? '',
      icon: json['icon'] as String?,
      children: kids is List
          ? kids
                .whereType<Map<String, dynamic>>()
                .map(ServiceCategory.fromJson)
                .toList()
          : const [],
    );
  }
}

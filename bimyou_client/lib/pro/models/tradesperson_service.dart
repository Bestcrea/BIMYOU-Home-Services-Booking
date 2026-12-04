import 'service_category.dart';

class TradespersonService {
  TradespersonService({
    required this.id,
    required this.categoryId,
    this.title,
    this.coverUrl,
    required this.priceType,
    required this.basePrice,
    this.description,
    this.address,
    this.city,
    this.phone,
    this.whatsapp,
    this.availability,
    this.images = const <ServiceImage>[],
    this.isActive = true,
    this.category,
  });

  final int id;
  final int categoryId;
  final String? title;
  final String? coverUrl;
  final String priceType; // hourly | fixed | quote
  final int basePrice; // minor units
  final String? description;
  final String? address;
  final String? city;
  final String? phone;
  final String? whatsapp;
  final String? availability;

  /// Gallery of the service (the cover is one of them when there is no
  /// separate cover).
  final List<ServiceImage> images;
  final bool isActive;
  final ServiceCategory? category;

  factory TradespersonService.fromJson(Map<String, dynamic> json) {
    final categoryJson = json['category'];
    return TradespersonService(
      id: json['id'] as int,
      categoryId: json['category_id'] as int,
      title: json['title'] as String?,
      coverUrl: json['cover_url'] as String?,
      priceType: json['price_type'] as String? ?? 'quote',
      basePrice: (json['base_price'] as num?)?.toInt() ?? 0,
      description: json['description'] as String?,
      address: json['address'] as String?,
      city: json['city'] as String?,
      phone: json['phone'] as String?,
      whatsapp: json['whatsapp'] as String?,
      availability: json['availability'] as String?,
      images: json['images'] is List
          ? [
              for (final item in json['images'] as List)
                if (item is Map<String, dynamic>) ServiceImage.fromJson(item),
            ]
          : const <ServiceImage>[],
      isActive: json['is_active'] as bool? ?? true,
      category: categoryJson is Map<String, dynamic>
          ? ServiceCategory.fromJson(categoryJson)
          : null,
    );
  }

  double get basePriceInUnits => basePrice / 100;

  /// The mission title chosen by the professional, else the category name.
  String? get displayTitle {
    final t = title?.trim();
    if (t != null && t.isNotEmpty) return t;
    return category?.name;
  }
}

/// One photo of a service gallery.
class ServiceImage {
  const ServiceImage({required this.id, required this.url});

  final int id;
  final String url;

  factory ServiceImage.fromJson(Map<String, dynamic> json) => ServiceImage(
    id: (json['id'] as num?)?.toInt() ?? 0,
    url: json['url'] as String? ?? '',
  );
}

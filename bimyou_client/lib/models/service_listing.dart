import 'package:bimyou_client/helper/json_num.dart';
/// A published service (mission) shown as a card: cover, title, price, city.
/// Shape returned by `GET /services/listings`.
class ServiceListing {
  ServiceListing({
    required this.id,
    required this.title,
    this.coverUrl,
    required this.priceType,
    required this.basePrice,
    this.city,
    this.description,
    this.categoryId,
    this.categoryName,
    this.categorySlug,
    required this.tradespersonId,
    this.tradespersonName,
    this.tradespersonAvatarUrl,
    this.ratingAvg,
  });

  final int id;
  final String title;
  final String? coverUrl;
  final String priceType; // hourly | fixed | quote
  final int basePrice; // minor units
  final String? city;
  final String? description;
  final int? categoryId;
  final String? categoryName;
  final String? categorySlug;
  final int tradespersonId;
  final String? tradespersonName;
  final String? tradespersonAvatarUrl;
  final double? ratingAvg;

  factory ServiceListing.fromJson(Map<String, dynamic> json) {
    final category = json['category'];
    final pro = json['tradesperson'];
    return ServiceListing(
      id: json['id'] as int,
      title: json['title'] as String? ?? '',
      coverUrl: json['cover_url'] as String?,
      priceType: json['price_type'] as String? ?? 'quote',
      basePrice: (json['base_price'] as num?)?.toInt() ?? 0,
      city: json['city'] as String?,
      description: json['description'] as String?,
      categoryId: category is Map<String, dynamic>
          ? (category['id'] as num?)?.toInt()
          : null,
      categoryName: category is Map<String, dynamic>
          ? category['name'] as String?
          : null,
      categorySlug: category is Map<String, dynamic>
          ? category['slug'] as String?
          : null,
      tradespersonId: pro is Map<String, dynamic>
          ? (pro['id'] as num?)?.toInt() ?? 0
          : 0,
      tradespersonName: pro is Map<String, dynamic>
          ? pro['name'] as String?
          : null,
      tradespersonAvatarUrl: pro is Map<String, dynamic>
          ? pro['avatar_url'] as String?
          : null,
      ratingAvg: pro is Map<String, dynamic>
          ? asDouble(pro['rating_avg'])
          : null,
    );
  }
}

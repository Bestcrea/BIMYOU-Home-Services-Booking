import 'service_category.dart';

class TradespersonService {
  TradespersonService({
    required this.id,
    required this.categoryId,
    this.title,
    this.coverUrl,
    required this.priceType,
    required this.basePrice,
    this.category,
  });

  final int id;
  final int categoryId;
  final String? title;
  final String? coverUrl;
  final String priceType; // hourly | fixed | quote
  final int basePrice; // minor units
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
      category: categoryJson is Map<String, dynamic>
          ? ServiceCategory.fromJson(categoryJson)
          : null,
    );
  }

  double get basePriceInUnits => basePrice / 100;

  /// The title chosen by the professional, else the category name.
  String? get displayTitle {
    final t = title?.trim();
    if (t != null && t.isNotEmpty) return t;
    return category?.name;
  }
}

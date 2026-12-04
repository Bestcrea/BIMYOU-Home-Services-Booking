import 'service_category.dart';

class Offer {
  Offer({
    required this.id,
    required this.title,
    this.description,
    this.imageUrl,
    this.category,
    this.startsAt,
    this.endsAt,
  });

  final int id;
  final String title;
  final String? description;
  final String? imageUrl;
  final ServiceCategory? category;
  final DateTime? startsAt;
  final DateTime? endsAt;

  factory Offer.fromJson(Map<String, dynamic> json) {
    final categoryJson = json['category'];
    return Offer(
      id: json['id'] as int,
      title: json['title'] as String? ?? '',
      description: json['description'] as String?,
      imageUrl: json['image_url'] as String?,
      category: categoryJson is Map<String, dynamic> && categoryJson.isNotEmpty
          ? ServiceCategory.fromJson(categoryJson)
          : null,
      startsAt: json['starts_at'] != null
          ? DateTime.tryParse(json['starts_at'] as String)?.toLocal()
          : null,
      endsAt: json['ends_at'] != null
          ? DateTime.tryParse(json['ends_at'] as String)?.toLocal()
          : null,
    );
  }
}

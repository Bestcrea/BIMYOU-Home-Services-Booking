class AppSlider {
  AppSlider({
    required this.id,
    required this.title,
    required this.imageUrl,
    this.linkUrl,
    this.sortOrder = 0,
  });

  final int id;
  final String title;
  final String imageUrl;
  final String? linkUrl;
  final int sortOrder;

  factory AppSlider.fromJson(Map<String, dynamic> json) {
    return AppSlider(
      id: json['id'] as int,
      title: json['title'] as String? ?? '',
      imageUrl: json['image_url'] as String? ?? '',
      linkUrl: json['link_url'] as String?,
      sortOrder: (json['sort_order'] as num?)?.toInt() ?? 0,
    );
  }
}

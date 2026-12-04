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

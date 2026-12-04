/// One photo of the professional's past work.
class PortfolioImage {
  PortfolioImage({required this.id, required this.url, this.caption});

  final int id;
  final String url;
  final String? caption;

  factory PortfolioImage.fromJson(Map<String, dynamic> json) {
    return PortfolioImage(
      id: json['id'] as int,
      url: json['url'] as String? ?? '',
      caption: json['caption'] as String?,
    );
  }
}

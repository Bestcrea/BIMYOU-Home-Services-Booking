class Review {
  Review({
    required this.id,
    required this.bookingId,
    required this.rating,
    this.comment,
    this.clientId,
    this.clientName,
    this.createdAt,
  });

  final int id;
  final int bookingId;
  final int rating;
  final String? comment;
  final int? clientId;
  final String? clientName;
  final DateTime? createdAt;

  factory Review.fromJson(Map<String, dynamic> json) {
    final client = json['client'];
    return Review(
      id: json['id'] as int,
      bookingId: json['booking_id'] as int,
      rating: (json['rating'] as num?)?.toInt() ?? 0,
      comment: json['comment'] as String?,
      clientId: client is Map<String, dynamic> ? client['id'] as int? : null,
      clientName: client is Map<String, dynamic>
          ? client['name'] as String?
          : null,
      createdAt: json['created_at'] != null
          ? DateTime.tryParse(json['created_at'] as String)?.toLocal()
          : null,
    );
  }
}

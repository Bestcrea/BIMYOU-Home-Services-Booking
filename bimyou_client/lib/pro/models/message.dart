class BookingMessage {
  BookingMessage({
    required this.id,
    required this.bookingId,
    required this.senderId,
    this.body,
    this.attachmentPath,
    this.createdAt,
  });

  final int id;
  final int bookingId;
  final int senderId;
  final String? body;
  final String? attachmentPath;
  final DateTime? createdAt;

  factory BookingMessage.fromJson(Map<String, dynamic> json) {
    return BookingMessage(
      id: json['id'] as int,
      bookingId: json['booking_id'] as int,
      senderId: json['sender_id'] as int,
      body: json['body'] as String?,
      attachmentPath: json['attachment_path'] as String?,
      createdAt: json['created_at'] != null
          ? DateTime.tryParse(json['created_at'] as String)?.toLocal()
          : null,
    );
  }
}

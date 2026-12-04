class Dispute {
  Dispute({
    required this.id,
    required this.bookingId,
    this.raisedBy,
    required this.reason,
    required this.status,
    this.resolutionNotes,
    this.createdAt,
  });

  final int id;
  final int bookingId;
  final int? raisedBy;
  final String reason;
  final String status;
  final String? resolutionNotes;
  final DateTime? createdAt;

  factory Dispute.fromJson(Map<String, dynamic> json) {
    return Dispute(
      id: json['id'] as int,
      bookingId: json['booking_id'] as int,
      raisedBy: json['raised_by'] as int?,
      reason: json['reason'] as String? ?? '',
      status: json['status'] as String? ?? 'open',
      resolutionNotes: json['resolution_notes'] as String?,
      createdAt: json['created_at'] != null
          ? DateTime.tryParse(json['created_at'] as String)?.toLocal()
          : null,
    );
  }
}

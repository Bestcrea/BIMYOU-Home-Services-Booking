enum DocumentStatus { pending, approved, rejected }

DocumentStatus documentStatusFromString(String? value) {
  switch (value) {
    case 'approved':
      return DocumentStatus.approved;
    case 'rejected':
      return DocumentStatus.rejected;
    default:
      return DocumentStatus.pending;
  }
}

class TradespersonDocument {
  TradespersonDocument({
    required this.id,
    required this.type,
    required this.fileUrl,
    required this.status,
    this.createdAt,
  });

  final int id;
  final String type;
  final String? fileUrl;
  final DocumentStatus status;
  final DateTime? createdAt;

  factory TradespersonDocument.fromJson(Map<String, dynamic> json) {
    return TradespersonDocument(
      id: json['id'] as int,
      type: json['type'] as String? ?? '',
      fileUrl: json['file_url'] as String?,
      status: documentStatusFromString(json['status'] as String?),
      createdAt: json['created_at'] != null
          ? DateTime.tryParse(json['created_at'] as String)?.toLocal()
          : null,
    );
  }
}

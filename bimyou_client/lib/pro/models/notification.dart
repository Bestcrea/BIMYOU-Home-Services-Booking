import '../l10n/l10n.dart';

class AppNotification {
  AppNotification({
    required this.id,
    required this.type,
    required this.payload,
    this.readAt,
    this.createdAt,
  });

  final int id;
  final String type;
  final Map<String, dynamic> payload;
  final DateTime? readAt;
  final DateTime? createdAt;

  bool get isUnread => readAt == null;

  factory AppNotification.fromJson(Map<String, dynamic> json) {
    final payload = json['payload'];
    return AppNotification(
      id: json['id'] as int,
      type: json['type'] as String? ?? '',
      payload: payload is Map<String, dynamic> ? payload : const {},
      readAt: json['read_at'] != null
          ? DateTime.tryParse(json['read_at'] as String)?.toLocal()
          : null,
      createdAt: json['created_at'] != null
          ? DateTime.tryParse(json['created_at'] as String)?.toLocal()
          : null,
    );
  }

  /// Human-friendly one-liner derived from [type]/[payload] for the list UI.
  String get title {
    switch (type) {
      case 'booking.offered':
        return L10n.tr('notifications.type.bookingOffered');
      case 'booking.status_changed':
        return L10n.tr('notifications.type.bookingStatusChanged');
      case 'message.new':
        return L10n.tr('notifications.type.messageNew');
      case 'payment.captured':
        return L10n.tr('notifications.type.paymentCaptured');
      case 'verification.approved':
        return L10n.tr('notifications.type.verificationApproved');
      case 'verification.rejected':
        return L10n.tr('notifications.type.verificationRejected');
      default:
        final custom = payload['title'];
        return custom is String && custom.isNotEmpty
            ? custom
            : L10n.tr('notifications.type.default');
    }
  }
}

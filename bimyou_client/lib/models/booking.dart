import 'package:intl/intl.dart';

import '../l10n/l10n.dart';
import 'service_category.dart';
import 'user.dart';
import 'package:bimyou_client/helper/json_num.dart';

enum BookingStatus {
  pending,
  accepted,
  inProgress,
  completed,
  cancelled,
  disputed,
}

BookingStatus bookingStatusFromString(String? value) {
  switch (value) {
    case 'accepted':
      return BookingStatus.accepted;
    case 'in_progress':
      return BookingStatus.inProgress;
    case 'completed':
      return BookingStatus.completed;
    case 'cancelled':
      return BookingStatus.cancelled;
    case 'disputed':
      return BookingStatus.disputed;
    default:
      return BookingStatus.pending;
  }
}

extension BookingStatusX on BookingStatus {
  String get apiValue {
    switch (this) {
      case BookingStatus.pending:
        return 'pending';
      case BookingStatus.accepted:
        return 'accepted';
      case BookingStatus.inProgress:
        return 'in_progress';
      case BookingStatus.completed:
        return 'completed';
      case BookingStatus.cancelled:
        return 'cancelled';
      case BookingStatus.disputed:
        return 'disputed';
    }
  }

  /// Translation key of the status label (`status.pending`, ...).
  String get labelKey => 'status.$apiValue';

  /// Translation key of the one-line explanation of the status.
  String get descriptionKey => 'status.desc.$apiValue';

  /// Label in the current UI language (see lib/l10n/strings/status.dart).
  String get label => L10n.tr(labelKey);
}

/// "12 Oct 2026, 2:30 PM" in the UI language (Latin digits also for Arabic).
String formatBookingDate(DateTime date) =>
    DateFormat.yMMMd(L10n.formatLocale).add_jm().format(date);

/// Time of day only ("2:30 PM") in the UI language.
String formatBookingTime(DateTime date) =>
    DateFormat.jm(L10n.formatLocale).format(date);

/// Date only ("12 Oct 2026") in the UI language.
String formatBookingDay(DateTime date) =>
    DateFormat.yMMMd(L10n.formatLocale).format(date);

/// Keeps a left-to-right token ("#12", "120,00 €") in one piece inside Arabic
/// (right-to-left) sentences. Harmless in French and English.
String isolateLtr(String text) => '\u2066$text\u2069';

/// Booking reference such as "#12", safe to embed in any sentence.
String bookingRef(int id) => isolateLtr('#$id');

class Booking {
  Booking({
    required this.id,
    required this.status,
    required this.description,
    required this.address,
    this.lat,
    this.lng,
    this.scheduledAt,
    this.category,
    this.client,
    this.tradesperson,
    this.createdAt,
    this.updatedAt,
    this.amount,
    this.isPaid,
    this.hasReview,
  });

  final int id;
  final BookingStatus status;
  final String description;
  final String address;
  final double? lat;
  final double? lng;
  final DateTime? scheduledAt;
  final ServiceCategory? category;
  final BimyouUser? client;
  final BimyouUser? tradesperson;
  final DateTime? createdAt;
  final DateTime? updatedAt;

  /// Chargeable amount in minor units (single-booking responses only).
  final int? amount;

  /// Server-side truth; null when the endpoint did not say.
  final bool? isPaid;
  final bool? hasReview;

  factory Booking.fromJson(Map<String, dynamic> json) {
    final categoryJson = json['category'];
    final clientJson = json['client'];
    final proJson = json['tradesperson'];

    return Booking(
      id: json['id'] as int,
      status: bookingStatusFromString(json['status'] as String?),
      description: json['description'] as String? ?? '',
      address: json['address'] as String? ?? '',
      lat: asDouble(json['lat']),
      lng: asDouble(json['lng']),
      scheduledAt: json['scheduled_at'] != null
          ? DateTime.tryParse(json['scheduled_at'] as String)?.toLocal()
          : null,
      category: categoryJson is Map<String, dynamic>
          ? ServiceCategory.fromJson(categoryJson)
          : null,
      client: clientJson is Map<String, dynamic> && clientJson.isNotEmpty
          ? BimyouUser.fromJson(clientJson)
          : null,
      tradesperson: proJson is Map<String, dynamic> && proJson.isNotEmpty
          ? BimyouUser.fromJson(proJson)
          : null,
      createdAt: json['created_at'] != null
          ? DateTime.tryParse(json['created_at'] as String)?.toLocal()
          : null,
      updatedAt: json['updated_at'] != null
          ? DateTime.tryParse(json['updated_at'] as String)?.toLocal()
          : null,
      amount: (json['amount'] as num?)?.toInt(),
      isPaid: json['is_paid'] as bool?,
      hasReview: json['has_review'] as bool?,
    );
  }

  /// Mirrors BookingPolicy on the backend for the *client* role only — this
  /// app never shows a tradesperson-only action (accept/start/complete).
  bool get canCancel =>
      status == BookingStatus.pending || status == BookingStatus.accepted;

  /// The backend also requires that no payment exists yet; `is_paid` in the
  /// booking payload tells us. When it is absent we stay optimistic and let the
  /// server's error explain.
  bool get canPay => status == BookingStatus.completed && isPaid != true;

  bool get canReview => status == BookingStatus.completed && hasReview != true;
}

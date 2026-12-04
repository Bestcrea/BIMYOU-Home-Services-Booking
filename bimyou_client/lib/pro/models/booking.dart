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

  /// Translation key of the status name (`status.*`).
  String get labelKey {
    switch (this) {
      case BookingStatus.pending:
        return 'status.pending';
      case BookingStatus.accepted:
        return 'status.accepted';
      case BookingStatus.inProgress:
        return 'status.inProgress';
      case BookingStatus.completed:
        return 'status.completed';
      case BookingStatus.cancelled:
        return 'status.cancelled';
      case BookingStatus.disputed:
        return 'status.disputed';
    }
  }

  /// Status name in the current language. Widgets should prefer
  /// `context.tr(status.labelKey)` so they follow language changes.
  String get label => L10n.tr(labelKey);
}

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
    );
  }

  /// Actions the tradesperson may legally take from the current status,
  /// mirroring BookingPolicy::updateStatus on the backend. Never show an
  /// action the backend would reject.
  List<BookingStatus> get availableActionsForPro {
    switch (status) {
      case BookingStatus.pending:
        return [BookingStatus.accepted, BookingStatus.cancelled];
      case BookingStatus.accepted:
        return [BookingStatus.inProgress, BookingStatus.cancelled];
      case BookingStatus.inProgress:
        return [BookingStatus.completed];
      default:
        return const [];
    }
  }
}

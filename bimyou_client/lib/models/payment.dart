import 'booking.dart';

class Payment {
  Payment({
    required this.id,
    required this.bookingId,
    required this.amount,
    required this.platformFee,
    required this.payoutAmount,
    required this.status,
    this.provider,
    this.providerRef,
    this.paidAt,
    this.booking,
  });

  final int id;
  final int bookingId;
  final int amount;
  final int platformFee;
  final int payoutAmount;
  final String status;
  final String? provider;
  final String? providerRef;
  final DateTime? paidAt;
  final Booking? booking;

  double get amountInUnits => amount / 100;

  factory Payment.fromJson(Map<String, dynamic> json) {
    final bookingJson = json['booking'];
    return Payment(
      id: json['id'] as int,
      bookingId: json['booking_id'] as int,
      amount: (json['amount'] as num?)?.toInt() ?? 0,
      platformFee: (json['platform_fee'] as num?)?.toInt() ?? 0,
      payoutAmount: (json['payout_amount'] as num?)?.toInt() ?? 0,
      status: json['status'] as String? ?? 'captured',
      provider: json['provider'] as String?,
      providerRef: json['provider_ref'] as String?,
      paidAt: json['paid_at'] != null
          ? DateTime.tryParse(json['paid_at'] as String)?.toLocal()
          : null,
      booking: bookingJson is Map<String, dynamic> && bookingJson.isNotEmpty
          ? Booking.fromJson(bookingJson)
          : null,
    );
  }
}

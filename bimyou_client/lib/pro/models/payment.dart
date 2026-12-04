import 'booking.dart';

class EarningsPayment {
  EarningsPayment({
    required this.id,
    required this.bookingId,
    required this.amount,
    required this.platformFee,
    required this.payoutAmount,
    required this.status,
    this.paidAt,
    this.booking,
  });

  final int id;
  final int bookingId;
  final int amount;
  final int platformFee;
  final int payoutAmount;
  final String status;
  final DateTime? paidAt;
  final Booking? booking;

  double get payoutInUnits => payoutAmount / 100;

  factory EarningsPayment.fromJson(Map<String, dynamic> json) {
    final bookingJson = json['booking'];
    return EarningsPayment(
      id: json['id'] as int,
      bookingId: json['booking_id'] as int,
      amount: (json['amount'] as num?)?.toInt() ?? 0,
      platformFee: (json['platform_fee'] as num?)?.toInt() ?? 0,
      payoutAmount: (json['payout_amount'] as num?)?.toInt() ?? 0,
      status: json['status'] as String? ?? 'captured',
      paidAt: json['paid_at'] != null
          ? DateTime.tryParse(json['paid_at'] as String)?.toLocal()
          : null,
      booking: bookingJson is Map<String, dynamic> && bookingJson.isNotEmpty
          ? Booking.fromJson(bookingJson)
          : null,
    );
  }
}

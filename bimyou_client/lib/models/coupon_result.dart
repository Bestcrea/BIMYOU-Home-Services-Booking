class CouponResult {
  CouponResult({
    required this.code,
    required this.originalAmount,
    required this.discount,
    required this.amount,
  });

  final String code;
  final int originalAmount;
  final int discount;
  final int amount;

  double get amountInUnits => amount / 100;
  double get discountInUnits => discount / 100;

  factory CouponResult.fromJson(Map<String, dynamic> json) {
    return CouponResult(
      code: json['code'] as String? ?? '',
      originalAmount: (json['original_amount'] as num?)?.toInt() ?? 0,
      discount: (json['discount'] as num?)?.toInt() ?? 0,
      amount: (json['amount'] as num?)?.toInt() ?? 0,
    );
  }
}

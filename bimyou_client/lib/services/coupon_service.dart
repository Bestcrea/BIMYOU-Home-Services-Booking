import 'package:flutter/foundation.dart';

import '../data/network/api_urls.dart';
import '../data/network/app_exceptions.dart';
import '../data/network/network_api_services.dart';
import '../models/coupon_result.dart';

/// Validates a coupon code against a booking amount before payment.
/// Stateless per-call — the booking/payment screen owns the outcome.
class CouponService extends ChangeNotifier {
  CouponService(this._api);

  final NetworkApiServices _api;

  bool isValidating = false;
  String? validationError;
  CouponResult? result;

  Future<bool> validate({
    required String code,
    required int bookingAmountMinorUnits,
  }) async {
    isValidating = true;
    validationError = null;
    notifyListeners();

    try {
      final json = await _api.post(
        ApiUrls.couponsValidate,
        body: {'code': code, 'booking_amount': bookingAmountMinorUnits},
        requestName: 'validateCoupon',
      );
      final data = json?['data'];
      if (data is Map<String, dynamic>) {
        result = CouponResult.fromJson(data);
        return true;
      }
      return false;
    } on AppException catch (e) {
      validationError = e.toString();
      result = null;
      return false;
    } catch (e, st) {
      debugPrint('CouponService.validate: $e\n$st');
      validationError = kUnexpectedErrorMessage;
      result = null;
      return false;
    } finally {
      isValidating = false;
      notifyListeners();
    }
  }

  void reset() {
    result = null;
    validationError = null;
    notifyListeners();
  }
}

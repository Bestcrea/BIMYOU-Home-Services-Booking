import 'package:flutter/foundation.dart';

import '../data/network/api_urls.dart';
import '../data/network/app_exceptions.dart';
import '../data/network/network_api_services.dart';
import '../helper/safe_change_notifier.dart';
import '../models/booking.dart';
import '../models/dispute.dart';
import '../models/payment.dart';
import '../models/review.dart';
import 'auth_token_service.dart';

/// Client-side booking lifecycle: create, list own bookings, view one,
/// cancel, pay, review, dispute. This app never drives the tradesperson-only
/// transitions (accept/start/complete) — see BookingPolicy on the backend.
class BookingService extends ChangeNotifier with SafeChangeNotifier {
  BookingService(this._api, this._tokenService);

  final NetworkApiServices _api;
  final AuthTokenService _tokenService;

  // --- List ---
  List<Booking> bookings = [];
  bool isLoading = false;
  String? error;

  Future<void> loadBookings({String? status}) async {
    isLoading = true;
    error = null;
    notifyListeners();

    try {
      final json = await _api.get(
        ApiUrls.clientBookings(status: status),
        headers: _tokenService.authHeaders,
        requestName: 'clientBookings',
      );
      final data = json?['data'];
      bookings = data is List
          ? data
                .whereType<Map<String, dynamic>>()
                .map(Booking.fromJson)
                .toList()
          : [];
    } on AppException catch (e) {
      error = e.toString();
      bookings = [];
    } catch (e, st) {
      debugPrint('BookingService.loadBookings: $e\n$st');
      error = kUnexpectedErrorMessage;
      bookings = [];
    } finally {
      isLoading = false;
      notifyListeners();
    }
  }

  // --- Detail ---
  Booking? selected;
  bool isLoadingDetail = false;
  String? detailError;

  int _detailRequest = 0;

  Future<void> loadBooking(int id) async {
    // Only the newest request may write its result: opening booking B while
    // booking A is still loading must not end up showing A.
    final request = ++_detailRequest;
    isLoadingDetail = true;
    detailError = null;
    notifyListeners();

    try {
      final json = await _api.get(
        ApiUrls.booking(id),
        headers: _tokenService.authHeaders,
        requestName: 'booking',
      );
      if (request != _detailRequest) return;
      final data = json?['data'];
      selected = data is Map<String, dynamic> ? Booking.fromJson(data) : null;
    } on AppException catch (e) {
      if (request != _detailRequest) return;
      detailError = e.toString();
      selected = null;
    } catch (e, st) {
      debugPrint('BookingService.loadBooking: $e\n$st');
      if (request != _detailRequest) return;
      detailError = kUnexpectedErrorMessage;
      selected = null;
    } finally {
      if (request == _detailRequest) {
        isLoadingDetail = false;
        notifyListeners();
      }
    }
  }

  // --- Create ---
  bool isCreating = false;
  String? createError;

  Future<Booking?> createBooking({
    required int categoryId,
    int? tradespersonId,
    required String description,
    required String address,
    required double lat,
    required double lng,
    required DateTime scheduledAt,
  }) async {
    if (isCreating) return null;
    isCreating = true;
    createError = null;
    notifyListeners();

    try {
      final json = await _api.post(
        ApiUrls.bookings,
        headers: _tokenService.authHeaders,
        body: {
          'category_id': categoryId,
          'tradesperson_id': ?tradespersonId,
          'description': description,
          'address': address,
          'lat': lat,
          'lng': lng,
          'scheduled_at': scheduledAt.toIso8601String(),
        },
        requestName: 'createBooking',
      );
      final data = json?['data'];
      if (data is Map<String, dynamic>) {
        final booking = Booking.fromJson(data);
        bookings = [booking, ...bookings];
        return booking;
      }
      return null;
    } on AppException catch (e) {
      createError = e.toString();
      return null;
    } catch (e, st) {
      debugPrint('BookingService.createBooking: $e\n$st');
      createError = kUnexpectedErrorMessage;
      return null;
    } finally {
      isCreating = false;
      notifyListeners();
    }
  }

  // --- Cancel ---
  bool isCancelling = false;
  String? cancelError;

  Future<bool> cancel(int bookingId) async {
    if (isCancelling) return false;
    isCancelling = true;
    cancelError = null;
    notifyListeners();

    try {
      final json = await _api.put(
        ApiUrls.bookingStatus(bookingId),
        headers: _tokenService.authHeaders,
        body: {'status': 'cancelled'},
        requestName: 'cancelBooking',
      );
      final data = json?['data'];
      if (data is Map<String, dynamic>) {
        selected = Booking.fromJson(data);
      }
      return true;
    } on AppException catch (e) {
      cancelError = e.toString();
      return false;
    } catch (e, st) {
      debugPrint('BookingService.cancel: $e\n$st');
      cancelError = kUnexpectedErrorMessage;
      return false;
    } finally {
      isCancelling = false;
      notifyListeners();
    }
  }

  // --- Pay ---
  bool isPaying = false;
  String? payError;
  Payment? lastPayment;

  Future<Payment?> pay(int bookingId) async {
    // Never charge twice from a double tap (or a second screen).
    if (isPaying) return null;
    isPaying = true;
    payError = null;
    notifyListeners();

    try {
      final json = await _api.post(
        ApiUrls.bookingPay(bookingId),
        headers: _tokenService.authHeaders,
        requestName: 'payBooking',
      );
      final data = json?['data'];
      if (data is Map<String, dynamic>) {
        lastPayment = Payment.fromJson(data);
        return lastPayment;
      }
      return null;
    } on AppException catch (e) {
      payError = e.toString();
      return null;
    } catch (e, st) {
      debugPrint('BookingService.pay: $e\n$st');
      payError = kUnexpectedErrorMessage;
      return null;
    } finally {
      isPaying = false;
      notifyListeners();
    }
  }

  // --- Review ---
  bool isReviewing = false;
  String? reviewError;

  Future<Review?> review(
    int bookingId, {
    required int rating,
    String? comment,
  }) async {
    if (isReviewing) return null;
    isReviewing = true;
    reviewError = null;
    notifyListeners();

    try {
      final json = await _api.post(
        ApiUrls.bookingReview(bookingId),
        headers: _tokenService.authHeaders,
        body: {'rating': rating, 'comment': ?comment},
        requestName: 'reviewBooking',
      );
      final data = json?['data'];
      return data is Map<String, dynamic> ? Review.fromJson(data) : null;
    } on AppException catch (e) {
      reviewError = e.toString();
      return null;
    } catch (e, st) {
      debugPrint('BookingService.review: $e\n$st');
      reviewError = kUnexpectedErrorMessage;
      return null;
    } finally {
      isReviewing = false;
      notifyListeners();
    }
  }

  // --- Dispute ---
  bool isDisputing = false;
  String? disputeError;

  Future<Dispute?> dispute(int bookingId, {required String reason}) async {
    if (isDisputing) return null;
    isDisputing = true;
    disputeError = null;
    notifyListeners();

    try {
      final json = await _api.post(
        ApiUrls.bookingDispute(bookingId),
        headers: _tokenService.authHeaders,
        body: {'reason': reason},
        requestName: 'disputeBooking',
      );
      final data = json?['data'];
      if (data is Map<String, dynamic>) {
        final created = Dispute.fromJson(data);
        final bookingJson = data['booking'];
        if (bookingJson is Map<String, dynamic> && bookingJson['id'] is int) {
          selected = Booking.fromJson(bookingJson);
        } else if (selected?.id == bookingId) {
          // The response did not carry the updated booking: the report was
          // recorded, so fetch the current state instead of showing a stale copy.
          await loadBooking(bookingId);
        }
        return created;
      }
      return null;
    } on AppException catch (e) {
      disputeError = e.toString();
      return null;
    } catch (e, st) {
      debugPrint('BookingService.dispute: $e\n$st');
      disputeError = kUnexpectedErrorMessage;
      return null;
    } finally {
      isDisputing = false;
      notifyListeners();
    }
  }
}

import 'package:flutter/foundation.dart';

import '../data/network/api_urls.dart';
import '../l10n/l10n.dart';
import '../data/network/app_exceptions.dart';
import '../data/network/network_api_services.dart';
import '../models/booking.dart';
import 'auth_token_service.dart';

/// Booking requests for the authenticated pro: list + detail + status
/// transitions (accept/start/complete/cancel).
class BookingService extends ChangeNotifier {
  BookingService(this._api, this._tokenService);

  final NetworkApiServices _api;
  final AuthTokenService _tokenService;

  List<Booking> jobs = [];
  bool isLoading = false;
  String? error;

  Booking? selected;
  bool isLoadingDetail = false;
  String? detailError;

  bool isUpdatingStatus = false;
  String? statusError;

  String? statusFilter;

  // Each load gets a number; a response that is no longer the latest request
  // (the pro switched filter, or refreshed again) is dropped instead of
  // overwriting newer data.
  int _jobsRequest = 0;
  int _detailRequest = 0;

  Future<void> loadJobs({String? status}) async {
    final request = ++_jobsRequest;
    statusFilter = status;
    isLoading = true;
    error = null;
    notifyListeners();

    try {
      final json = await _api.get(
        ApiUrls.tradespersonJobs(status: status),
        headers: _tokenService.authHeaders,
        requestName: 'tradespersonJobs',
      );
      if (request != _jobsRequest) return;
      final data = json?['data'];
      jobs = data is List
          ? data
                .whereType<Map<String, dynamic>>()
                .map(Booking.fromJson)
                .toList()
          : [];
    } on AppException catch (e) {
      if (request != _jobsRequest) return;
      error = e.toString();
      jobs = [];
    } catch (e, st) {
      if (request != _jobsRequest) return;
      debugPrint('BookingService.loadJobs: $e\n$st');
      error = kUnexpectedErrorMessage;
      jobs = [];
    } finally {
      if (request == _jobsRequest) {
        isLoading = false;
        notifyListeners();
      }
    }
  }

  Future<void> loadBooking(int id) async {
    final request = ++_detailRequest;
    isLoadingDetail = true;
    detailError = null;
    notifyListeners();

    try {
      final json = await _api.get(
        ApiUrls.booking(id),
        headers: _tokenService.authHeaders,
        requestName: 'bookingDetail',
      );
      if (request != _detailRequest) return;
      final data = json?['data'];
      selected = data is Map<String, dynamic> ? Booking.fromJson(data) : null;
    } on NotFoundException {
      if (request != _detailRequest) return;
      // Deleted or no longer visible to this pro: stop showing the stale copy.
      if (selected?.id == id) selected = null;
      detailError = L10n.tr('errors.bookingUnavailable');
    } on AppException catch (e) {
      if (request != _detailRequest) return;
      detailError = e.toString();
    } catch (e, st) {
      if (request != _detailRequest) return;
      debugPrint('BookingService.loadBooking: $e\n$st');
      detailError = kUnexpectedErrorMessage;
    } finally {
      if (request == _detailRequest) {
        isLoadingDetail = false;
        notifyListeners();
      }
    }
  }

  Future<bool> updateStatus(int bookingId, BookingStatus to) async {
    // A second tap while a transition is in flight must never send it twice.
    if (isUpdatingStatus) return false;
    isUpdatingStatus = true;
    statusError = null;
    notifyListeners();

    try {
      final json = await _api.put(
        ApiUrls.bookingStatus(bookingId),
        headers: _tokenService.authHeaders,
        body: {'status': to.apiValue},
        requestName: 'updateBookingStatus',
      );
      final data = json?['data'];
      if (data is Map<String, dynamic>) {
        selected = Booking.fromJson(data);
        final index = jobs.indexWhere((j) => j.id == bookingId);
        if (index != -1) jobs[index] = selected!;
      }
      return true;
    } on NotFoundException {
      statusError = L10n.tr('errors.bookingUnavailable');
      return false;
    } on AppException catch (e) {
      statusError = e.toString();
      return false;
    } catch (e, st) {
      debugPrint('BookingService.updateStatus: $e\n$st');
      statusError = kUnexpectedErrorMessage;
      return false;
    } finally {
      isUpdatingStatus = false;
      notifyListeners();
    }
  }
}

import 'package:flutter/foundation.dart';

import '../data/network/api_urls.dart';
import '../data/network/app_exceptions.dart';
import '../data/network/network_api_services.dart';
import '../models/payment.dart';
import 'auth_token_service.dart';

class EarningsService extends ChangeNotifier {
  EarningsService(this._api, this._tokenService);

  final NetworkApiServices _api;
  final AuthTokenService _tokenService;

  List<EarningsPayment> items = [];
  bool isLoading = false;
  bool isLoadingMore = false;
  String? error;

  int currentPage = 1;
  int lastPage = 1;

  // Bumped by every full reload so a "load more" that was still in flight
  // cannot append a stale page to the fresh list.
  int _generation = 0;

  bool get hasMore => currentPage < lastPage;

  int get totalPayoutMinorUnits =>
      items.fold(0, (sum, p) => sum + p.payoutAmount);

  Future<void> load() async {
    final generation = ++_generation;
    isLoading = true;
    error = null;
    currentPage = 1;
    lastPage = 1;
    notifyListeners();

    try {
      final json = await _fetchPage(1);
      if (generation != _generation) return;
      items = _itemsFrom(json);
      _applyMeta(json);
    } on AppException catch (e) {
      if (generation != _generation) return;
      error = e.toString();
      items = [];
    } catch (e, st) {
      if (generation != _generation) return;
      debugPrint('EarningsService.load: $e\n$st');
      error = kUnexpectedErrorMessage;
      items = [];
    } finally {
      if (generation == _generation) {
        isLoading = false;
        notifyListeners();
      }
    }
  }

  Future<void> loadMore() async {
    if (!hasMore || isLoadingMore || isLoading) return;
    final generation = _generation;
    isLoadingMore = true;
    notifyListeners();

    try {
      final json = await _fetchPage(currentPage + 1);
      if (generation != _generation) return;
      items = [...items, ..._itemsFrom(json)];
      _applyMeta(json);
    } on AppException catch (e) {
      if (generation != _generation) return;
      error = e.toString();
    } catch (e, st) {
      if (generation != _generation) return;
      debugPrint('EarningsService.loadMore: $e\n$st');
      error = kUnexpectedErrorMessage;
    } finally {
      isLoadingMore = false;
      notifyListeners();
    }
  }

  Future<Map<String, dynamic>?> _fetchPage(int page) {
    return _api.get(
      '${ApiUrls.tradespersonEarnings}?page=$page',
      headers: _tokenService.authHeaders,
      requestName: 'tradespersonEarnings',
    );
  }

  List<EarningsPayment> _itemsFrom(Map<String, dynamic>? json) {
    final data = json?['data'];
    return data is List
        ? data
              .whereType<Map<String, dynamic>>()
              .map(EarningsPayment.fromJson)
              .toList()
        : [];
  }

  void _applyMeta(Map<String, dynamic>? json) {
    final meta = json?['meta'];
    if (meta is Map<String, dynamic>) {
      currentPage = (meta['current_page'] as num?)?.toInt() ?? currentPage;
      lastPage = (meta['last_page'] as num?)?.toInt() ?? lastPage;
    }
  }
}

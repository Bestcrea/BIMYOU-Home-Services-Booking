import 'package:flutter/foundation.dart';

import '../data/network/api_urls.dart';
import '../data/network/app_exceptions.dart';
import '../data/network/network_api_services.dart';
import '../helper/safe_change_notifier.dart';
import '../models/service_listing.dart';

/// The public "Services" section: the missions published by approved
/// professionals, filterable by category and search text, with paging.
class ServiceListingService extends ChangeNotifier with SafeChangeNotifier {
  ServiceListingService(this._api);

  final NetworkApiServices _api;

  List<ServiceListing> items = [];
  bool isLoading = false;
  bool isLoadingMore = false;
  String? error;
  int page = 1;
  int lastPage = 1;

  int? _categoryId;
  String _query = '';
  int _request = 0;

  bool get hasMore => page < lastPage;

  Future<void> load({int? categoryId, String query = ''}) async {
    _categoryId = categoryId;
    _query = query.trim();
    // Only the newest request may write: a quick change of filter must not be
    // overwritten by a slower earlier response.
    final request = ++_request;
    isLoading = true;
    error = null;
    notifyListeners();
    try {
      final json = await _api.get(
        ApiUrls.serviceListings(categoryId: _categoryId, query: _query),
        requestName: 'serviceListings',
      );
      if (request != _request) return;
      items = _parse(json);
      _readMeta(json, 1);
    } on AppException catch (e) {
      if (request != _request) return;
      error = e.toString();
      items = [];
    } catch (e, st) {
      debugPrint('ServiceListingService.load: $e\n$st');
      if (request != _request) return;
      error = kUnexpectedErrorMessage;
      items = [];
    } finally {
      if (request == _request) {
        isLoading = false;
        notifyListeners();
      }
    }
  }

  Future<void> loadMore() async {
    if (isLoading || isLoadingMore || !hasMore) return;
    final request = _request;
    isLoadingMore = true;
    notifyListeners();
    try {
      final json = await _api.get(
        ApiUrls.serviceListings(
          categoryId: _categoryId,
          query: _query,
          page: page + 1,
        ),
        requestName: 'serviceListingsMore',
      );
      if (request != _request) return;
      items = [...items, ..._parse(json)];
      _readMeta(json, page + 1);
    } on AppException catch (e) {
      debugPrint('ServiceListingService.loadMore: $e');
    } catch (e, st) {
      debugPrint('ServiceListingService.loadMore: $e\n$st');
    } finally {
      isLoadingMore = false;
      notifyListeners();
    }
  }

  List<ServiceListing> _parse(Map<String, dynamic>? json) {
    final data = json?['data'];
    if (data is! List) return [];
    return data
        .whereType<Map<String, dynamic>>()
        .map(ServiceListing.fromJson)
        .toList();
  }

  void _readMeta(Map<String, dynamic>? json, int fallbackPage) {
    final meta = json?['meta'];
    if (meta is Map<String, dynamic>) {
      page = (meta['current_page'] as num?)?.toInt() ?? fallbackPage;
      lastPage = (meta['last_page'] as num?)?.toInt() ?? page;
    } else {
      page = fallbackPage;
      lastPage = fallbackPage;
    }
  }
}

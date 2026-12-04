import 'package:flutter/foundation.dart';

import '../data/network/api_urls.dart';
import '../data/network/app_exceptions.dart';
import '../data/network/network_api_services.dart';
import '../helper/safe_change_notifier.dart';
import '../models/property.dart';
import 'auth_token_service.dart';

/// Search criteria of the listings screen. Prices are in minor units, like
/// everything the API exchanges.
class PropertyQuery {
  const PropertyQuery({
    this.listingType,
    this.propertyType,
    this.city,
    this.search,
    this.minPrice,
    this.maxPrice,
    this.minSurface,
    this.bedrooms,
    this.sort,
  });

  final String? listingType;
  final String? propertyType;
  final String? city;
  final String? search;
  final int? minPrice;
  final int? maxPrice;
  final int? minSurface;
  final int? bedrooms;

  /// `newest` (default), `price_asc`, `price_desc` or `surface_desc`.
  final String? sort;

  Map<String, String> toParams({required int page}) {
    return <String, String>{
      'page': '$page',
      'per_page': '15',
      'listing_type': ?listingType,
      'property_type': ?propertyType,
      'city': ?city,
      'q': ?search,
      'min_price': ?minPrice?.toString(),
      'max_price': ?maxPrice?.toString(),
      'min_surface': ?minSurface?.toString(),
      'bedrooms': ?bedrooms?.toString(),
      'sort': ?sort,
    };
  }
}

/// Public real-estate catalogue: paginated search (`GET /properties`), one
/// listing (`GET /properties/{id}`) and the message / visit request
/// (`POST /properties/{id}/inquiries`). Browsing needs no account; when the
/// user is signed in the token is sent with the request so the backend can fill
/// in the contact details of the account.
class PropertyService extends ChangeNotifier with SafeChangeNotifier {
  PropertyService(this._api, this._tokens);

  final NetworkApiServices _api;
  final AuthTokenService _tokens;

  List<Property> items = [];
  bool isLoading = false;
  bool isLoadingMore = false;
  String? error;

  int _page = 1;
  int _lastPage = 1;
  int _request = 0;
  PropertyQuery _query = const PropertyQuery();

  bool get hasMore => _page < _lastPage;

  /// Loads the first page of [query]. Only the newest call may write its
  /// result: changing a filter quickly must not let a slow earlier response
  /// overwrite the list.
  Future<void> load(PropertyQuery query) async {
    final request = ++_request;
    _query = query;
    isLoading = true;
    isLoadingMore = false;
    error = null;
    notifyListeners();

    try {
      final json = await _api.get(
        ApiUrls.properties(query.toParams(page: 1)),
        requestName: 'properties',
      );
      if (request != _request) return;
      _page = 1;
      _lastPage = 1;
      items = _parse(json);
      _readMeta(json);
    } on AppException catch (e) {
      if (request != _request) return;
      error = e.toString();
      items = [];
      _lastPage = 1;
    } catch (e, st) {
      debugPrint('PropertyService.load: $e\n$st');
      if (request != _request) return;
      error = kUnexpectedErrorMessage;
      items = [];
      _lastPage = 1;
    } finally {
      if (request == _request) {
        isLoading = false;
        notifyListeners();
      }
    }
  }

  /// Appends the next page of the current search, if there is one.
  Future<void> loadMore() async {
    if (isLoading || isLoadingMore || !hasMore) return;
    final request = _request;
    isLoadingMore = true;
    notifyListeners();

    try {
      final json = await _api.get(
        ApiUrls.properties(_query.toParams(page: _page + 1)),
        requestName: 'propertiesMore',
      );
      if (request != _request) return;
      final known = items.map((p) => p.id).toSet();
      items = [...items, ..._parse(json).where((p) => !known.contains(p.id))];
      _readMeta(json);
    } on AppException catch (e) {
      debugPrint('PropertyService.loadMore: $e');
    } catch (e, st) {
      debugPrint('PropertyService.loadMore: $e\n$st');
    } finally {
      if (request == _request) {
        isLoadingMore = false;
        notifyListeners();
      }
    }
  }

  /// One published listing. Throws an [AppException] (message safe to show).
  Future<Property> fetch(int id) async {
    final json = await _api.get(ApiUrls.property(id), requestName: 'property');
    final data = json?['data'];
    if (data is Map<String, dynamic>) return Property.fromJson(data);
    throw FetchDataException(kUnexpectedErrorMessage);
  }

  // --- Message / visit request ---
  bool isSending = false;
  String? sendError;

  /// Sends a message ([type] `message`) or a visit request ([type] `visit`,
  /// with [preferredAt]). Returns true when the advertiser got it; otherwise
  /// [sendError] says why.
  Future<bool> sendInquiry(
    int propertyId, {
    required String type,
    required String message,
    String? name,
    String? email,
    String? phone,
    DateTime? preferredAt,
  }) async {
    if (isSending) return false;
    isSending = true;
    sendError = null;
    notifyListeners();

    try {
      await _api.post(
        ApiUrls.propertyInquiries(propertyId),
        body: <String, Object?>{
          'type': type,
          'message': message,
          if (name != null && name.isNotEmpty) 'name': name,
          if (email != null && email.isNotEmpty) 'email': email,
          if (phone != null && phone.isNotEmpty) 'phone': phone,
          if (preferredAt != null)
            'preferred_at': preferredAt.toUtc().toIso8601String(),
        },
        headers: _tokens.authHeaders,
        requestName: 'propertyInquiry',
      );
      return true;
    } on AppException catch (e) {
      sendError = e.toString();
      return false;
    } catch (e, st) {
      debugPrint('PropertyService.sendInquiry: $e\n$st');
      sendError = kUnexpectedErrorMessage;
      return false;
    } finally {
      isSending = false;
      notifyListeners();
    }
  }

  List<Property> _parse(Map<String, dynamic>? json) {
    final data = json?['data'];
    if (data is! List) return [];
    return data
        .whereType<Map<String, dynamic>>()
        .map(Property.fromJson)
        .toList();
  }

  void _readMeta(Map<String, dynamic>? json) {
    final meta = json?['meta'];
    if (meta is Map<String, dynamic>) {
      _page = (meta['current_page'] as num?)?.toInt() ?? _page;
      _lastPage = (meta['last_page'] as num?)?.toInt() ?? _lastPage;
    }
  }
}

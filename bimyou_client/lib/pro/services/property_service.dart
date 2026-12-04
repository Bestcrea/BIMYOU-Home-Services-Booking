import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;

import '../data/network/api_urls.dart';
import '../data/network/app_exceptions.dart';
import '../data/network/network_api_services.dart';
import '../models/property.dart';
import 'auth_token_service.dart';

/// The signed-in pro's own listings (any status): list with status filter,
/// create / edit with photos, archive, reopen and delete.
class PropertyService extends ChangeNotifier {
  PropertyService(this._api, this._tokenService);

  final NetworkApiServices _api;
  final AuthTokenService _tokenService;

  List<Property> items = [];
  bool isLoading = false;
  bool isLoadingMore = false;
  String? error;

  /// Status the list is narrowed to, or null for every listing.
  String? statusFilter;

  int _page = 1;
  int _lastPage = 1;
  int _request = 0;

  bool get hasMore => _page < _lastPage;

  /// Currency the platform reports for listings (read from the first one),
  /// null until a listing has been loaded.
  String? get currency {
    for (final p in items) {
      if (p.currency.isNotEmpty) return p.currency;
    }
    return null;
  }

  Future<void> load({String? status}) async {
    final request = ++_request;
    statusFilter = status;
    isLoading = true;
    isLoadingMore = false;
    error = null;
    notifyListeners();

    try {
      final json = await _api.get(
        ApiUrls.tradespersonProperties(status: status),
        headers: _tokenService.authHeaders,
        requestName: 'tradespersonProperties',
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
    } catch (e, st) {
      debugPrint('PropertyService.load: $e\n$st');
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
        ApiUrls.tradespersonProperties(status: statusFilter, page: _page + 1),
        headers: _tokenService.authHeaders,
        requestName: 'tradespersonPropertiesMore',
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

  // --- Create / edit ---
  bool isSaving = false;
  String? saveError;

  /// Creates ([id] null) or updates a listing. [fields] are the plain form
  /// values (all as text, optional ones empty to clear them). Photos are
  /// uploaded as [newImages]; [removeImageIds] are the existing photos to
  /// delete.
  Future<bool> save({
    int? id,
    required Map<String, String> fields,
    required List<String> amenities,
    required List<File> newImages,
    required List<int> removeImageIds,
  }) async {
    if (isSaving) return false;
    isSaving = true;
    saveError = null;
    notifyListeners();

    try {
      final url = id == null
          ? ApiUrls.tradespersonProperties()
          : ApiUrls.tradespersonProperty(id);
      final request = http.MultipartRequest('POST', Uri.parse(url))
        ..headers.addAll({
          'Accept': 'application/json',
          ..._tokenService.authHeaders,
        })
        ..fields.addAll(fields);
      // PHP reads repeated values as indexed arrays: amenities[0], amenities[1]…
      for (var i = 0; i < amenities.length; i++) {
        request.fields['amenities[$i]'] = amenities[i];
      }
      for (var i = 0; i < removeImageIds.length; i++) {
        request.fields['remove_image_ids[$i]'] = '${removeImageIds[i]}';
      }
      for (final file in newImages) {
        request.files.add(
          await http.MultipartFile.fromPath('images[]', file.path),
        );
      }

      await _api.multipart(
        request,
        requestName: id == null ? 'createProperty' : 'updateProperty',
      );
      await load(status: statusFilter);
      return true;
    } on AppException catch (e) {
      saveError = e.toString();
      return false;
    } catch (e, st) {
      debugPrint('PropertyService.save: $e\n$st');
      saveError = kUnexpectedErrorMessage;
      return false;
    } finally {
      isSaving = false;
      notifyListeners();
    }
  }

  // --- Archive / reopen / delete ---
  bool isActing = false;
  String? actionError;

  Future<bool> archive(Property property) {
    return _act(
      () => _api.post(
        ApiUrls.tradespersonPropertyArchive(property.id),
        headers: _tokenService.authHeaders,
        requestName: 'archiveProperty',
      ),
    );
  }

  Future<bool> reopen(Property property) {
    return _act(
      () => _api.post(
        ApiUrls.tradespersonPropertyReopen(property.id),
        headers: _tokenService.authHeaders,
        requestName: 'reopenProperty',
      ),
    );
  }

  /// Closes a listing as sold or rented ([status] is `sold` or `rented`).
  Future<bool> close(Property property, String status) {
    return _act(
      () => _api.post(
        ApiUrls.tradespersonPropertyClose(property.id),
        headers: _tokenService.authHeaders,
        body: {'status': status},
        requestName: 'closeProperty',
      ),
    );
  }

  Future<bool> delete(Property property) {
    return _act(() async {
      try {
        return await _api.delete(
          ApiUrls.tradespersonProperty(property.id),
          headers: _tokenService.authHeaders,
          requestName: 'deleteProperty',
        );
      } on NotFoundException {
        // Already gone: the refreshed list below shows what the pro asked for.
        return null;
      }
    });
  }

  Future<bool> _act(Future<Map<String, dynamic>?> Function() request) async {
    if (isActing) return false;
    isActing = true;
    actionError = null;
    notifyListeners();

    try {
      await request();
      await load(status: statusFilter);
      return true;
    } on AppException catch (e) {
      actionError = e.toString();
      return false;
    } catch (e, st) {
      debugPrint('PropertyService._act: $e\n$st');
      actionError = kUnexpectedErrorMessage;
      return false;
    } finally {
      isActing = false;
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

/// Messages and visit requests received on the pro's listings.
class PropertyInquiryService extends ChangeNotifier {
  PropertyInquiryService(this._api, this._tokenService);

  final NetworkApiServices _api;
  final AuthTokenService _tokenService;

  List<PropertyInquiry> items = [];
  bool isLoading = false;
  bool isLoadingMore = false;
  String? error;
  String? statusFilter;

  int _page = 1;
  int _lastPage = 1;
  int _request = 0;

  bool get hasMore => _page < _lastPage;

  Future<void> load({String? status}) async {
    final request = ++_request;
    statusFilter = status;
    isLoading = true;
    isLoadingMore = false;
    error = null;
    notifyListeners();

    try {
      final json = await _api.get(
        ApiUrls.tradespersonPropertyInquiries(status: status),
        headers: _tokenService.authHeaders,
        requestName: 'propertyInquiries',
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
    } catch (e, st) {
      debugPrint('PropertyInquiryService.load: $e\n$st');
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
        ApiUrls.tradespersonPropertyInquiries(
          status: statusFilter,
          page: _page + 1,
        ),
        headers: _tokenService.authHeaders,
        requestName: 'propertyInquiriesMore',
      );
      if (request != _request) return;
      final known = items.map((i) => i.id).toSet();
      items = [...items, ..._parse(json).where((i) => !known.contains(i.id))];
      _readMeta(json);
    } on AppException catch (e) {
      debugPrint('PropertyInquiryService.loadMore: $e');
    } catch (e, st) {
      debugPrint('PropertyInquiryService.loadMore: $e\n$st');
    } finally {
      if (request == _request) {
        isLoadingMore = false;
        notifyListeners();
      }
    }
  }

  String? markError;
  int? markingId;

  /// Marks [inquiry] as read; the list row is replaced by the server's copy.
  Future<bool> markRead(PropertyInquiry inquiry) async {
    if (markingId != null) return false;
    markingId = inquiry.id;
    markError = null;
    notifyListeners();

    try {
      final json = await _api.post(
        ApiUrls.tradespersonPropertyInquiryRead(inquiry.id),
        headers: _tokenService.authHeaders,
        requestName: 'markPropertyInquiryRead',
      );
      final data = json?['data'];
      if (data is Map<String, dynamic>) {
        final updated = PropertyInquiry.fromJson(data);
        items = [for (final i in items) i.id == updated.id ? updated : i];
      }
      return true;
    } on AppException catch (e) {
      markError = e.toString();
      return false;
    } catch (e, st) {
      debugPrint('PropertyInquiryService.markRead: $e\n$st');
      markError = kUnexpectedErrorMessage;
      return false;
    } finally {
      markingId = null;
      notifyListeners();
    }
  }

  String? respondError;
  int? respondingId;

  /// Accepts or declines a visit request, with an optional note for the
  /// client; the list row is replaced by the server's copy.
  Future<bool> respond(
    PropertyInquiry inquiry, {
    required bool accept,
    String? note,
  }) async {
    if (respondingId != null) return false;
    respondingId = inquiry.id;
    respondError = null;
    notifyListeners();

    try {
      final json = await _api.post(
        ApiUrls.tradespersonPropertyInquiryRespond(inquiry.id),
        headers: _tokenService.authHeaders,
        body: {
          'status': accept ? 'accepted' : 'declined',
          if (note != null && note.trim().isNotEmpty) 'note': note.trim(),
        },
        requestName: 'respondPropertyInquiry',
      );
      final data = json?['data'];
      if (data is Map<String, dynamic>) {
        final updated = PropertyInquiry.fromJson(data);
        items = [for (final i in items) i.id == updated.id ? updated : i];
      }
      return true;
    } on AppException catch (e) {
      respondError = e.toString();
      return false;
    } catch (e, st) {
      debugPrint('PropertyInquiryService.respond: $e\n$st');
      respondError = kUnexpectedErrorMessage;
      return false;
    } finally {
      respondingId = null;
      notifyListeners();
    }
  }

  List<PropertyInquiry> _parse(Map<String, dynamic>? json) {
    final data = json?['data'];
    if (data is! List) return [];
    return data
        .whereType<Map<String, dynamic>>()
        .map(PropertyInquiry.fromJson)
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

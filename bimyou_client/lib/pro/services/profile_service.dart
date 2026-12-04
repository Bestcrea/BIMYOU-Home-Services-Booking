import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;

import '../data/network/api_urls.dart';
import '../l10n/l10n.dart';
import '../data/network/app_exceptions.dart';
import '../data/network/network_api_services.dart';
import '../models/tradesperson_profile.dart';
import '../models/tradesperson_service.dart';
import 'auth_token_service.dart';

/// Own-profile, documents, and services CRUD for the authenticated pro.
class ProfileService extends ChangeNotifier {
  ProfileService(this._api, this._tokenService);

  /// What the backend accepts for POST /tradesperson/documents.
  static const int maxDocumentBytes = 10 * 1024 * 1024;
  static const Set<String> documentExtensions = {'jpg', 'jpeg', 'png', 'pdf'};

  /// A user-presentable reason why [file] would be rejected by the backend
  /// (type or size), or null when it looks acceptable. Checked before the
  /// upload so the pro does not wait on a request that is certain to fail.
  static Future<String?> documentProblem(File file) async {
    final name = file.path.split(RegExp(r'[\\/]')).last;
    final dot = name.lastIndexOf('.');
    final extension = dot == -1 ? '' : name.substring(dot + 1).toLowerCase();
    // A name without any extension is left to the server to judge.
    if (extension.isNotEmpty && !documentExtensions.contains(extension)) {
      return L10n.tr('errors.document.type');
    }
    final bytes = await file.length();
    if (bytes > maxDocumentBytes) {
      return L10n.tr('errors.document.size');
    }
    return null;
  }

  final NetworkApiServices _api;
  final AuthTokenService _tokenService;

  TradespersonProfile? profile;
  bool isLoading = false;
  String? error;

  bool isSavingProfile = false;
  String? saveError;

  bool isUploadingDocument = false;
  String? documentError;

  bool isSavingService = false;
  String? serviceError;

  Future<void> load() async {
    isLoading = true;
    error = null;
    notifyListeners();

    try {
      final json = await _api.get(
        ApiUrls.tradespersonProfile,
        headers: _tokenService.authHeaders,
        requestName: 'tradespersonProfile',
      );
      final data = json?['data'];
      if (data is Map<String, dynamic>) {
        profile = TradespersonProfile.fromJson(data);
      }
    } on AppException catch (e) {
      error = e.toString();
    } catch (e, st) {
      debugPrint('ProfileService.load: $e\n$st');
      error = kUnexpectedErrorMessage;
    } finally {
      isLoading = false;
      notifyListeners();
    }
  }

  Future<bool> updateProfile({
    String? bio,
    int? yearsExperience,
    int? serviceRadiusKm,
    double? lat,
    double? lng,
  }) async {
    if (isSavingProfile) return false;
    isSavingProfile = true;
    saveError = null;
    notifyListeners();

    try {
      final json = await _api.put(
        ApiUrls.tradespersonProfile,
        headers: _tokenService.authHeaders,
        body: {
          'bio': ?bio,
          'years_experience': ?yearsExperience,
          'service_radius_km': ?serviceRadiusKm,
          'lat': ?lat,
          'lng': ?lng,
        },
        requestName: 'updateTradespersonProfile',
      );
      final data = json?['data'];
      if (data is Map<String, dynamic>) {
        profile = TradespersonProfile.fromJson(data);
      }
      return true;
    } on AppException catch (e) {
      saveError = e.toString();
      return false;
    } catch (e, st) {
      debugPrint('ProfileService.updateProfile: $e\n$st');
      saveError = kUnexpectedErrorMessage;
      return false;
    } finally {
      isSavingProfile = false;
      notifyListeners();
    }
  }

  Future<bool> uploadDocument({
    required String type,
    required File file,
  }) async {
    // A second tap while an upload is in flight must never send it twice.
    if (isUploadingDocument) return false;
    isUploadingDocument = true;
    documentError = null;
    notifyListeners();

    try {
      final problem = await documentProblem(file);
      if (problem != null) {
        documentError = problem;
        return false;
      }

      final request =
          http.MultipartRequest(
              'POST',
              Uri.parse(ApiUrls.tradespersonDocuments),
            )
            ..headers.addAll({
              'Accept': 'application/json',
              ..._tokenService.authHeaders,
            })
            ..fields['type'] = type
            ..files.add(await http.MultipartFile.fromPath('file', file.path));

      await _api.multipart(request, requestName: 'uploadDocument');
      // Re-upload resets verification_status server-side; reload to reflect it.
      await load();
      return true;
    } on AppException catch (e) {
      documentError = e.toString();
      return false;
    } catch (e, st) {
      debugPrint('ProfileService.uploadDocument: $e\n$st');
      documentError = kUnexpectedErrorMessage;
      return false;
    } finally {
      isUploadingDocument = false;
      notifyListeners();
    }
  }

  /// Builds the multipart body shared by create and update (the cover photo
  /// travels with the other fields, so this always uses POST).
  Future<http.MultipartRequest> _serviceRequest(
    String url, {
    required Map<String, String> fields,
    File? cover,
    List<File> images = const <File>[],
  }) async {
    final request = http.MultipartRequest('POST', Uri.parse(url))
      ..headers.addAll({
        'Accept': 'application/json',
        ..._tokenService.authHeaders,
      })
      ..fields.addAll(fields);
    if (cover != null) {
      request.files.add(await http.MultipartFile.fromPath('cover', cover.path));
    }
    for (final image in images) {
      request.files.add(
        await http.MultipartFile.fromPath('images[]', image.path),
      );
    }
    return request;
  }

  Future<bool> createService({
    required int categoryId,
    required String priceType,
    required int basePrice,
    String? title,
    File? cover,
    String? description,
    String? address,
    String? city,
    String? phone,
    String? whatsapp,
    String? availability,
    List<File> images = const <File>[],
  }) {
    return _saveService(() async {
      final request = await _serviceRequest(
        ApiUrls.tradespersonServices,
        cover: cover,
        images: images,
        fields: {
          'category_id': '$categoryId',
          'price_type': priceType,
          'base_price': '$basePrice',
          'title': ?title,
          'description': ?description,
          'address': ?address,
          'city': ?city,
          'phone': ?phone,
          'whatsapp': ?whatsapp,
          'availability': ?availability,
        },
      );
      return _api.multipart(request, requestName: 'createTradespersonService');
    });
  }

  Future<bool> updateService(
    TradespersonService service, {
    int? categoryId,
    String? priceType,
    int? basePrice,
    String? title,
    File? cover,
    bool removeCover = false,
    String? description,
    String? address,
    String? city,
    String? phone,
    String? whatsapp,
    String? availability,
    List<File> images = const <File>[],
    List<int> removeImageIds = const <int>[],
  }) {
    return _saveService(() async {
      final request = await _serviceRequest(
        ApiUrls.tradespersonService(service.id),
        cover: cover,
        images: images,
        fields: {
          '_method': 'PUT',
          if (categoryId != null) 'category_id': '$categoryId',
          'price_type': ?priceType,
          if (basePrice != null) 'base_price': '$basePrice',
          'title': ?title,
          if (removeCover && cover == null) 'remove_cover': '1',
          'description': ?description,
          'address': ?address,
          'city': ?city,
          'phone': ?phone,
          'whatsapp': ?whatsapp,
          'availability': ?availability,
          for (var i = 0; i < removeImageIds.length; i++)
            'remove_image_ids[$i]': '${removeImageIds[i]}',
        },
      );
      return _api.multipart(request, requestName: 'updateTradespersonService');
    });
  }

  Future<bool> toggleServiceStatus(TradespersonService service) {
    return _saveService(
      () => _api.put(
        ApiUrls.tradespersonServiceStatus(service.id),
        headers: _tokenService.authHeaders,
        requestName: 'toggleTradespersonServiceStatus',
      ),
    );
  }

  Future<bool> deleteService(TradespersonService service) async {
    if (isSavingService) return false;
    isSavingService = true;
    serviceError = null;
    notifyListeners();

    try {
      try {
        await _api.delete(
          ApiUrls.tradespersonService(service.id),
          headers: _tokenService.authHeaders,
          requestName: 'deleteTradespersonService',
        );
      } on NotFoundException {
        // Already gone (deleted elsewhere): the list below is refreshed and
        // the outcome is what the pro asked for.
      }
      await load();
      return true;
    } on AppException catch (e) {
      serviceError = e.toString();
      return false;
    } catch (e, st) {
      debugPrint('ProfileService.deleteService: $e\n$st');
      serviceError = kUnexpectedErrorMessage;
      return false;
    } finally {
      isSavingService = false;
      notifyListeners();
    }
  }

  Future<bool> _saveService(
    Future<Map<String, dynamic>?> Function() request,
  ) async {
    if (isSavingService) return false;
    isSavingService = true;
    serviceError = null;
    notifyListeners();

    try {
      await request();
      await load();
      return true;
    } on AppException catch (e) {
      serviceError = e.toString();
      return false;
    } catch (e, st) {
      debugPrint('ProfileService._saveService: $e\n$st');
      serviceError = kUnexpectedErrorMessage;
      return false;
    } finally {
      isSavingService = false;
      notifyListeners();
    }
  }
}

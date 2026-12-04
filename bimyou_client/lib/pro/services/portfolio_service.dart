import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;

import '../data/network/api_urls.dart';
import '../data/network/app_exceptions.dart';
import '../data/network/network_api_services.dart';
import '../models/portfolio_image.dart';
import 'auth_token_service.dart';

/// Photos of the professional's past work (shown on the public profile).
class PortfolioService extends ChangeNotifier {
  PortfolioService(this._api, this._tokenService);

  /// Most photos one professional can keep (same limit as the website).
  static const int limit = 12;

  final NetworkApiServices _api;
  final AuthTokenService _tokenService;

  List<PortfolioImage> items = [];
  bool isLoading = false;
  bool isSaving = false;
  String? error;
  String? saveError;

  Future<void> load() async {
    isLoading = true;
    error = null;
    notifyListeners();
    try {
      final json = await _api.get(
        ApiUrls.tradespersonPortfolio,
        headers: _tokenService.authHeaders,
        requestName: 'portfolio',
      );
      items = _parse(json);
    } on AppException catch (e) {
      error = e.toString();
    } catch (e, st) {
      debugPrint('PortfolioService.load: $e\n$st');
      error = kUnexpectedErrorMessage;
    } finally {
      isLoading = false;
      notifyListeners();
    }
  }

  Future<bool> add(List<File> files) async {
    if (isSaving || files.isEmpty) return false;
    isSaving = true;
    saveError = null;
    notifyListeners();
    try {
      final request =
          http.MultipartRequest('POST', Uri.parse(ApiUrls.tradespersonPortfolio))
            ..headers.addAll({
              'Accept': 'application/json',
              ..._tokenService.authHeaders,
            });
      for (final file in files) {
        request.files.add(
          await http.MultipartFile.fromPath('images[]', file.path),
        );
      }
      final json = await _api.multipart(request, requestName: 'addPortfolio');
      items = _parse(json);
      return true;
    } on AppException catch (e) {
      saveError = e.toString();
      return false;
    } catch (e, st) {
      debugPrint('PortfolioService.add: $e\n$st');
      saveError = kUnexpectedErrorMessage;
      return false;
    } finally {
      isSaving = false;
      notifyListeners();
    }
  }

  Future<bool> remove(PortfolioImage image) async {
    if (isSaving) return false;
    isSaving = true;
    saveError = null;
    notifyListeners();
    try {
      await _api.delete(
        ApiUrls.tradespersonPortfolioImage(image.id),
        headers: _tokenService.authHeaders,
        requestName: 'removePortfolio',
      );
      items = items.where((i) => i.id != image.id).toList();
      return true;
    } on AppException catch (e) {
      saveError = e.toString();
      return false;
    } catch (e, st) {
      debugPrint('PortfolioService.remove: $e\n$st');
      saveError = kUnexpectedErrorMessage;
      return false;
    } finally {
      isSaving = false;
      notifyListeners();
    }
  }

  List<PortfolioImage> _parse(Map<String, dynamic>? json) {
    final data = json?['data'];
    if (data is! List) return items;
    return data
        .whereType<Map<String, dynamic>>()
        .map(PortfolioImage.fromJson)
        .toList();
  }
}

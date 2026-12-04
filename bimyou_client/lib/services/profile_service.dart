import 'package:flutter/foundation.dart';

import '../data/network/api_urls.dart';
import '../data/network/app_exceptions.dart';
import '../data/network/network_api_services.dart';
import '../helper/safe_change_notifier.dart';
import '../models/client_profile.dart';
import 'auth_token_service.dart';

/// Manages the client's own default address/location
/// (`/client/profile`) — separate from [AuthService.currentUser], which
/// already carries a snapshot of it from `/auth/me`.
class ProfileService extends ChangeNotifier with SafeChangeNotifier {
  ProfileService(this._api, this._tokenService);

  final NetworkApiServices _api;
  final AuthTokenService _tokenService;

  ClientProfile? profile;
  bool isLoading = false;
  String? error;

  bool isSaving = false;
  String? saveError;

  Future<void> load() async {
    isLoading = true;
    error = null;
    notifyListeners();

    try {
      final json = await _api.get(
        ApiUrls.clientProfile,
        headers: _tokenService.authHeaders,
        requestName: 'clientProfile',
      );
      final data = json?['data'];
      profile = data is Map<String, dynamic>
          ? ClientProfile.fromJson(data)
          : null;
    } on AppException catch (e) {
      error = e.toString();
      profile = null;
    } catch (e, st) {
      debugPrint('ProfileService.load: $e\n$st');
      error = kUnexpectedErrorMessage;
      profile = null;
    } finally {
      isLoading = false;
      notifyListeners();
    }
  }

  Future<bool> update({
    String? defaultAddress,
    String? defaultCity,
    double? defaultLat,
    double? defaultLng,
  }) async {
    if (isSaving) return false;
    isSaving = true;
    saveError = null;
    notifyListeners();

    try {
      final json = await _api.put(
        ApiUrls.clientProfile,
        headers: _tokenService.authHeaders,
        body: {
          'default_address': ?defaultAddress,
          'default_city': ?defaultCity,
          'default_lat': ?defaultLat,
          'default_lng': ?defaultLng,
        },
        requestName: 'updateClientProfile',
      );
      final data = json?['data'];
      if (data is Map<String, dynamic>) {
        profile = ClientProfile.fromJson(data);
      }
      return true;
    } on AppException catch (e) {
      saveError = e.toString();
      return false;
    } catch (e, st) {
      debugPrint('ProfileService.update: $e\n$st');
      saveError = kUnexpectedErrorMessage;
      return false;
    } finally {
      isSaving = false;
      notifyListeners();
    }
  }
}

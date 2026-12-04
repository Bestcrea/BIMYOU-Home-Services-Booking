import 'package:flutter/foundation.dart';

import '../data/network/api_urls.dart';
import '../data/network/app_exceptions.dart';
import '../data/network/network_api_services.dart';
import '../helper/safe_change_notifier.dart';
import '../models/tradesperson_summary.dart';
import 'auth_token_service.dart';

/// The professionals a client saved as favourites.
class FavoriteService extends ChangeNotifier with SafeChangeNotifier {
  FavoriteService(this._api, this._tokenService);

  final NetworkApiServices _api;
  final AuthTokenService _tokenService;

  List<TradespersonSummary> items = [];
  bool isLoading = false;
  String? error;

  bool isFavorite(int userId) => items.any((p) => p.id == userId);

  Future<void> load() async {
    isLoading = true;
    error = null;
    notifyListeners();
    try {
      final json = await _api.get(
        ApiUrls.clientFavorites,
        headers: _tokenService.authHeaders,
        requestName: 'favorites',
      );
      final data = json?['data'];
      items = data is List
          ? data
                .whereType<Map<String, dynamic>>()
                .map(TradespersonSummary.fromJson)
                .toList()
          : [];
    } on AppException catch (e) {
      error = e.toString();
      items = [];
    } catch (e, st) {
      debugPrint('FavoriteService.load: $e\n$st');
      error = kUnexpectedErrorMessage;
      items = [];
    } finally {
      isLoading = false;
      notifyListeners();
    }
  }

  /// Adds or removes the professional. Returns the new state, or null when
  /// the request failed (the list is left untouched).
  Future<bool?> toggle(int userId) async {
    try {
      final json = await _api.post(
        ApiUrls.clientFavorite(userId),
        headers: _tokenService.authHeaders,
        requestName: 'toggleFavorite',
      );
      final now = json?['is_favorite'] == true;
      if (!now) {
        items = items.where((p) => p.id != userId).toList();
        notifyListeners();
      } else {
        // Refresh so the new favourite shows up with its details.
        await load();
      }
      return now;
    } on AppException catch (e) {
      debugPrint('FavoriteService.toggle: $e');
      return null;
    } catch (e, st) {
      debugPrint('FavoriteService.toggle: $e\n$st');
      return null;
    }
  }
}

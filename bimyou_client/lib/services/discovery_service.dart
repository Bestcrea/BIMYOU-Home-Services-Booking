import 'package:flutter/foundation.dart';

import '../data/network/api_urls.dart';
import '../data/network/app_exceptions.dart';
import '../data/network/network_api_services.dart';
import '../helper/safe_change_notifier.dart';
import '../models/review.dart';
import '../models/tradesperson_public_profile.dart';
import '../models/tradesperson_summary.dart';

/// Browse/search tradespeople (`GET /services/tradespeople`) and load a
/// single public profile with its paginated reviews
/// (`GET /tradespeople/{user}` + `GET /tradespeople/{user}/reviews`).
class DiscoveryService extends ChangeNotifier with SafeChangeNotifier {
  DiscoveryService(this._api);

  final NetworkApiServices _api;

  // --- Search ---
  List<TradespersonSummary> results = [];
  bool isSearching = false;
  String? searchError;

  int _searchRequest = 0;

  Future<void> search({
    int? categoryId,
    double? lat,
    double? lng,
    double? radiusKm,
  }) async {
    // Only the newest search may write its result: changing the category or
    // radius quickly must not let a slow earlier response overwrite the list.
    final request = ++_searchRequest;
    isSearching = true;
    searchError = null;
    notifyListeners();

    try {
      final json = await _api.get(
        ApiUrls.tradespeopleSearch(
          categoryId: categoryId,
          lat: lat,
          lng: lng,
          radiusKm: radiusKm,
        ),
        requestName: 'searchTradespeople',
      );
      if (request != _searchRequest) return;
      final data = json?['data'];
      results = data is List
          ? data
                .whereType<Map<String, dynamic>>()
                .map(TradespersonSummary.fromJson)
                .toList()
          : [];
    } on AppException catch (e) {
      if (request != _searchRequest) return;
      searchError = e.toString();
      results = [];
    } catch (e, st) {
      debugPrint('DiscoveryService.search: $e\n$st');
      if (request != _searchRequest) return;
      searchError = kUnexpectedErrorMessage;
      results = [];
    } finally {
      if (request == _searchRequest) {
        isSearching = false;
        notifyListeners();
      }
    }
  }

  // --- Profile detail ---
  TradespersonPublicProfile? profile;
  bool isLoadingProfile = false;
  String? profileError;

  List<Review> reviews = [];
  int reviewsPage = 1;
  int reviewsLastPage = 1;
  bool isLoadingMoreReviews = false;

  int _profileRequest = 0;

  Future<void> loadProfile(int userId) async {
    final request = ++_profileRequest;
    isLoadingProfile = true;
    profileError = null;
    reviews = [];
    reviewsPage = 1;
    reviewsLastPage = 1;
    notifyListeners();

    try {
      final json = await _api.get(
        ApiUrls.tradesperson(userId),
        requestName: 'tradespersonProfile',
      );
      if (request != _profileRequest) return;
      final data = json?['data'];
      final reviewsJson = json?['reviews'];
      final reviewsData = reviewsJson is Map<String, dynamic>
          ? reviewsJson['data']
          : null;
      final meta = reviewsJson is Map<String, dynamic>
          ? reviewsJson['meta']
          : null;

      profile = data is Map<String, dynamic>
          ? TradespersonPublicProfile.fromJson(
              data,
              reviews: reviewsData is List
                  ? reviewsData
                        .whereType<Map<String, dynamic>>()
                        .map(Review.fromJson)
                        .toList()
                  : const [],
            )
          : null;
      reviews = profile?.reviews ?? [];
      if (meta is Map<String, dynamic>) {
        reviewsPage = (meta['current_page'] as num?)?.toInt() ?? 1;
        reviewsLastPage = (meta['last_page'] as num?)?.toInt() ?? 1;
      }
    } on AppException catch (e) {
      if (request != _profileRequest) return;
      profileError = e.toString();
      profile = null;
    } catch (e, st) {
      debugPrint('DiscoveryService.loadProfile: $e\n$st');
      if (request != _profileRequest) return;
      profileError = kUnexpectedErrorMessage;
      profile = null;
    } finally {
      if (request == _profileRequest) {
        isLoadingProfile = false;
        notifyListeners();
      }
    }
  }

  Future<void> loadMoreReviews(int userId) async {
    if (isLoadingMoreReviews || reviewsPage >= reviewsLastPage) return;

    isLoadingMoreReviews = true;
    notifyListeners();

    try {
      final json = await _api.get(
        ApiUrls.tradespersonReviews(userId, page: reviewsPage + 1),
        requestName: 'tradespersonReviews',
      );
      final data = json?['data'];
      final meta = json?['meta'];
      if (data is List) {
        reviews = [
          ...reviews,
          ...data.whereType<Map<String, dynamic>>().map(Review.fromJson),
        ];
      }
      if (meta is Map<String, dynamic>) {
        reviewsPage = (meta['current_page'] as num?)?.toInt() ?? reviewsPage;
        reviewsLastPage =
            (meta['last_page'] as num?)?.toInt() ?? reviewsLastPage;
      }
    } on AppException catch (e) {
      debugPrint('DiscoveryService.loadMoreReviews: $e');
    } catch (e, st) {
      debugPrint('DiscoveryService.loadMoreReviews: $e\n$st');
    } finally {
      isLoadingMoreReviews = false;
      notifyListeners();
    }
  }
}

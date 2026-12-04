import 'package:flutter/foundation.dart';

import '../data/network/api_urls.dart';
import '../data/network/app_exceptions.dart';
import '../data/network/network_api_services.dart';
import '../helper/safe_change_notifier.dart';
import '../models/offer.dart';
import '../models/slider.dart';

/// Home-screen CMS content: sliders + offers. Both are public endpoints.
class MarketingService extends ChangeNotifier with SafeChangeNotifier {
  MarketingService(this._api);

  final NetworkApiServices _api;

  List<AppSlider> sliders = [];
  List<Offer> offers = [];
  bool isLoading = false;
  String? error;

  Future<void> load() async {
    isLoading = true;
    error = null;
    notifyListeners();

    try {
      final results = await Future.wait([
        _api.get(ApiUrls.marketingSliders, requestName: 'marketingSliders'),
        _api.get(ApiUrls.marketingOffers, requestName: 'marketingOffers'),
      ]);

      final slidersJson = results[0]?['data'];
      final offersJson = results[1]?['data'];

      sliders = slidersJson is List
          ? slidersJson
                .whereType<Map<String, dynamic>>()
                .map(AppSlider.fromJson)
                .toList()
          : [];
      offers = offersJson is List
          ? offersJson
                .whereType<Map<String, dynamic>>()
                .map(Offer.fromJson)
                .toList()
          : [];
    } on AppException catch (e) {
      error = e.toString();
      sliders = [];
      offers = [];
    } catch (e, st) {
      debugPrint('MarketingService.load: $e\n$st');
      error = kUnexpectedErrorMessage;
      sliders = [];
      offers = [];
    } finally {
      isLoading = false;
      notifyListeners();
    }
  }
}

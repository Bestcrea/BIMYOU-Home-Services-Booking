import 'package:flutter/foundation.dart';

import '../data/network/api_urls.dart';
import '../data/network/app_exceptions.dart';
import '../data/network/network_api_services.dart';
import '../helper/safe_change_notifier.dart';
import '../models/service_category.dart';

class CategoryService extends ChangeNotifier with SafeChangeNotifier {
  CategoryService(this._api);

  final NetworkApiServices _api;

  List<ServiceCategory> items = [];
  bool isLoading = false;
  String? error;

  Future<void> load() async {
    isLoading = true;
    error = null;
    notifyListeners();

    try {
      final json = await _api.get(
        ApiUrls.serviceCategories,
        requestName: 'serviceCategories',
      );
      final data = json?['data'];
      if (data is List) {
        items = data
            .whereType<Map<String, dynamic>>()
            .map(ServiceCategory.fromJson)
            // BIMYON is about trades and real estate: a catering / food
            // category (older servers still list one) is never shown.
            .where((c) => !c.slug.startsWith('catering'))
            .toList();
      } else {
        items = [];
      }
    } on AppException catch (e) {
      error = e.toString();
      items = [];
    } catch (e, st) {
      debugPrint('CategoryService.load: $e\n$st');
      error = kUnexpectedErrorMessage;
      items = [];
    } finally {
      isLoading = false;
      notifyListeners();
    }
  }
}

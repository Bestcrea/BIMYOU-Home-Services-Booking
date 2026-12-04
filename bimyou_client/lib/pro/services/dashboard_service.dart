import 'package:flutter/foundation.dart';

import '../data/network/api_urls.dart';
import '../data/network/app_exceptions.dart';
import '../data/network/network_api_services.dart';
import 'auth_token_service.dart';

/// Summary figures of the professional dashboard (`/tradesperson/dashboard`).
class DashboardService extends ChangeNotifier {
  DashboardService(this._api, this._tokenService);

  final NetworkApiServices _api;
  final AuthTokenService _tokenService;

  Map<String, dynamic> data = const {};
  bool isLoading = false;
  String? error;

  int intOf(String key) => (data[key] as num?)?.toInt() ?? 0;

  /// Profile checklist: key -> done (photo, bio, city, mission, portfolio).
  List<MapEntry<String, bool>> get profileSteps {
    final raw = data['profile_steps'];
    if (raw is! List) return const [];
    return raw
        .whereType<Map<String, dynamic>>()
        .map((m) => MapEntry('${m['key']}', m['done'] == true))
        .toList();
  }

  Future<void> load() async {
    isLoading = true;
    error = null;
    notifyListeners();
    try {
      final json = await _api.get(
        ApiUrls.tradespersonDashboard,
        headers: _tokenService.authHeaders,
        requestName: 'proDashboard',
      );
      final d = json?['data'];
      if (d is Map<String, dynamic>) data = d;
    } on AppException catch (e) {
      error = e.toString();
    } catch (e, st) {
      debugPrint('DashboardService.load: $e\n$st');
      error = kUnexpectedErrorMessage;
    } finally {
      isLoading = false;
      notifyListeners();
    }
  }
}

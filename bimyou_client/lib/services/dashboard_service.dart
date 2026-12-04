import 'package:flutter/foundation.dart';

import '../data/network/api_urls.dart';
import '../data/network/app_exceptions.dart';
import '../data/network/network_api_services.dart';
import '../helper/safe_change_notifier.dart';
import 'auth_token_service.dart';

/// Summary figures of the client "My space" screen (`/client/dashboard`).
class DashboardService extends ChangeNotifier with SafeChangeNotifier {
  DashboardService(this._api, this._tokenService);

  final NetworkApiServices _api;
  final AuthTokenService _tokenService;

  Map<String, dynamic> data = const {};
  bool isLoading = false;
  String? error;

  int intOf(String key) => (data[key] as num?)?.toInt() ?? 0;

  /// Bookings created per month for the last six months (oldest first).
  List<MapEntry<String, int>> get months {
    final raw = data['months'];
    if (raw is! List) return const [];
    return raw
        .whereType<Map<String, dynamic>>()
        .map(
          (m) => MapEntry('${m['month']}', (m['value'] as num?)?.toInt() ?? 0),
        )
        .toList();
  }

  Future<void> load() async {
    isLoading = true;
    error = null;
    notifyListeners();
    try {
      final json = await _api.get(
        ApiUrls.clientDashboard,
        headers: _tokenService.authHeaders,
        requestName: 'clientDashboard',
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

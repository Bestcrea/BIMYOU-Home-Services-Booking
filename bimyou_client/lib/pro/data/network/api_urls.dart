import 'package:flutter/foundation.dart';

import '../../../app/app_mode.dart';

/// API path constants for BIMYON provider app.
///
/// Base URL is injected via `--dart-define=API_BASE_URL`
/// (e.g. `http://127.0.0.1:8000/api/v1`). Never hardcode the host.
class ApiUrls {
  ApiUrls._();

  static const String _configuredBaseUrl = String.fromEnvironment(
    'API_BASE_URL',
  );

  /// Local development server. Used ONLY in debug builds; a release build must
  /// be given `--dart-define=API_BASE_URL=https://...` (see [configError]).
  static const String _debugBaseUrl = 'http://127.0.0.1:8000/api/v1';

  static String get baseUrl {
    if (_configuredBaseUrl.isNotEmpty) return _configuredBaseUrl;
    return kDebugMode ? _debugBaseUrl : '';
  }

  /// Non-null when the build is not safe to run against real users: a release
  /// build without an https API_BASE_URL. main() shows it instead of the app.
  static String? get configError {
    if (kDebugMode) return null;
    if (_configuredBaseUrl.isEmpty) {
      return 'API_BASE_URL is not set. Build with --dart-define=API_BASE_URL=https://your-api-host/api/v1';
    }
    if (!_configuredBaseUrl.startsWith('https://')) {
      return 'API_BASE_URL must use https:// in release builds.';
    }
    return null;
  }

  // --- Auth (confirmed) ---
  static String get registerAgent => '$baseUrl/auth/register/agent';
  static String get registerTradesperson =>
      '$baseUrl/auth/register/tradesperson';
  static String get otpVerify => '$baseUrl/auth/otp/verify';
  static String get otpResend => '$baseUrl/auth/otp/resend';
  static String get login => '$baseUrl/auth/login';
  static String get logout => '$baseUrl/auth/logout';
  static String get me => '$baseUrl/auth/me';
  static String get accountPassword => '$baseUrl/account/password';
  static String get account => '$baseUrl/account';
  static String get passwordForgot => '$baseUrl/auth/password/forgot';
  static String get passwordReset => '$baseUrl/auth/password/reset';

  // --- Public (confirmed) ---
  static String get serviceCategories => '$baseUrl/services/categories';

  // --- Bookings (confirmed) ---
  static String tradespersonJobs({String? status}) {
    final q = (status != null && status.isNotEmpty) ? '?status=$status' : '';
    return '$baseUrl/tradesperson/jobs$q';
  }

  static String booking(int id) => '$baseUrl/bookings/$id';
  static String bookingStatus(int id) => '$baseUrl/bookings/$id/status';
  static String bookingMessages(int id) => '$baseUrl/bookings/$id/messages';

  // --- Earnings (confirmed) ---
  static String get tradespersonEarnings => '$baseUrl/tradesperson/earnings';

  // --- Profile & documents (confirmed, shipped with the tradesperson addendum) ---
  static String get tradespersonProfile => '$baseUrl/tradesperson/profile';
  static String get tradespersonDocuments => '$baseUrl/tradesperson/documents';

  // --- Services CRUD (confirmed, shipped with the tradesperson addendum) ---
  static String get tradespersonServices => '$baseUrl/tradesperson/services';

  // --- Portfolio, profile photo, dashboard ---
  static String get tradespersonPortfolio => '$baseUrl/tradesperson/portfolio';
  static String tradespersonPortfolioImage(int id) =>
      '$baseUrl/tradesperson/portfolio/$id';
  static String get accountAvatar => '$baseUrl/account/avatar';
  static String get tradespersonDashboard => '$baseUrl/tradesperson/dashboard';
  static String tradespersonService(int id) =>
      '$baseUrl/tradesperson/services/$id';
  static String tradespersonServiceStatus(int id) =>
      '$baseUrl/tradesperson/services/$id/status';

  // --- Real estate: the owner's own listings and the inquiries on them ---
  // Professionals and agents manage listings through the same controller under
  // two prefixes; the one in use follows the space the app is open in.
  static String get propertySpace =>
      AppModeController.instance.isAgent ? 'agent' : 'tradesperson';

  static String tradespersonProperties({String? status, int page = 1}) {
    final params = <String, String>{
      if (page > 1) 'page': '$page',
      if (status != null && status.isNotEmpty) 'status': status,
    };
    final uri = Uri.parse('$baseUrl/$propertySpace/properties');
    return (params.isEmpty ? uri : uri.replace(queryParameters: params))
        .toString();
  }

  static String tradespersonProperty(int id) =>
      '$baseUrl/$propertySpace/properties/$id';
  static String tradespersonPropertyArchive(int id) =>
      '$baseUrl/$propertySpace/properties/$id/archive';
  static String tradespersonPropertyReopen(int id) =>
      '$baseUrl/$propertySpace/properties/$id/reopen';

  static String tradespersonPropertyInquiries({String? status, int page = 1}) {
    final params = <String, String>{
      if (page > 1) 'page': '$page',
      if (status != null && status.isNotEmpty) 'status': status,
    };
    final uri = Uri.parse('$baseUrl/$propertySpace/property-inquiries');
    return (params.isEmpty ? uri : uri.replace(queryParameters: params))
        .toString();
  }

  static String tradespersonPropertyClose(int id) =>
      '$baseUrl/$propertySpace/properties/$id/close';
  static String tradespersonPropertyInquiryRespond(int id) =>
      '$baseUrl/$propertySpace/property-inquiries/$id/respond';

  static String tradespersonPropertyInquiryRead(int id) =>
      '$baseUrl/$propertySpace/property-inquiries/$id/read';

  // --- Notifications (confirmed, shipped with the Phase 8 realtime addendum) ---
  static String get notifications => '$baseUrl/notifications';
  static String notificationRead(int id) => '$baseUrl/notifications/$id/read';
  static String get notificationsReadAll => '$baseUrl/notifications/read-all';
}

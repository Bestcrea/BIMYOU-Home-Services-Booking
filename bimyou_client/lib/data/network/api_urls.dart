import 'package:flutter/foundation.dart';

import '../../l10n/l10n.dart';

/// API path constants for the BIMYON client app.
///
/// Base URL is injected via `--dart-define=API_BASE_URL`
/// (e.g. `http://127.0.0.1:8000/api/v1`). Never hardcode the host.
///
/// Confirmed against bimyou-backend `routes/api.php` — see AGENTS.md for the
/// full contract this app was built against.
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

  /// Translation key (see lib/l10n/strings/errors.dart) of the problem, or null
  /// when the build is safe to run against real users. Non-null means a
  /// release build without an https API_BASE_URL: main() shows it instead of
  /// the app.
  static String? get configErrorKey {
    if (kDebugMode) return null;
    if (_configuredBaseUrl.isEmpty) return 'errors.config.api_url_missing';
    if (!_configuredBaseUrl.startsWith('https://')) {
      return 'errors.config.api_url_https';
    }
    return null;
  }

  /// [configErrorKey] translated with the current language.
  static String? get configError {
    final key = configErrorKey;
    return key == null ? null : L10n.tr(key);
  }

  // --- Auth ---
  static String get registerClient => '$baseUrl/auth/register/client';
  static String get otpVerify => '$baseUrl/auth/otp/verify';
  static String get otpResend => '$baseUrl/auth/otp/resend';
  static String get login => '$baseUrl/auth/login';
  static String get logout => '$baseUrl/auth/logout';
  static String get me => '$baseUrl/auth/me';
  static String get accountPassword => '$baseUrl/account/password';
  static String get account => '$baseUrl/account';
  static String get passwordForgot => '$baseUrl/auth/password/forgot';
  static String get passwordReset => '$baseUrl/auth/password/reset';

  // --- Service discovery (public) ---
  static String get serviceCategories => '$baseUrl/services/categories';

  static String tradespeopleSearch({
    int? categoryId,
    double? lat,
    double? lng,
    double? radiusKm,
  }) {
    final params = <String, String>{
      if (categoryId != null) 'category_id': '$categoryId',
      if (lat != null) 'lat': '$lat',
      if (lng != null) 'lng': '$lng',
      if (radiusKm != null) 'radius_km': '$radiusKm',
    };
    final query = params.isEmpty
        ? ''
        : '?${params.entries.map((e) => '${e.key}=${e.value}').join('&')}';
    return '$baseUrl/services/tradespeople$query';
  }

  static String serviceListings({
    int? categoryId,
    String? query,
    String? city,
    int page = 1,
  }) {
    final params = <String, String>{
      if (categoryId != null) 'category_id': '$categoryId',
      if (query != null && query.isNotEmpty) 'q': query,
      if (city != null && city.isNotEmpty) 'city': city,
      if (page > 1) 'page': '$page',
    };
    final uri = Uri.parse('$baseUrl/services/listings');
    return (params.isEmpty ? uri : uri.replace(queryParameters: params))
        .toString();
  }

  static String tradesperson(int userId) => '$baseUrl/tradespeople/$userId';
  static String tradespersonReviews(int userId, {int page = 1}) =>
      '$baseUrl/tradespeople/$userId/reviews?page=$page';

  // --- Real estate (public) ---
  static String properties(Map<String, String> query) {
    final uri = Uri.parse('$baseUrl/properties');
    return (query.isEmpty ? uri : uri.replace(queryParameters: query))
        .toString();
  }

  static String property(int id) => '$baseUrl/properties/$id';
  static String propertyInquiries(int id) =>
      '$baseUrl/properties/$id/inquiries';

  // --- Marketing / CMS (public) ---
  static String get marketingSliders => '$baseUrl/marketing/sliders';
  static String get marketingOffers => '$baseUrl/marketing/offers';
  static String get couponsValidate => '$baseUrl/coupons/validate';

  // --- Client profile ---
  static String get clientProfile => '$baseUrl/client/profile';
  static String get clientDashboard => '$baseUrl/client/dashboard';
  static String get clientFavorites => '$baseUrl/client/favorites';
  static String clientFavorite(int userId) =>
      '$baseUrl/client/favorites/$userId';
  static String get accountAvatar => '$baseUrl/account/avatar';

  // --- Bookings (auth required) ---
  static String get bookings => '$baseUrl/bookings';

  static String clientBookings({String? status}) {
    final q = (status != null && status.isNotEmpty) ? '?status=$status' : '';
    return '$baseUrl/client/bookings$q';
  }

  static String booking(int id) => '$baseUrl/bookings/$id';
  static String bookingStatus(int id) => '$baseUrl/bookings/$id/status';
  static String bookingPay(int id) => '$baseUrl/bookings/$id/pay';
  static String bookingReview(int id) => '$baseUrl/bookings/$id/review';
  static String bookingDispute(int id) => '$baseUrl/bookings/$id/dispute';
  static String bookingMessages(int id) => '$baseUrl/bookings/$id/messages';

  // --- Notifications ---
  static String get notifications => '$baseUrl/notifications';
  static String notificationRead(int id) => '$baseUrl/notifications/$id/read';
  static String get notificationsReadAll => '$baseUrl/notifications/read-all';

  // --- Realtime (Reverb) ---
  // Host/port/scheme are injected the same way as API_BASE_URL; see AGENTS.md.
  // Reserved for future use — see AGENTS.md for why this app doesn't open a
  // live socket yet (same decision as bimyou_provider).
  static const String reverbHost = String.fromEnvironment(
    'REVERB_HOST',
    defaultValue: '127.0.0.1',
  );
  static const int reverbPort = int.fromEnvironment(
    'REVERB_PORT',
    defaultValue: 8080,
  );
  static const String reverbScheme = String.fromEnvironment(
    'REVERB_SCHEME',
    defaultValue: 'http',
  );
  static const String reverbAppKey = String.fromEnvironment(
    'REVERB_APP_KEY',
    defaultValue: '',
  );
  static String get broadcastingAuth => '$baseUrl/broadcasting/auth';
}

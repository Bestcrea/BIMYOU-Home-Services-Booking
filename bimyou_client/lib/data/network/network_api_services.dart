import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;

import '../../l10n/l10n.dart';
import 'app_exceptions.dart';
import 'network_connectivity.dart';
import 'session_events.dart';

/// HTTP wrapper for the BIMYON API. Same approach as bimyou_provider — not shared code.
///
/// Every failure is converted into an [AppException] whose `message` is safe to
/// show to the user (no request names, status prefixes or raw exceptions).
/// Bodies and headers are never logged; only the method, path and status code,
/// and only in debug builds.
class NetworkApiServices {
  NetworkApiServices({NetworkConnectivity? connectivity, http.Client? client})
    : _connectivity = connectivity ?? NetworkConnectivity.instance,
      _client = client ?? http.Client();

  final NetworkConnectivity _connectivity;
  final http.Client _client;

  Future<Map<String, dynamic>?> get(
    String url, {
    Map<String, String>? headers,
    String requestName = 'GET',
    int timeoutSeconds = 20,
    bool notifySessionExpired = true,
  }) {
    return _send(
      'GET',
      url,
      headers,
      requestName,
      notifySessionExpired,
      () => _client
          .get(Uri.parse(url), headers: _headers(headers))
          .timeout(Duration(seconds: timeoutSeconds)),
    );
  }

  Future<Map<String, dynamic>?> post(
    String url, {
    Object? body,
    Map<String, String>? headers,
    String requestName = 'POST',
    int timeoutSeconds = 20,
    bool notifySessionExpired = true,
  }) {
    return _send(
      'POST',
      url,
      headers,
      requestName,
      notifySessionExpired,
      () => _client
          .post(
            Uri.parse(url),
            headers: _headers(headers, jsonBody: body is Map),
            body: body is Map ? jsonEncode(body) : body,
          )
          .timeout(Duration(seconds: timeoutSeconds)),
    );
  }

  Future<Map<String, dynamic>?> put(
    String url, {
    Object? body,
    Map<String, String>? headers,
    String requestName = 'PUT',
    int timeoutSeconds = 20,
  }) {
    return _send(
      'PUT',
      url,
      headers,
      requestName,
      true,
      () => _client
          .put(
            Uri.parse(url),
            headers: _headers(headers, jsonBody: body is Map),
            body: body is Map ? jsonEncode(body) : body,
          )
          .timeout(Duration(seconds: timeoutSeconds)),
    );
  }

  Future<Map<String, dynamic>?> delete(
    String url, {
    Object? body,
    Map<String, String>? headers,
    String requestName = 'DELETE',
    int timeoutSeconds = 20,
  }) {
    return _send(
      'DELETE',
      url,
      headers,
      requestName,
      true,
      () => _client
          .send(
            http.Request('DELETE', Uri.parse(url))
              ..headers.addAll(_headers(headers, jsonBody: body is Map))
              ..body = body is Map ? jsonEncode(body) : '',
          )
          .then(http.Response.fromStream)
          .timeout(Duration(seconds: timeoutSeconds)),
    );
  }

  Future<Map<String, dynamic>?> multipart(
    http.MultipartRequest request, {
    String requestName = 'MULTIPART',
    int timeoutSeconds = 90,
  }) {
    request.headers.putIfAbsent('Accept', () => 'application/json');
    request.headers.putIfAbsent('Accept-Language', () => L10n.code);
    return _send(
      'POST',
      request.url.toString(),
      request.headers,
      requestName,
      true,
      () async {
        final streamed = await request.send().timeout(
          Duration(seconds: timeoutSeconds),
        );
        return http.Response.fromStream(streamed);
      },
    );
  }

  Future<Map<String, dynamic>?> _send(
    String method,
    String url,
    Map<String, String>? headers,
    String requestName,
    bool notifySessionExpired,
    Future<http.Response> Function() call,
  ) async {
    await _ensureOnline();
    if (kDebugMode) {
      debugPrint('[$requestName] $method ${Uri.tryParse(url)?.path ?? url}');
    }

    final http.Response response;
    try {
      response = await call();
    } on TimeoutException {
      throw FetchDataException(L10n.tr('errors.timeout'));
    } on SocketException {
      throw NoInternetException(L10n.tr('errors.cannot_reach'));
    } on HandshakeException {
      throw FetchDataException(L10n.tr('errors.secure_connection'));
    } on http.ClientException {
      throw NoInternetException(L10n.tr('errors.cannot_reach'));
    } on FormatException {
      throw FetchDataException(L10n.tr('errors.bad_address'));
    }

    if (kDebugMode) debugPrint('[$requestName] -> ${response.statusCode}');

    final hasAuth = headers?.containsKey('Authorization') ?? false;
    return _returnResponse(response, notifySessionExpired && hasAuth);
  }

  Map<String, String> _headers(
    Map<String, String>? headers, {
    bool jsonBody = false,
  }) {
    return <String, String>{
      'Accept': 'application/json',
      // Lets the backend localise its own messages (validation errors, etc.).
      'Accept-Language': L10n.code,
      if (jsonBody) 'Content-Type': 'application/json',
      ...?headers,
    };
  }

  Future<void> _ensureOnline() async {
    final online = await _connectivity.hasConnection();
    if (!online) {
      throw NoInternetException(L10n.tr('errors.no_internet_retry'));
    }
  }

  Map<String, dynamic>? _returnResponse(
    http.Response response,
    bool notifySessionExpired,
  ) {
    final code = response.statusCode;
    final map = _decode(response, successful: code >= 200 && code < 300);

    if (code >= 200 && code < 300) return map;

    switch (code) {
      case 400:
      case 422:
        throw BadRequestException(
          _messageFrom(map, L10n.tr('errors.check_details')),
        );
      case 401:
        final expired = L10n.tr('errors.session_expired');
        if (notifySessionExpired) {
          SessionEvents.instance.notifyExpired();
          throw UnauthorisedException(expired);
        }
        // No session involved (a wrong password on the login screen, say): the
        // server's own reason is more useful than "session expired".
        throw UnauthorisedException(_messageFrom(map, expired));
      case 403:
        throw ForbiddenException(
          _messageFrom(map, L10n.tr('errors.forbidden')),
        );
      case 404:
        throw FetchDataException(L10n.tr('errors.not_found'));
      case 429:
        throw RateLimitException(L10n.tr('errors.rate_limit'));
      default:
        if (code >= 500) {
          throw FetchDataException(L10n.tr('errors.server'));
        }
        throw FetchDataException(
          _messageFrom(map, L10n.tr('errors.request_failed')),
        );
    }
  }

  /// Decodes a JSON object body. An empty body (204) is an empty map. A body
  /// that is not JSON (an HTML error page from a proxy, say) never crashes the
  /// caller: on success it is a server error, on failure the status decides.
  Map<String, dynamic> _decode(
    http.Response response, {
    required bool successful,
  }) {
    if (response.body.isEmpty) return <String, dynamic>{};
    try {
      final decoded = jsonDecode(response.body);
      return decoded is Map<String, dynamic>
          ? decoded
          : <String, dynamic>{'data': decoded};
    } on FormatException {
      if (successful) {
        throw FetchDataException(L10n.tr('errors.bad_response'));
      }
      return <String, dynamic>{};
    }
  }

  String _messageFrom(Map<String, dynamic> map, String fallback) {
    final errors = map['errors'];
    if (errors is Map && errors.isNotEmpty) {
      final first = errors.values.first;
      if (first is List && first.isNotEmpty) return first.first.toString();
      if (first is String) return first;
    }
    final message = map['message'];
    if (message is String && message.isNotEmpty) return message;
    return fallback;
  }
}

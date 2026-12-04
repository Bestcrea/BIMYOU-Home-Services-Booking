import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;

import '../data/network/api_urls.dart';
import '../helper/constant_helper.dart';

/// Error of a [SharedApi] call. [message] is safe to show to the user.
class SharedApiException implements Exception {
  SharedApiException(this.message, {this.status});

  final String message;
  final int? status;

  @override
  String toString() => message;
}

/// Small HTTP client for the features that exist in every space of the app
/// (messages, spaces, push settings, help). The client side and the
/// professional / agent side are separate widget trees with their own network
/// layers; this one only needs the API address and the stored token, which are
/// the same for both, so a single copy serves everybody.
class SharedApi {
  SharedApi._();

  /// Called when the API answers 401 (token expired or revoked). Each side of
  /// the app plugs its own "reset the session" handler in here.
  static void Function()? onUnauthorized;

  static String get baseUrl => ApiUrls.baseUrl;

  /// Address of the website (the API address without `/api/v1`), used for the
  /// public pages: FAQ, privacy, terms.
  static String get siteUrl =>
      baseUrl.replaceFirst(RegExp(r'/api/v1/?$'), '');

  static Future<Map<String, String>> _headers(
    String lang, {
    bool json = false,
  }) async {
    String? token;
    try {
      token = await const FlutterSecureStorage().read(
        key: ConstantHelper.authTokenKey,
      );
    } catch (_) {
      token = null;
    }
    return <String, String>{
      'Accept': 'application/json',
      'Accept-Language': lang,
      if (json) 'Content-Type': 'application/json',
      if (token != null && token.isNotEmpty) 'Authorization': 'Bearer $token',
    };
  }

  /// True when a user is signed in (a token is stored).
  static Future<bool> hasToken() async {
    final headers = await _headers('en');
    return headers.containsKey('Authorization');
  }

  /// Authorization header alone, for downloading private files.
  static Future<Map<String, String>> authHeaders() => _headers('en');

  static Uri _uri(String path, [Map<String, String>? query]) {
    final uri = Uri.parse('$baseUrl/$path');
    if (query == null || query.isEmpty) return uri;
    return uri.replace(queryParameters: query);
  }

  static Future<Map<String, dynamic>> get(
    String path, {
    String lang = 'fr',
    Map<String, String>? query,
  }) async {
    final headers = await _headers(lang);
    return _run(
      () => http.get(_uri(path, query), headers: headers),
      authed: headers.containsKey('Authorization'),
    );
  }

  static Future<Map<String, dynamic>> post(
    String path, {
    Map<String, dynamic>? body,
    String lang = 'fr',
  }) async {
    final headers = await _headers(lang, json: true);
    return _run(
      () => http.post(
        _uri(path),
        headers: headers,
        body: jsonEncode(body ?? <String, dynamic>{}),
      ),
      authed: headers.containsKey('Authorization'),
    );
  }

  static Future<Map<String, dynamic>> put(
    String path, {
    Map<String, dynamic>? body,
    String lang = 'fr',
  }) async {
    final headers = await _headers(lang, json: true);
    return _run(
      () => http.put(
        _uri(path),
        headers: headers,
        body: jsonEncode(body ?? <String, dynamic>{}),
      ),
      authed: headers.containsKey('Authorization'),
    );
  }

  static Future<Map<String, dynamic>> delete(
    String path, {
    Map<String, dynamic>? body,
    String lang = 'fr',
  }) async {
    final headers = await _headers(lang, json: true);
    return _run(() async {
      final request = http.Request('DELETE', _uri(path))
        ..headers.addAll(headers)
        ..body = jsonEncode(body ?? <String, dynamic>{});
      final streamed = await request.send();
      return http.Response.fromStream(streamed);
    }, authed: headers.containsKey('Authorization'));
  }

  /// POST with text fields and optional files (field name -> files).
  static Future<Map<String, dynamic>> multipart(
    String path, {
    Map<String, String> fields = const {},
    Map<String, List<File>> files = const {},
    String lang = 'fr',
  }) async {
    final headers = await _headers(lang);
    return _run(() async {
      final request = http.MultipartRequest('POST', _uri(path))
        ..headers.addAll(headers)
        ..fields.addAll(fields);
      for (final entry in files.entries) {
        for (final file in entry.value) {
          request.files.add(
            await http.MultipartFile.fromPath(entry.key, file.path),
          );
        }
      }
      final streamed = await request.send();
      return http.Response.fromStream(streamed);
    }, timeout: const Duration(seconds: 90), authed: headers.containsKey('Authorization'));
  }

  /// Downloads a private file (a chat attachment) with the user's token.
  static Future<http.Response> download(String url) async {
    final headers = await authHeaders();
    return http
        .get(Uri.parse(url), headers: headers)
        .timeout(const Duration(seconds: 60));
  }

  static Future<Map<String, dynamic>> _run(
    Future<http.Response> Function() call, {
    Duration timeout = const Duration(seconds: 20),
    bool authed = true,
  }) async {
    final http.Response response;
    try {
      response = await call().timeout(timeout);
    } on TimeoutException {
      throw SharedApiException('timeout');
    } on SocketException {
      throw SharedApiException('offline');
    } on http.ClientException {
      throw SharedApiException('offline');
    }

    Map<String, dynamic> body = <String, dynamic>{};
    if (response.body.isNotEmpty) {
      try {
        final decoded = jsonDecode(utf8.decode(response.bodyBytes));
        if (decoded is Map<String, dynamic>) body = decoded;
      } catch (_) {
        body = <String, dynamic>{};
      }
    }

    final code = response.statusCode;
    if (code >= 200 && code < 300) return body;

    // A guest (no token) getting 401 has no session to reset.
    if (code == 401 && authed) {
      final handler = onUnauthorized;
      if (handler != null) handler();
    }
    throw SharedApiException(messageOf(body), status: code);
  }

  /// First readable message of a Laravel error body.
  static String messageOf(Map<String, dynamic> body) {
    final errors = body['errors'];
    if (errors is Map) {
      for (final value in errors.values) {
        if (value is List && value.isNotEmpty && value.first is String) {
          return value.first as String;
        }
      }
    }
    final message = body['message'];
    if (message is String && message.isNotEmpty) return message;
    return 'error';
  }
}

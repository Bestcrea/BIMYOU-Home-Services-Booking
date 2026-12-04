import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;

import '../data/network/api_urls.dart';
import '../data/network/app_exceptions.dart';
import '../data/network/network_api_services.dart';
import '../helper/safe_change_notifier.dart';
import '../models/message.dart';
import 'auth_token_service.dart';

/// Chat thread for a single booking. Polls on demand (pull-to-refresh /
/// screen focus) — no live socket yet, see AGENTS.md.
class MessageService extends ChangeNotifier with SafeChangeNotifier {
  MessageService(this._api, this._tokenService);

  final NetworkApiServices _api;
  final AuthTokenService _tokenService;

  int? bookingId;
  List<BookingMessage> messages = [];
  bool isLoading = false;
  String? error;

  bool isSending = false;
  String? sendError;

  int _loadRequest = 0;

  Future<void> loadMessages(int bookingId) async {
    // Only the newest request may write its result, so a slow response for a
    // previously opened thread can never replace the current one.
    final request = ++_loadRequest;
    if (this.bookingId != bookingId) messages = [];
    this.bookingId = bookingId;
    isLoading = true;
    error = null;
    notifyListeners();

    try {
      final json = await _api.get(
        ApiUrls.bookingMessages(bookingId),
        headers: _tokenService.authHeaders,
        requestName: 'bookingMessages',
      );
      if (request != _loadRequest) return;
      final data = json?['data'];
      messages = data is List
          ? data
                .whereType<Map<String, dynamic>>()
                .map(BookingMessage.fromJson)
                .toList()
          : [];
    } on AppException catch (e) {
      if (request != _loadRequest) return;
      error = e.toString();
      messages = [];
    } catch (e, st) {
      debugPrint('MessageService.loadMessages: $e\n$st');
      if (request != _loadRequest) return;
      error = kUnexpectedErrorMessage;
      messages = [];
    } finally {
      if (request == _loadRequest) {
        isLoading = false;
        notifyListeners();
      }
    }
  }

  Future<bool> sendMessage({String? body, File? attachment}) async {
    final threadId = bookingId;
    if (threadId == null || isSending) return false;
    isSending = true;
    sendError = null;
    notifyListeners();

    try {
      Map<String, dynamic>? json;

      if (attachment != null) {
        final request =
            http.MultipartRequest(
                'POST',
                Uri.parse(ApiUrls.bookingMessages(threadId)),
              )
              ..headers.addAll({
                'Accept': 'application/json',
                ..._tokenService.authHeaders,
              })
              ..files.add(
                await http.MultipartFile.fromPath(
                  'attachment',
                  attachment.path,
                ),
              );
        if (body != null && body.isNotEmpty) request.fields['body'] = body;
        json = await _api.multipart(request, requestName: 'sendMessage');
      } else {
        json = await _api.post(
          ApiUrls.bookingMessages(threadId),
          headers: _tokenService.authHeaders,
          body: {'body': body},
          requestName: 'sendMessage',
        );
      }

      final data = json?['data'];
      // The user may have opened another thread while this one was sending.
      if (data is Map<String, dynamic> && bookingId == threadId) {
        messages = [...messages, BookingMessage.fromJson(data)];
      }
      return true;
    } on AppException catch (e) {
      sendError = e.toString();
      return false;
    } catch (e, st) {
      debugPrint('MessageService.sendMessage: $e\n$st');
      sendError = kUnexpectedErrorMessage;
      return false;
    } finally {
      isSending = false;
      notifyListeners();
    }
  }
}

import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;

import '../data/network/api_urls.dart';
import '../data/network/app_exceptions.dart';
import '../data/network/network_api_services.dart';
import '../models/message.dart';
import 'auth_token_service.dart';

/// Chat thread for a single booking. Polls on demand (pull-to-refresh /
/// screen focus) — no live socket yet, see AGENTS.md.
class MessageService extends ChangeNotifier {
  MessageService(this._api, this._tokenService);

  final NetworkApiServices _api;
  final AuthTokenService _tokenService;

  int? bookingId;
  List<BookingMessage> messages = [];
  bool isLoading = false;
  String? error;

  bool isSending = false;
  String? sendError;

  // Numbers each load so a slow response for a conversation the pro has
  // already left cannot overwrite the one on screen.
  int _loadRequest = 0;

  Future<void> loadMessages(int bookingId) async {
    final request = ++_loadRequest;
    if (this.bookingId != bookingId) {
      // Never show (or append to) another booking's conversation.
      messages = [];
    }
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
      if (request != _loadRequest) return;
      debugPrint('MessageService.loadMessages: $e\n$st');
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
    final targetId = bookingId;
    if (targetId == null) return false;
    // A second tap while a message is in flight must never send it twice.
    if (isSending) return false;
    isSending = true;
    sendError = null;
    notifyListeners();

    try {
      Map<String, dynamic>? json;

      if (attachment != null) {
        final request =
            http.MultipartRequest(
                'POST',
                Uri.parse(ApiUrls.bookingMessages(targetId)),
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
          ApiUrls.bookingMessages(targetId),
          headers: _tokenService.authHeaders,
          body: {'body': body},
          requestName: 'sendMessage',
        );
      }

      final data = json?['data'];
      if (data is Map<String, dynamic> && bookingId == targetId) {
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

import 'package:flutter/foundation.dart';

import '../data/network/api_urls.dart';
import '../data/network/app_exceptions.dart';
import '../data/network/network_api_services.dart';
import '../helper/safe_change_notifier.dart';
import '../models/notification.dart';
import 'auth_token_service.dart';

class AppNotificationService extends ChangeNotifier with SafeChangeNotifier {
  AppNotificationService(this._api, this._tokenService);

  final NetworkApiServices _api;
  final AuthTokenService _tokenService;

  List<AppNotification> items = [];
  bool isLoading = false;
  String? error;

  int get unreadCount => items.where((n) => n.isUnread).length;

  Future<void> load() async {
    isLoading = true;
    error = null;
    notifyListeners();

    try {
      final json = await _api.get(
        ApiUrls.notifications,
        headers: _tokenService.authHeaders,
        requestName: 'notifications',
      );
      final data = json?['data'];
      items = data is List
          ? data
                .whereType<Map<String, dynamic>>()
                .map(AppNotification.fromJson)
                .toList()
          : [];
    } on AppException catch (e) {
      error = e.toString();
      items = [];
    } catch (e, st) {
      debugPrint('AppNotificationService.load: $e\n$st');
      error = kUnexpectedErrorMessage;
      items = [];
    } finally {
      isLoading = false;
      notifyListeners();
    }
  }

  Future<void> markAllRead() async {
    if (unreadCount == 0) return;
    final now = DateTime.now();
    items = [
      for (final n in items)
        n.isUnread
            ? AppNotification(
                id: n.id,
                type: n.type,
                payload: n.payload,
                readAt: now,
                createdAt: n.createdAt,
              )
            : n,
    ];
    notifyListeners();
    try {
      await _api.post(
        ApiUrls.notificationsReadAll,
        headers: _tokenService.authHeaders,
        requestName: 'markAllNotificationsRead',
      );
    } on AppException catch (e) {
      debugPrint('AppNotificationService.markAllRead: $e');
    } catch (e) {
      debugPrint('AppNotificationService.markAllRead: $e');
    }
  }

  Future<void> markRead(AppNotification notification) async {
    if (!notification.isUnread) return;

    // Optimistic update; the endpoint is idempotent so a retry is harmless.
    final index = items.indexWhere((n) => n.id == notification.id);
    if (index != -1) {
      items[index] = AppNotification(
        id: notification.id,
        type: notification.type,
        payload: notification.payload,
        readAt: DateTime.now(),
        createdAt: notification.createdAt,
      );
      notifyListeners();
    }

    try {
      await _api.post(
        ApiUrls.notificationRead(notification.id),
        headers: _tokenService.authHeaders,
        requestName: 'markNotificationRead',
      );
    } on AppException catch (e) {
      debugPrint('AppNotificationService.markRead: $e');
    } catch (e) {
      debugPrint('AppNotificationService.markRead: $e');
    }
  }
}

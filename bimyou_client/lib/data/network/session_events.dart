import 'dart:async';

/// Why the app was asked to throw away the current session and start over.
enum SessionResetReason { expired, signedOut, accountDeleted }

/// Broadcasts session resets from the network layer and the profile screens to
/// the app root (see the root widget in helper/providers.dart), without either
/// side knowing about widgets or navigation.
class SessionEvents {
  SessionEvents._();

  static final SessionEvents instance = SessionEvents._();

  final StreamController<SessionResetReason> _controller =
      StreamController<SessionResetReason>.broadcast();

  Stream<SessionResetReason> get resets => _controller.stream;

  /// A request came back 401: the stored token is no longer valid.
  void notifyExpired() => _emit(SessionResetReason.expired);

  void notifySignedOut() => _emit(SessionResetReason.signedOut);

  void notifyAccountDeleted() => _emit(SessionResetReason.accountDeleted);

  void _emit(SessionResetReason reason) {
    if (!_controller.isClosed) _controller.add(reason);
  }
}

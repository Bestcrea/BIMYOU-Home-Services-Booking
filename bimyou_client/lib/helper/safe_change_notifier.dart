import 'package:flutter/foundation.dart';

/// A session reset (401, sign-out, account deletion) rebuilds the provider
/// tree and disposes every service while requests may still be in flight.
/// When those requests finish they call `notifyListeners()` on a disposed
/// notifier, which throws in debug builds. This mixin turns that into a no-op.
mixin SafeChangeNotifier on ChangeNotifier {
  bool _disposed = false;

  @override
  void dispose() {
    _disposed = true;
    super.dispose();
  }

  @override
  void notifyListeners() {
    if (_disposed) return;
    super.notifyListeners();
  }
}

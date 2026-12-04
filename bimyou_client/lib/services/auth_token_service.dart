import 'package:flutter/foundation.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import '../helper/constant_helper.dart';

/// Stores Sanctum Bearer token in secure storage.
class AuthTokenService extends ChangeNotifier {
  AuthTokenService({FlutterSecureStorage? storage})
    : _storage = storage ?? const FlutterSecureStorage();

  final FlutterSecureStorage _storage;
  String? _token;

  String? get token => _token;
  bool get isLoggedIn => _token != null && _token!.isNotEmpty;

  Map<String, String> get authHeaders => {
    if (isLoggedIn) 'Authorization': 'Bearer $_token',
  };

  Future<void> load() async {
    _token = await _storage.read(key: ConstantHelper.authTokenKey);
    notifyListeners();
  }

  Future<void> save(String token) async {
    _token = token;
    await _storage.write(key: ConstantHelper.authTokenKey, value: token);
    notifyListeners();
  }

  /// Removes the stored token without needing a provider instance (used by the
  /// app root when a 401 forces a reset).
  static Future<void> wipeStoredToken() async {
    await const FlutterSecureStorage().delete(key: ConstantHelper.authTokenKey);
  }

  Future<void> clear() async {
    _token = null;
    await _storage.delete(key: ConstantHelper.authTokenKey);
    notifyListeners();
  }
}

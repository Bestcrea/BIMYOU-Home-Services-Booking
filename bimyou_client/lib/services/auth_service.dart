import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;

import '../data/network/api_urls.dart';
import '../data/network/app_exceptions.dart';
import '../data/network/network_api_services.dart';
import '../helper/safe_change_notifier.dart';
import '../app/app_mode.dart';
import '../l10n/l10n.dart';
import '../models/user.dart';
import 'auth_token_service.dart';

/// Outcome of validating a stored token at app start.
enum SessionRestore { restored, invalid, unavailable }

/// Auth + current-user state. Wraps AuthController's endpoints and keeps
/// [currentUser] in sync with whatever the backend last returned.
class AuthService extends ChangeNotifier with SafeChangeNotifier {
  AuthService(this._api, this._tokenService);

  final NetworkApiServices _api;
  final AuthTokenService _tokenService;

  BimyouUser? currentUser;
  bool isLoading = false;
  String? error;

  /// Set after register/otp-resend while awaiting verification, so the OTP
  /// screen knows which channel+identifier it is confirming.
  String? pendingEmail;
  String? pendingPhone;

  bool get isLoggedIn => _tokenService.isLoggedIn && currentUser != null;

  /// Set when the account that just signed in belongs to the professional side
  /// of the app; [_handOver] then opens that side once the call has finished.
  AppMode? _handOverTo;

  /// Opens the other side of the app when the signed-in account is not a
  /// client. Runs after the state has been published, because the switch
  /// replaces this whole app (and disposes this service).
  void _handOver() {
    final target = _handOverTo;
    _handOverTo = null;
    if (target != null) AppModeController.instance.choose(target);
  }

  void _checkRole(BimyouUser user) {
    final mode = AppModeController.modeForRole(user.role);
    if (mode != AppMode.client) _handOverTo = mode;
  }

  Future<bool> registerClient({
    required String name,
    required String email,
    required String phone,
    required String address,
    required String city,
    required String password,
    required String passwordConfirmation,
    required bool privacyConsent,
  }) {
    return _run(() async {
      final json = await _api.post(
        ApiUrls.registerClient,
        body: {
          'name': name,
          'email': email,
          'phone': phone,
          'address': address,
          'city': city,
          'password': password,
          'password_confirmation': passwordConfirmation,
          // Explicit acceptance of the privacy policy and terms; the server
          // checks it and records the date and time.
          'privacy_consent': privacyConsent,
        },
        requestName: 'registerClient',
      );
      // No code to confirm: the account exists and the response signs it in.
      await _applyAuthResponse(json);
    });
  }

  Future<bool> verifyOtp(String code) {
    return _run(() async {
      final json = await _api.post(
        ApiUrls.otpVerify,
        body: {
          if (pendingEmail != null) 'email': pendingEmail,
          if (pendingPhone != null) 'phone': pendingPhone,
          'code': code,
        },
        requestName: 'verifyOtp',
      );
      await _applyAuthResponse(json);
    });
  }

  Future<bool> resendOtp() {
    return _run(() async {
      await _api.post(
        ApiUrls.otpResend,
        body: {
          if (pendingEmail != null) 'email': pendingEmail,
          if (pendingPhone != null) 'phone': pendingPhone,
        },
        requestName: 'resendOtp',
      );
    });
  }

  Future<bool> login({String? email, String? phone, required String password}) {
    return _run(() async {
      pendingEmail = email;
      pendingPhone = phone;
      final json = await _api.post(
        ApiUrls.login,
        body: {
          if (email != null && email.isNotEmpty) 'email': email,
          if (phone != null && phone.isNotEmpty) 'phone': phone,
          'password': password,
        },
        requestName: 'login',
      );
      await _applyAuthResponse(json);
    });
  }

  Future<bool> forgotPassword({String? email, String? phone}) {
    return _run(() async {
      await _api.post(
        ApiUrls.passwordForgot,
        body: {
          if (email != null && email.isNotEmpty) 'email': email,
          if (phone != null && phone.isNotEmpty) 'phone': phone,
        },
        requestName: 'forgotPassword',
      );
    });
  }

  Future<bool> resetPassword({
    String? email,
    String? phone,
    required String token,
    required String password,
  }) {
    return _run(() async {
      await _api.post(
        ApiUrls.passwordReset,
        body: {
          if (email != null && email.isNotEmpty) 'email': email,
          if (phone != null && phone.isNotEmpty) 'phone': phone,
          'token': token,
          'password': password,
        },
        requestName: 'resetPassword',
      );
    });
  }

  /// Called from the splash sequence: if a token is already stored,
  /// validate it and load the current user before deciding where to route.
  Future<SessionRestore> restoreSession() async {
    if (!_tokenService.isLoggedIn) return SessionRestore.invalid;

    isLoading = true;
    error = null;
    notifyListeners();

    try {
      final json = await _api.get(
        ApiUrls.me,
        headers: _tokenService.authHeaders,
        requestName: 'me',
        notifySessionExpired: false,
      );
      final data = json?['data'];
      if (data is Map<String, dynamic>) {
        currentUser = BimyouUser.fromJson(data);
        _checkRole(currentUser!);
        return SessionRestore.restored;
      }
      return SessionRestore.unavailable;
    } on UnauthorisedException {
      // Token expired or revoked: drop it and go to login.
      await _tokenService.clear();
      return SessionRestore.invalid;
    } on ForbiddenException {
      // Suspended / deleted account.
      await _tokenService.clear();
      return SessionRestore.invalid;
    } on AppException catch (e) {
      // Offline, timeout or server trouble: keep the token, let the user retry.
      debugPrint('restoreSession: $e');
      return SessionRestore.unavailable;
    } catch (e, st) {
      debugPrint('AuthService.restoreSession: $e\n$st');
      return SessionRestore.unavailable;
    } finally {
      isLoading = false;
      notifyListeners();
      _handOver();
    }
  }

  Future<bool> updatePassword({
    required String currentPassword,
    required String newPassword,
  }) {
    return _run(() async {
      await _api.put(
        ApiUrls.accountPassword,
        headers: _tokenService.authHeaders,
        body: {
          'current_password': currentPassword,
          'password': newPassword,
          'password_confirmation': newPassword,
        },
        requestName: 'updatePassword',
      );
    });
  }

  /// Permanently deletes the signed-in account (requires the password). The
  /// caller resets the app via SessionEvents once this returns true.
  Future<bool> deleteAccount(String password) {
    return _run(() async {
      await _api.delete(
        ApiUrls.account,
        headers: _tokenService.authHeaders,
        body: {'password': password},
        requestName: 'deleteAccount',
      );
    });
  }

  Future<void> logout() async {
    try {
      await _api.post(
        ApiUrls.logout,
        headers: _tokenService.authHeaders,
        requestName: 'logout',
        // The user is signing out anyway; a stale token must not also raise a
        // "session expired" reset on top of the sign-out.
        notifySessionExpired: false,
      );
    } on AppException catch (e) {
      debugPrint('logout: $e');
    } catch (e) {
      debugPrint('logout: $e');
    } finally {
      currentUser = null;
      try {
        await _tokenService.clear();
      } catch (e) {
        // The app root wipes the stored token again when the session resets.
        debugPrint('logout: could not clear the stored token: $e');
      }
      notifyListeners();
    }
  }

  bool isSavingAvatar = false;
  String? avatarError;

  /// Uploads a new profile photo (JPG/PNG/WebP, up to 2 MB on the server).
  Future<bool> uploadAvatar(File file) async {
    if (isSavingAvatar) return false;
    isSavingAvatar = true;
    avatarError = null;
    notifyListeners();
    try {
      final request =
          http.MultipartRequest('POST', Uri.parse(ApiUrls.accountAvatar))
            ..headers.addAll({
              'Accept': 'application/json',
              ..._tokenService.authHeaders,
            })
            ..files.add(await http.MultipartFile.fromPath('avatar', file.path));
      final json = await _api.multipart(request, requestName: 'uploadAvatar');
      final data = json?['data'];
      if (data is Map<String, dynamic>) currentUser = BimyouUser.fromJson(data);
      return true;
    } on AppException catch (e) {
      avatarError = e.toString();
      return false;
    } catch (e, st) {
      debugPrint('AuthService.uploadAvatar: $e\n$st');
      avatarError = kUnexpectedErrorMessage;
      return false;
    } finally {
      isSavingAvatar = false;
      notifyListeners();
    }
  }

  Future<bool> removeAvatar() async {
    if (isSavingAvatar) return false;
    isSavingAvatar = true;
    avatarError = null;
    notifyListeners();
    try {
      final json = await _api.delete(
        ApiUrls.accountAvatar,
        headers: _tokenService.authHeaders,
        requestName: 'removeAvatar',
      );
      final data = json?['data'];
      if (data is Map<String, dynamic>) currentUser = BimyouUser.fromJson(data);
      return true;
    } on AppException catch (e) {
      avatarError = e.toString();
      return false;
    } catch (e, st) {
      debugPrint('AuthService.removeAvatar: $e\n$st');
      avatarError = kUnexpectedErrorMessage;
      return false;
    } finally {
      isSavingAvatar = false;
      notifyListeners();
    }
  }

  /// Refresh `currentUser` from a freshly-loaded profile (used after the
  /// client updates their default address/location).
  void updateCurrentUser(BimyouUser refreshed) {
    currentUser = refreshed;
    notifyListeners();
  }

  Future<void> _applyAuthResponse(Map<String, dynamic>? json) async {
    final token = json?['token'];
    if (token is! String || token.isEmpty) {
      // Without a token the user would land in the app signed out, with every
      // request failing. Report it here instead.
      throw FetchDataException(L10n.tr('errors.sign_in_failed'));
    }
    await _tokenService.save(token);
    final data = json?['data'];
    if (data is Map<String, dynamic>) {
      currentUser = BimyouUser.fromJson(data);
      _checkRole(currentUser!);
    }
  }

  Future<bool> _run(Future<void> Function() action) async {
    // One auth request at a time: a double tap must not submit twice.
    if (isLoading) return false;
    isLoading = true;
    error = null;
    notifyListeners();

    try {
      await action();
      return true;
    } on AppException catch (e) {
      error = e.toString();
      return false;
    } catch (e, st) {
      debugPrint('AuthService: $e\n$st');
      error = kUnexpectedErrorMessage;
      return false;
    } finally {
      isLoading = false;
      notifyListeners();
      _handOver();
    }
  }
}

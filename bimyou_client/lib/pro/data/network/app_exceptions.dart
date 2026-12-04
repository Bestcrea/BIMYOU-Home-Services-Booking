import '../../l10n/l10n.dart';

/// Errors surfaced by the network layer. `message` is always user-presentable;
/// `toString()` returns it unchanged so services can show `e.toString()`.
class AppException implements Exception {
  AppException([this.message]);

  final String? message;

  @override
  String toString() => message ?? kUnexpectedErrorMessage;
}

/// Shown when something unexpected (a bug or malformed data) breaks a request.
String get kUnexpectedErrorMessage => L10n.tr('errors.unexpected');

class FetchDataException extends AppException {
  FetchDataException([super.message]);
}

class BadRequestException extends AppException {
  BadRequestException([super.message]);
}

/// 401 — the token is missing, expired or revoked.
class UnauthorisedException extends AppException {
  UnauthorisedException([super.message]);
}

/// 403 — signed in, but not allowed (suspended account, wrong role…).
class ForbiddenException extends AppException {
  ForbiddenException([super.message]);
}

class RateLimitException extends AppException {
  RateLimitException([super.message]);
}

/// 404 — the thing asked for no longer exists (a booking or service that was
/// cancelled or deleted in the meantime). Still a [FetchDataException].
class NotFoundException extends FetchDataException {
  NotFoundException([super.message]);
}

class NoInternetException extends AppException {
  NoInternetException([String? message])
    : super(message ?? L10n.tr('errors.noInternet'));
}

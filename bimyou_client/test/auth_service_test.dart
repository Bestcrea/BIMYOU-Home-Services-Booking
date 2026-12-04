import 'dart:convert';

import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:bimyou_client/data/network/network_api_services.dart';
import 'package:bimyou_client/data/network/network_connectivity.dart';
import 'package:bimyou_client/data/network/session_events.dart';
import 'package:bimyou_client/l10n/l10n.dart';
import 'package:bimyou_client/services/auth_service.dart';
import 'package:bimyou_client/services/auth_token_service.dart';

class _Online implements NetworkConnectivity {
  @override
  Future<bool> hasConnection() async => true;
}

http.Response _json(Object body, int status) => http.Response(
  jsonEncode(body),
  status,
  headers: {'content-type': 'application/json'},
);

Future<(AuthService, AuthTokenService)> _build(
  Future<http.Response> Function(http.Request request) handler, {
  String? token = 'stored-token',
}) async {
  FlutterSecureStorage.setMockInitialValues({});
  final tokens = AuthTokenService();
  if (token != null) await tokens.save(token);
  final api = NetworkApiServices(
    connectivity: _Online(),
    client: MockClient(handler),
  );
  return (AuthService(api, tokens), tokens);
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();
  setUp(() => L10n.code = 'en');

  test(
    'deleteAccount sends the password with the bearer token and succeeds on 200',
    () async {
      http.Request? seen;
      final (auth, _) = await _build((request) async {
        seen = request;
        return _json({'message': 'Account deleted.'}, 200);
      });

      expect(await auth.deleteAccount('hunter2hunter2'), isTrue);
      expect(seen?.method, 'DELETE');
      expect(seen?.headers['Authorization'], 'Bearer stored-token');
      expect(jsonDecode(seen!.body), {'password': 'hunter2hunter2'});
      expect(auth.error, isNull);
    },
  );

  test(
    'deleteAccount surfaces the server reason (wrong password / open bookings)',
    () async {
      final (auth, _) = await _build(
        (_) async => _json({
          'message': 'The given data was invalid.',
          'errors': {
            'account': [
              'Finish or cancel your open bookings before deleting your account.',
            ],
          },
        }, 422),
      );

      expect(await auth.deleteAccount('pw'), isFalse);
      expect(
        auth.error,
        'Finish or cancel your open bookings before deleting your account.',
      );
    },
  );

  test(
    'restoreSession keeps the token when the server is unreachable or failing',
    () async {
      for (final status in [500, 502, 503]) {
        final reasons = <SessionResetReason>[];
        final sub = SessionEvents.instance.resets.listen(reasons.add);
        final (auth, tokens) = await _build((_) async => _json({}, status));

        expect(await auth.restoreSession(), SessionRestore.unavailable);
        expect(
          tokens.isLoggedIn,
          isTrue,
          reason: 'status $status must not log the user out',
        );
        await Future<void>.delayed(Duration.zero);
        expect(reasons, isEmpty);
        await sub.cancel();
      }

      final (auth, tokens) = await _build(
        (_) async => throw http.ClientException('offline'),
      );
      expect(await auth.restoreSession(), SessionRestore.unavailable);
      expect(tokens.isLoggedIn, isTrue);
    },
  );

  test(
    'restoreSession drops the token on 401 and on 403 (suspended/deleted account)',
    () async {
      for (final status in [401, 403]) {
        final (auth, tokens) = await _build(
          (_) async => _json({'message': 'no'}, status),
        );

        expect(await auth.restoreSession(), SessionRestore.invalid);
        expect(
          tokens.isLoggedIn,
          isFalse,
          reason: 'status $status must invalidate the session',
        );
      }
    },
  );

  test(
    'restoreSession without a stored token is invalid and makes no request',
    () async {
      var called = false;
      final (auth, _) = await _build((_) async {
        called = true;
        return _json({}, 200);
      }, token: null);

      expect(await auth.restoreSession(), SessionRestore.invalid);
      expect(called, isFalse);
    },
  );

  test(
    'logout always clears the local token, even when the request fails',
    () async {
      final (auth, tokens) = await _build(
        (_) async => throw http.ClientException('offline'),
      );

      await auth.logout();

      expect(tokens.isLoggedIn, isFalse);
      expect(auth.currentUser, isNull);
    },
  );
}

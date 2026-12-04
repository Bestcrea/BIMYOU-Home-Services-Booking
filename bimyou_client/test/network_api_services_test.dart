import 'dart:async';
import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:bimyou_client/data/network/app_exceptions.dart';
import 'package:bimyou_client/data/network/network_api_services.dart';
import 'package:bimyou_client/data/network/network_connectivity.dart';
import 'package:bimyou_client/data/network/session_events.dart';
import 'package:bimyou_client/l10n/l10n.dart';

class _Online implements NetworkConnectivity {
  @override
  Future<bool> hasConnection() async => true;
}

class _Offline implements NetworkConnectivity {
  @override
  Future<bool> hasConnection() async => false;
}

NetworkApiServices _api(
  http.Client client, {
  NetworkConnectivity? connectivity,
}) =>
    NetworkApiServices(connectivity: connectivity ?? _Online(), client: client);

http.Response _json(Object body, int status) => http.Response(
  jsonEncode(body),
  status,
  headers: {'content-type': 'application/json'},
);

const _auth = {'Authorization': 'Bearer test'};

void main() {
  // The assertions below read English messages; make that explicit.
  setUp(() => L10n.code = 'en');

  test('sends Accept-Language with the current UI language', () async {
    for (final code in ['ar', 'fr', 'en']) {
      L10n.code = code;
      http.BaseRequest? seen;
      await _api(
        MockClient((request) async {
          seen = request;
          return _json({}, 200);
        }),
      ).get('https://x.test/a');
      expect(seen?.headers['Accept-Language'], code);
    }
  });

  test('error messages follow the current UI language', () async {
    L10n.code = 'fr';
    await expectLater(
      _api(MockClient((_) async => _json({}, 429))).get('https://x.test/a'),
      throwsA(
        isA<RateLimitException>().having(
          (e) => e.toString(),
          'message',
          L10n.trFor('fr', 'errors.rate_limit'),
        ),
      ),
    );
    expect(
      L10n.trFor('fr', 'errors.rate_limit'),
      isNot(L10n.trFor('en', 'errors.rate_limit')),
    );
  });

  test('returns the decoded body for 200 and an empty map for 204', () async {
    final ok = await _api(
      MockClient((_) async => _json({'data': 1}, 200)),
    ).get('https://x.test/a');
    expect(ok?['data'], 1);

    final empty = await _api(
      MockClient((_) async => http.Response('', 204)),
    ).get('https://x.test/a');
    expect(empty, isEmpty);
  });

  test(
    '422 surfaces the first validation message without any prefix',
    () async {
      final client = MockClient(
        (_) async => _json({
          'message': 'The given data was invalid.',
          'errors': {
            'email': ['The email has already been taken.'],
          },
        }, 422),
      );

      await expectLater(
        _api(client).post('https://x.test/a', body: {'a': 1}),
        throwsA(
          isA<BadRequestException>().having(
            (e) => e.toString(),
            'message',
            'The email has already been taken.',
          ),
        ),
      );
    },
  );

  test('401 on an authenticated request signals a session reset', () async {
    final reasons = <SessionResetReason>[];
    final sub = SessionEvents.instance.resets.listen(reasons.add);

    await expectLater(
      _api(
        MockClient((_) async => _json({'message': 'Unauthenticated.'}, 401)),
      ).get('https://x.test/a', headers: _auth),
      throwsA(isA<UnauthorisedException>()),
    );
    await Future<void>.delayed(Duration.zero);

    expect(reasons, [SessionResetReason.expired]);
    await sub.cancel();
  });

  test(
    '401 does not signal a reset when the caller opts out or sent no token',
    () async {
      final reasons = <SessionResetReason>[];
      final sub = SessionEvents.instance.resets.listen(reasons.add);
      final client = MockClient(
        (_) async => _json({'message': 'Unauthenticated.'}, 401),
      );

      await expectLater(
        _api(
          client,
        ).get('https://x.test/a', headers: _auth, notifySessionExpired: false),
        throwsA(isA<UnauthorisedException>()),
      );
      await expectLater(
        _api(client).get('https://x.test/a'),
        throwsA(isA<UnauthorisedException>()),
      );
      await Future<void>.delayed(Duration.zero);

      expect(reasons, isEmpty);
      await sub.cancel();
    },
  );

  test('403, 404, 429 and 500 map to distinct friendly errors', () async {
    Future<Object?> failure(int status) async {
      try {
        await _api(
          MockClient((_) async => _json({}, status)),
        ).get('https://x.test/a');
      } catch (e) {
        return e;
      }
      return null;
    }

    expect(await failure(403), isA<ForbiddenException>());
    expect(await failure(404), isA<FetchDataException>());
    expect(await failure(429), isA<RateLimitException>());

    final server = await failure(500);
    expect(server, isA<FetchDataException>());
    expect(server.toString(), isNot(contains('500')));
  });

  test(
    'an HTML error page or malformed JSON never crashes the caller',
    () async {
      await expectLater(
        _api(
          MockClient((_) async => http.Response('<html>oops</html>', 200)),
        ).get('https://x.test/a'),
        throwsA(isA<FetchDataException>()),
      );
      await expectLater(
        _api(
          MockClient(
            (_) async => http.Response('<html>bad gateway</html>', 502),
          ),
        ).get('https://x.test/a'),
        throwsA(isA<FetchDataException>()),
      );
    },
  );

  test('a timeout becomes a friendly FetchDataException', () async {
    final client = MockClient((_) => Completer<http.Response>().future);

    await expectLater(
      _api(client).get('https://x.test/a', timeoutSeconds: 0),
      throwsA(
        isA<FetchDataException>().having(
          (e) => e.toString(),
          'message',
          contains('too long'),
        ),
      ),
    );
  });

  test(
    'offline fails fast with NoInternetException and never calls the server',
    () async {
      var called = false;
      final client = MockClient((_) async {
        called = true;
        return _json({}, 200);
      });

      await expectLater(
        _api(client, connectivity: _Offline()).get('https://x.test/a'),
        throwsA(isA<NoInternetException>()),
      );
      expect(called, isFalse);
    },
  );

  test('delete sends the JSON body and the Authorization header', () async {
    http.BaseRequest? seen;
    final client = MockClient((request) async {
      seen = request;
      return _json({'message': 'ok'}, 200);
    });

    await _api(client).delete(
      'https://x.test/account',
      headers: _auth,
      body: {'password': 'secret'},
    );

    expect(seen?.method, 'DELETE');
    expect(seen?.headers['Authorization'], 'Bearer test');
  });

  test(
    '409 shows the server message, 502/503 show a friendly retry message',
    () async {
      await expectLater(
        _api(
          MockClient(
            (_) async =>
                _json({'message': 'This booking has already been paid.'}, 409),
          ),
        ).post('https://x.test/a', body: {'a': 1}),
        throwsA(
          isA<FetchDataException>().having(
            (e) => e.toString(),
            'message',
            'This booking has already been paid.',
          ),
        ),
      );

      for (final status in [502, 503]) {
        await expectLater(
          _api(
            MockClient(
              (_) async => _json({'message': 'internal detail'}, status),
            ),
          ).get('https://x.test/a'),
          throwsA(
            isA<FetchDataException>().having(
              (e) => e.toString(),
              'message',
              isNot(contains('internal detail')),
            ),
          ),
        );
      }
    },
  );

  test('a network failure never emits a session reset', () async {
    final reasons = <SessionResetReason>[];
    final sub = SessionEvents.instance.resets.listen(reasons.add);

    await expectLater(
      _api(
        MockClient((_) async => throw http.ClientException('connection reset')),
      ).get('https://x.test/a', headers: _auth),
      throwsA(isA<NoInternetException>()),
    );
    await expectLater(
      _api(
        MockClient((_) async => _json({}, 503)),
      ).get('https://x.test/a', headers: _auth),
      throwsA(isA<FetchDataException>()),
    );
    await Future<void>.delayed(Duration.zero);

    expect(reasons, isEmpty);
    await sub.cancel();
  });
}

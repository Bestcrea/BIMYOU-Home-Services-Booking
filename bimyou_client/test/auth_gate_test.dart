import 'package:bimyou_client/data/network/network_api_services.dart';
import 'package:bimyou_client/data/network/network_connectivity.dart';
import 'package:bimyou_client/helper/auth_gate.dart';
import 'package:bimyou_client/l10n/l10n.dart';
import 'package:bimyou_client/services/auth_service.dart';
import 'package:bimyou_client/services/auth_token_service.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:provider/provider.dart';

class _Online implements NetworkConnectivity {
  @override
  Future<bool> hasConnection() async => true;
}

/// AuthService whose signed-in state is fixed; it never touches the network.
class _StubAuth extends AuthService {
  _StubAuth({required this.signedIn})
    : super(
        NetworkApiServices(
          connectivity: _Online(),
          client: MockClient((_) async => http.Response('{}', 200)),
        ),
        AuthTokenService(),
      );

  final bool signedIn;

  @override
  bool get isLoggedIn => signedIn;
}

class _PushCounter extends NavigatorObserver {
  int pushes = 0;

  @override
  void didPush(Route<dynamic> route, Route<dynamic>? previousRoute) {
    pushes++;
  }
}

const _openKey = Key('open-gate');
const _gatePageKey = Key('gate-page');
const _backKey = Key('gate-back');
const _doneKey = Key('gate-done');

void main() {
  setUp(() {
    L10n.code = 'en';
    // A small stand-in for the sign-in screen: it can back out or "sign in".
    AuthGate.debugLoginBuilder = (reasonKey) => Builder(
      builder: (context) => Scaffold(
        key: _gatePageKey,
        body: Column(
          children: [
            Text(reasonKey),
            ElevatedButton(
              key: _backKey,
              onPressed: () => Navigator.of(context).pop(),
              child: const Text('back'),
            ),
            ElevatedButton(
              key: _doneKey,
              onPressed: () => AuthGate.complete(context),
              child: const Text('done'),
            ),
          ],
        ),
      ),
    );
  });

  tearDown(() => AuthGate.debugLoginBuilder = null);

  Future<void> pumpApp(
    WidgetTester tester, {
    required bool signedIn,
    required _PushCounter observer,
    required List<bool> results,
  }) {
    return tester.pumpWidget(
      ChangeNotifierProvider<AuthService>.value(
        value: _StubAuth(signedIn: signedIn),
        child: MaterialApp(
          navigatorObservers: [observer],
          home: Builder(
            builder: (context) => Scaffold(
              body: Center(
                child: ElevatedButton(
                  key: _openKey,
                  onPressed: () async {
                    final ok = await AuthGate.require(
                      context,
                      reasonKey: 'auth.gate.book',
                    );
                    results.add(ok);
                  },
                  child: const Text('open'),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }

  testWidgets('signed in: require returns true at once and pushes nothing', (
    tester,
  ) async {
    final observer = _PushCounter();
    final results = <bool>[];
    await pumpApp(tester, signedIn: true, observer: observer, results: results);
    final pushesBefore = observer.pushes;

    await tester.tap(find.byKey(_openKey));
    await tester.pumpAndSettle();

    expect(results, [true]);
    expect(observer.pushes, pushesBefore);
    expect(find.byKey(_gatePageKey), findsNothing);
    expect(AuthGate.isActive, isFalse);
  });

  testWidgets('guest: require opens the gate and resolves false on back', (
    tester,
  ) async {
    final observer = _PushCounter();
    final results = <bool>[];
    await pumpApp(
      tester,
      signedIn: false,
      observer: observer,
      results: results,
    );
    final pushesBefore = observer.pushes;

    await tester.tap(find.byKey(_openKey));
    await tester.pumpAndSettle();

    expect(find.byKey(_gatePageKey), findsOneWidget);
    expect(find.text('auth.gate.book'), findsOneWidget);
    expect(observer.pushes, pushesBefore + 1);
    expect(AuthGate.isActive, isTrue);
    expect(results, isEmpty);

    await tester.tap(find.byKey(_backKey));
    await tester.pumpAndSettle();

    expect(results, [false]);
    expect(find.byKey(_gatePageKey), findsNothing);
    expect(AuthGate.isActive, isFalse);
  });

  testWidgets('guest: a successful sign-in pops back and resolves true', (
    tester,
  ) async {
    final observer = _PushCounter();
    final results = <bool>[];
    await pumpApp(
      tester,
      signedIn: false,
      observer: observer,
      results: results,
    );

    await tester.tap(find.byKey(_openKey));
    await tester.pumpAndSettle();
    expect(find.byKey(_gatePageKey), findsOneWidget);

    await tester.tap(find.byKey(_doneKey));
    await tester.pumpAndSettle();

    expect(results, [true]);
    expect(find.byKey(_gatePageKey), findsNothing);
    expect(find.byKey(_openKey), findsOneWidget);
    expect(AuthGate.isActive, isFalse);
  });

  testWidgets('a second require while a gate is open resolves false', (
    tester,
  ) async {
    final observer = _PushCounter();
    final results = <bool>[];
    await pumpApp(
      tester,
      signedIn: false,
      observer: observer,
      results: results,
    );

    await tester.tap(find.byKey(_openKey));
    await tester.pumpAndSettle();
    final pushesWithGate = observer.pushes;

    final context = tester.element(find.byKey(_openKey, skipOffstage: false));
    final second = await AuthGate.require(context, reasonKey: 'auth.gate.book');

    expect(second, isFalse);
    expect(observer.pushes, pushesWithGate);
    expect(find.byKey(_gatePageKey), findsOneWidget);

    await tester.tap(find.byKey(_backKey));
    await tester.pumpAndSettle();
    expect(results, [false]);
  });
}

import 'dart:convert';

import 'package:bimyou_client/pro/data/network/network_api_services.dart';
import 'package:bimyou_client/pro/data/network/network_connectivity.dart';
import 'package:bimyou_client/pro/l10n/l10n.dart';
import 'package:bimyou_client/pro/l10n/locale_controller.dart';
import 'package:bimyou_client/pro/models/tradesperson_profile.dart';
import 'package:bimyou_client/pro/services/auth_service.dart';
import 'package:bimyou_client/pro/services/auth_token_service.dart';
import 'package:bimyou_client/pro/services/category_service.dart';
import 'package:bimyou_client/pro/views/auth/register_pro_view.dart';
import 'package:flutter/material.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:provider/provider.dart';

class _Online implements NetworkConnectivity {
  @override
  Future<bool> hasConnection() async => true;
}

http.Response _json(Object body, int status) => http.Response(
  jsonEncode(body),
  status,
  headers: {'content-type': 'application/json'},
);

Map<String, Object?> _categories() => {
  'data': [
    {'id': 1, 'name': 'Electricians', 'slug': 'electricians', 'children': []},
    {'id': 2, 'name': 'Plumbers', 'slug': 'plumbers', 'children': []},
  ],
};

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  setUp(() {
    FlutterSecureStorage.setMockInitialValues({});
    L10n.code = 'en';
  });

  test('the three sign-up steps are sent as is and sign the pro in', () async {
    http.Request? seen;
    final tokens = AuthTokenService();
    final api = NetworkApiServices(
      connectivity: _Online(),
      client: MockClient((request) async {
        seen = request;
        return _json({
          'token': 'new-token',
          'data': {
            'id': 9,
            'name': 'Youssef Alami',
            'email': 'youssef@example.test',
            'role': 'tradesperson',
            'status': 'active',
            'tradesperson_profile': {
              'id': 3,
              'city': 'Marrakech',
              'years_experience': 6,
              'verification_status': 'approved',
              'rating_avg': '0.00',
              'lat': null,
              'lng': null,
            },
          },
        }, 201);
      }),
    );
    final auth = AuthService(api, tokens);

    final ok = await auth.registerTradesperson(
      name: 'Youssef Alami',
      address: '12 rue des Orangers',
      city: 'Marrakech',
      categoryId: 2,
      yearsExperience: 6,
      email: 'youssef@example.test',
      password: 'password12',
      passwordConfirmation: 'password12',
    );

    expect(ok, isTrue);
    expect(seen?.method, 'POST');
    expect(seen?.url.path, endsWith('/auth/register/tradesperson'));
    // Exactly the website's fields: no phone, no services, no document.
    expect(jsonDecode(seen!.body), {
      'name': 'Youssef Alami',
      'address': '12 rue des Orangers',
      'city': 'Marrakech',
      'category_id': 2,
      'years_experience': 6,
      'email': 'youssef@example.test',
      'password': 'password12',
      'password_confirmation': 'password12',
    });
    expect(tokens.token, 'new-token');
    expect(
      auth.currentUser?.tradespersonProfile?.verificationStatus,
      VerificationStatus.approved,
    );
    expect(auth.error, isNull);
  });

  testWidgets('step by step: information, one trade drop-down, account', (
    tester,
  ) async {
    tester.view.physicalSize = const Size(900, 2200);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.reset);

    final tokens = AuthTokenService();
    final api = NetworkApiServices(
      connectivity: _Online(),
      client: MockClient((request) async {
        if (request.url.path.endsWith('/services/categories')) {
          return _json(_categories(), 200);
        }
        return _json({'data': []}, 200);
      }),
    );

    await tester.pumpWidget(
      MultiProvider(
        providers: [
          ChangeNotifierProvider<LocaleController>(
            create: (_) => LocaleController(),
          ),
          ChangeNotifierProvider<AuthService>(
            create: (_) => AuthService(api, tokens),
          ),
          ChangeNotifierProvider<CategoryService>(
            create: (_) => CategoryService(api),
          ),
        ],
        child: const MaterialApp(
          locale: Locale('en'),
          home: RegisterProView(),
        ),
      ),
    );
    L10n.code = 'en';
    await tester.pumpAndSettle();

    // Step 1: name, address, city. Nothing else, and it validates.
    expect(find.byType(TextFormField), findsNWidgets(3));
    await tester.tap(find.text('Continue'));
    await tester.pumpAndSettle();
    expect(find.text('Enter your address.'), findsOneWidget);
    expect(find.byType(DropdownButtonFormField<int>), findsNothing);

    final step1 = find.byType(TextFormField);
    await tester.enterText(step1.at(0), 'Youssef Alami');
    await tester.enterText(step1.at(1), '12 rue des Orangers');
    await tester.enterText(step1.at(2), 'Marrakech');
    await tester.tap(find.text('Continue'));
    await tester.pumpAndSettle();

    // Step 2: ONE drop-down with the website's trades, plus the experience.
    expect(find.byType(DropdownButtonFormField<int>), findsOneWidget);
    expect(find.byType(TextFormField), findsNWidgets(1));

    // The trade is required.
    await tester.tap(find.text('Continue'));
    await tester.pumpAndSettle();
    expect(find.text('Choose your trade.'), findsOneWidget);

    await tester.tap(find.byType(DropdownButtonFormField<int>));
    await tester.pumpAndSettle();
    expect(find.text('Electricians'), findsWidgets);
    expect(find.text('Plumbers'), findsWidgets);
    await tester.tap(find.text('Plumbers').last);
    await tester.pumpAndSettle();
    await tester.tap(find.text('Continue'));
    await tester.pumpAndSettle();

    // Step 3: e-mail, password, confirmation, and nothing about documents to
    // upload.
    expect(find.byType(TextFormField), findsNWidgets(3));
    expect(find.text('Create my account'), findsOneWidget);
    expect(find.textContaining('ID card'), findsNothing);
    expect(find.textContaining('Insurance'), findsNothing);
  });
}

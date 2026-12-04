import 'dart:convert';
import 'dart:io';
import 'dart:ui' as ui;

import 'package:bimyou_client/data/network/network_api_services.dart';
import 'package:bimyou_client/data/network/network_connectivity.dart';
import 'package:bimyou_client/l10n/l10n.dart';
import 'package:bimyou_client/l10n/locale_controller.dart';
import 'package:bimyou_client/models/property.dart';
import 'package:bimyou_client/pro/data/network/network_api_services.dart'
    as pro_net;
import 'package:bimyou_client/pro/data/network/network_connectivity.dart'
    as pro_conn;
import 'package:bimyou_client/pro/l10n/l10n.dart' as pro_l10n;
import 'package:bimyou_client/pro/l10n/locale_controller.dart' as pro_locale;
import 'package:bimyou_client/pro/models/user.dart' as pro_user;
import 'package:bimyou_client/pro/services/auth_service.dart' as pro_auth;
import 'package:bimyou_client/pro/services/auth_token_service.dart'
    as pro_token;
import 'package:bimyou_client/pro/services/booking_service.dart' as pro_booking;
import 'package:bimyou_client/pro/services/category_service.dart'
    as pro_category;
import 'package:bimyou_client/pro/services/earnings_service.dart';
import 'package:bimyou_client/pro/services/profile_service.dart' as pro_profile;
import 'package:bimyou_client/pro/services/property_service.dart'
    as pro_property;
import 'package:bimyou_client/pro/themes/theme.dart' as pro_theme;
import 'package:bimyou_client/pro/views/agent/agent_dashboard_view.dart';
import 'package:bimyou_client/pro/views/agent/agent_menu_view.dart';
import 'package:bimyou_client/pro/views/earnings/earnings_view.dart';
import 'package:bimyou_client/pro/views/properties/my_properties_view.dart';
import 'package:bimyou_client/pro/views/requests/requests_view.dart';
import 'package:bimyou_client/pro/views/services/my_services_view.dart';
import 'package:bimyou_client/pro/views/services/service_form_view.dart';
import 'package:bimyou_client/services/auth_service.dart';
import 'package:bimyou_client/services/auth_token_service.dart';
import 'package:bimyou_client/services/booking_service.dart';
import 'package:bimyou_client/services/property_service.dart';
import 'package:bimyou_client/themes/theme.dart';
import 'package:bimyou_client/views/bookings/booking_detail_view.dart';
import 'package:bimyou_client/views/bookings/bookings_view.dart';
import 'package:bimyou_client/views/properties/properties_view.dart';
import 'package:bimyou_client/views/properties/property_detail_view.dart';
import 'package:flutter/material.dart';
import 'package:flutter/rendering.dart';
import 'package:flutter/services.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:provider/provider.dart';

/// Main screens of the three spaces (client, professional, real-estate agent)
/// with realistic data, rendered at phone size in French and Arabic (RTL).
/// PNGs go to `build/previews/`; any layout overflow fails the test.
const _phone = Size(390, 844);

class _Online implements NetworkConnectivity {
  @override
  Future<bool> hasConnection() async => true;
}

class _ProOnline implements pro_conn.NetworkConnectivity {
  @override
  Future<bool> hasConnection() async => true;
}

Map<String, dynamic> _category(String name, String slug, int id) => {
  'id': id,
  'name': name,
  'slug': slug,
  'children': <dynamic>[],
};

Map<String, dynamic> _booking(int id, String status, String cat, String slug) =>
    {
      'id': id,
      'status': status,
      'description': 'Fuite sous l\'évier de la cuisine, intervention rapide.',
      'address': '12 rue Ibn Sina, Maarif, Casablanca',
      'scheduled_at': '2026-12-12T10:00:00Z',
      'created_at': '2026-12-01T09:00:00Z',
      'category': _category(cat, slug, id),
      'client': {
        'id': 5,
        'name': 'Sara Alaoui',
        'role': 'client',
        'status': 'active',
      },
      'tradesperson': {
        'id': 9,
        'name': 'Youssef Bennani',
        'role': 'tradesperson',
        'status': 'active',
      },
      'amount': 45000,
      'is_paid': false,
      'has_review': false,
    };

Map<String, dynamic> _property(int id, String listing, String type, int price) =>
    {
      'id': id,
      'slug': 'bien-$id',
      'title': listing == 'rent'
          ? 'Appartement lumineux à louer, Maarif'
          : 'Villa avec jardin, Californie',
      'description':
          'Bien rénové, proche des commodités, double exposition et grand séjour.',
      'listing_type': listing,
      'property_type': type,
      'status': 'published',
      'price': price,
      'currency': 'MAD',
      'city': 'Casablanca',
      'district': 'Maarif',
      'surface_m2': 120,
      'bedrooms': 3,
      'bathrooms': 2,
      'amenities': ['parking', 'elevator', 'terrace'],
      'contact': {
        'name': 'Imane Tazi',
        'agency_name': 'Atlas Immobilier',
        'phone': '+212600000000',
        'is_agent': true,
      },
    };

Map<String, dynamic> _service(int id, String cat, String slug, int price) => {
  'id': id,
  'category_id': id,
  'title': 'Dépannage $cat',
  'price_type': 'hourly',
  'base_price': price,
  'description': 'Intervention soignée, devis gratuit.',
  'city': 'Casablanca',
  'is_active': id.isOdd,
  'images': <dynamic>[],
  'category': _category(cat, slug, id),
};

http.Response _json(Object body) => http.Response(
  jsonEncode(body),
  200,
  headers: {'content-type': 'application/json'},
);

Future<http.Response> _route(http.Request request) async {
  final p = request.url.path;
  if (p.endsWith('/services/categories')) {
    return _json({
      'data': [
        _category('Plomberie', 'plumbing', 1),
        _category('Électricité', 'electricity', 2),
        _category('Peinture & décoration', 'painting-decoration', 3),
        _category('Nettoyage', 'cleaning', 4),
        _category('Jardinage', 'gardening', 5),
      ],
    });
  }
  if (p.endsWith('/agent/stats')) {
    return _json({
      'data': {
        'listings': {'total': 12, 'active': 8, 'pending': 2, 'sold': 1, 'rented': 1},
        'views_total': 1480,
        'contact_requests': 23,
        'interested_clients': 9,
        'favorites_received': 31,
        'reviews_count': 6,
        'rating_avg': 4.7,
        'visits': {'requested': 7, 'pending': 3, 'accepted': 3, 'declined': 1},
      },
    });
  }
  if (p.endsWith('/tradesperson/earnings')) {
    return _json({
      'data': [
        for (var i = 1; i <= 3; i++)
          {
            'id': i,
            'booking_id': i,
            'amount': 45000,
            'platform_fee': 4500,
            'payout_amount': 40500,
            'status': 'captured',
            'paid_at': '2026-12-0${i}T10:00:00Z',
            'booking': _booking(i, 'completed', 'Plomberie', 'plumbing'),
          },
      ],
      'meta': {'current_page': 1, 'last_page': 1},
    });
  }
  if (p.endsWith('/tradesperson/profile')) {
    return _json({
      'data': {
        'id': 1,
        'bio': 'Plombier certifié, 10 ans d\'expérience.',
        'city': 'Casablanca',
        'years_experience': 10,
        'verification_status': 'approved',
        'service_radius_km': 20,
        'rating_avg': 4.8,
        'jobs_completed': 64,
        'services': [
          _service(1, 'Plomberie', 'plumbing', 25000),
          _service(2, 'Électricité', 'electricity', 30000),
        ],
        'documents': <dynamic>[],
      },
    });
  }
  if (p.endsWith('/tradesperson/jobs') || p.contains('/tradesperson/jobs')) {
    return _json({
      'data': [
        _booking(11, 'pending', 'Plomberie', 'plumbing'),
        _booking(12, 'accepted', 'Électricité', 'electricity'),
        _booking(13, 'completed', 'Peinture & décoration', 'painting-decoration'),
      ],
    });
  }
  if (RegExp(r'/bookings/\d+$').hasMatch(p)) {
    return _json({'data': _booking(21, 'completed', 'Plomberie', 'plumbing')});
  }
  if (p.endsWith('/bookings')) {
    return _json({
      'data': [
        _booking(21, 'completed', 'Plomberie', 'plumbing'),
        _booking(22, 'pending', 'Électricité', 'electricity'),
        _booking(23, 'accepted', 'Nettoyage', 'cleaning'),
      ],
    });
  }
  if (RegExp(r'/properties/\d+$').hasMatch(p)) {
    return _json({'data': _property(31, 'sale', 'villa', 250000000)});
  }
  if (p.endsWith('/properties')) {
    return _json({
      'data': [
        _property(31, 'sale', 'villa', 250000000),
        _property(32, 'rent', 'apartment', 650000),
        _property(33, 'sale', 'apartment', 98000000),
      ],
      'meta': {'current_page': 1, 'last_page': 1},
    });
  }
  return _json({'data': <dynamic>[]});
}

Future<void> _shot(WidgetTester tester, GlobalKey key, String name) async {
  await tester.runAsync(() async {
    final boundary =
        key.currentContext!.findRenderObject()! as RenderRepaintBoundary;
    final image = await boundary.toImage(pixelRatio: 2);
    final bytes = await image.toByteData(format: ui.ImageByteFormat.png);
    final file = File('build/previews/$name.png');
    await file.parent.create(recursive: true);
    await file.writeAsBytes(bytes!.buffer.asUint8List());
  });
}

Widget _app(GlobalKey key, String lang, Widget home, {bool pro = false}) {
  final locale = Locale(lang);
  return RepaintBoundary(
    key: key,
    child: MaterialApp(
      debugShowCheckedModeBanner: false,
      locale: locale,
      supportedLocales: const [Locale('fr'), Locale('en'), Locale('ar')],
      localizationsDelegates: const [
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],
      theme: pro
          ? pro_theme.AppTheme.forLocale(locale)
          : AppTheme.forLocale(locale),
      home: home,
    ),
  );
}

Future<void> _settle(WidgetTester tester) async {
  for (var n = 0; n < 4; n++) {
    await tester.runAsync(
      () => Future<void>.delayed(const Duration(milliseconds: 250)),
    );
    await tester.pump(const Duration(milliseconds: 250));
  }
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  setUpAll(() async {
    final root =
        Platform.environment['FLUTTER_ROOT'] ?? '/Users/jb/development/flutter';
    final icons = File(
      '$root/bin/cache/artifacts/material_fonts/MaterialIcons-Regular.otf',
    );
    if (icons.existsSync()) {
      final loader = FontLoader('MaterialIcons')
        ..addFont(Future.value(ByteData.sublistView(icons.readAsBytesSync())));
      await loader.load();
    }
  });

  setUp(() {
    FlutterSecureStorage.setMockInitialValues({});
  });

  for (final lang in ['fr', 'ar', 'en']) {
    group('main screens in $lang', () {
      setUp(() {
        L10n.code = lang;
        pro_l10n.L10n.code = lang;
      });

      Future<void> setSize(WidgetTester tester) async {
        tester.view.physicalSize = _phone;
        tester.view.devicePixelRatio = 1;
        addTearDown(tester.view.reset);
      }

      testWidgets('client: bookings, booking detail, listings, listing detail', (
        tester,
      ) async {
        await setSize(tester);
        final tokens = AuthTokenService();
        final api = NetworkApiServices(
          connectivity: _Online(),
          client: MockClient(_route),
        );
        final bookings = BookingService(api, tokens);
        final properties = PropertyService(api, tokens);
        final auth = AuthService(api, tokens);
        await bookings.loadBookings();
        await bookings.loadBooking(21);
        await properties.load(const PropertyQuery());

        final Map<String, Widget Function()> screens = {
          'client_bookings': () => const BookingsView(),
          'client_booking_detail': () =>
              const BookingDetailView(bookingId: 21),
          'client_properties': () => const PropertiesView(),
          'client_property_detail': () => PropertyDetailView(
            propertyId: 31,
            initial: Property.fromJson(
              _property(31, 'sale', 'villa', 250000000),
            ),
          ),
        };
        for (final entry in screens.entries) {
          final key = GlobalKey();
          await tester.pumpWidget(
            MultiProvider(
              providers: [
                ChangeNotifierProvider<LocaleController>(
                  create: (_) => LocaleController(),
                ),
                ChangeNotifierProvider<AuthService>.value(value: auth),
                ChangeNotifierProvider<BookingService>.value(value: bookings),
                ChangeNotifierProvider<PropertyService>.value(
                  value: properties,
                ),
              ],
              child: _app(key, lang, entry.value()),
            ),
          );
          await _settle(tester);
          expect(tester.takeException(), isNull, reason: entry.key);
          await _shot(tester, key, '${entry.key}_$lang');
        }
      });

      testWidgets('professional: requests, services, service form, earnings', (
        tester,
      ) async {
        await setSize(tester);
        final tokens = pro_token.AuthTokenService();
        final api = pro_net.NetworkApiServices(
          connectivity: _ProOnline(),
          client: MockClient(_route),
        );
        final bookings = pro_booking.BookingService(api, tokens);
        final profile = pro_profile.ProfileService(api, tokens);
        final earnings = EarningsService(api, tokens);
        final categories = pro_category.CategoryService(api);
        final auth = pro_auth.AuthService(api, tokens);
        await bookings.loadJobs();
        await profile.load();
        await earnings.load();

        final Map<String, Widget Function()> screens = {
          'pro_requests': () => const RequestsView(),
          'pro_services': () => const MyServicesView(),
          'pro_service_form': () => const ServiceFormView(),
          'pro_earnings': () => const EarningsView(),
        };
        for (final entry in screens.entries) {
          final key = GlobalKey();
          await tester.pumpWidget(
            MultiProvider(
              providers: [
                ChangeNotifierProvider<pro_locale.LocaleController>(
                  create: (_) => pro_locale.LocaleController(),
                ),
                ChangeNotifierProvider<pro_auth.AuthService>.value(
                  value: auth,
                ),
                ChangeNotifierProvider<pro_booking.BookingService>.value(
                  value: bookings,
                ),
                ChangeNotifierProvider<pro_profile.ProfileService>.value(
                  value: profile,
                ),
                ChangeNotifierProvider<EarningsService>.value(value: earnings),
                ChangeNotifierProvider<pro_category.CategoryService>.value(
                  value: categories,
                ),
              ],
              child: _app(
                key,
                lang,
                Scaffold(
                  appBar: AppBar(),
                  body: entry.value(),
                ),
                pro: true,
              ),
            ),
          );
          await _settle(tester);
          expect(tester.takeException(), isNull, reason: entry.key);
          await _shot(tester, key, '${entry.key}_$lang');
        }
      });

      testWidgets('agent: dashboard, listings, menu', (tester) async {
        await setSize(tester);
        await http.runWithClient(() async {
          final tokens = pro_token.AuthTokenService();
          final api = pro_net.NetworkApiServices(
            connectivity: _ProOnline(),
            client: MockClient(_route),
          );
          final properties = pro_property.PropertyService(api, tokens);
          final auth = pro_auth.AuthService(api, tokens)
            ..currentUser = pro_user.BimyouUser(
              id: 3,
              name: 'Imane Tazi',
              email: 'imane@example.com',
              phone: '+212600000000',
              role: 'agent',
              status: 'active',
            );
          await properties.load();

          final Map<String, Widget Function()> screens = {
            'agent_dashboard': () => const AgentDashboardView(),
            'agent_listings': () => const MyPropertiesView(),
            'agent_menu': () => const AgentMenuView(),
          };
          for (final entry in screens.entries) {
            final key = GlobalKey();
            await tester.pumpWidget(
              MultiProvider(
                providers: [
                  ChangeNotifierProvider<pro_locale.LocaleController>(
                    create: (_) => pro_locale.LocaleController(),
                  ),
                  ChangeNotifierProvider<pro_auth.AuthService>.value(
                    value: auth,
                  ),
                  ChangeNotifierProvider<pro_property.PropertyService>.value(
                    value: properties,
                  ),
                ],
                child: _app(
                  key,
                  lang,
                  Scaffold(appBar: AppBar(), body: entry.value()),
                  pro: true,
                ),
              ),
            );
            await _settle(tester);
            expect(tester.takeException(), isNull, reason: entry.key);
            await _shot(tester, key, '${entry.key}_$lang');
          }
        }, () => MockClient(_route));
      });
    });
  }
}

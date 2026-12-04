import 'dart:convert';
import 'dart:io';
import 'dart:ui' as ui;

import 'package:bimyou_client/data/network/network_api_services.dart';
import 'package:bimyou_client/data/network/network_connectivity.dart';
import 'package:bimyou_client/l10n/l10n.dart';
import 'package:bimyou_client/l10n/locale_controller.dart';
import 'package:bimyou_client/models/service_category.dart';
import 'package:bimyou_client/models/tradesperson_service.dart';
import 'package:bimyou_client/models/user.dart';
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
import 'package:bimyou_client/pro/services/dashboard_service.dart'
    as pro_dashboard;
import 'package:bimyou_client/pro/services/earnings_service.dart';
import 'package:bimyou_client/pro/services/message_service.dart' as pro_message;
import 'package:bimyou_client/pro/services/profile_service.dart' as pro_profile;
import 'package:bimyou_client/pro/services/property_service.dart'
    as pro_property;
import 'package:bimyou_client/pro/themes/agent_colors.dart';
import 'package:bimyou_client/pro/themes/theme.dart' as pro_theme;
import 'package:bimyou_client/pro/views/chat/chat_view.dart' as pro_chat;
import 'package:bimyou_client/pro/views/dashboard/dashboard_view.dart';
import 'package:bimyou_client/pro/views/profile/profile_view.dart'
    as pro_profile_view;
import 'package:bimyou_client/pro/views/properties/property_form_view.dart';
import 'package:bimyou_client/pro/views/properties/property_inquiries_view.dart';
import 'package:bimyou_client/services/auth_service.dart';
import 'package:bimyou_client/services/auth_token_service.dart';
import 'package:bimyou_client/services/booking_service.dart';
import 'package:bimyou_client/services/category_service.dart';
import 'package:bimyou_client/services/discovery_service.dart';
import 'package:bimyou_client/services/favorite_service.dart';
import 'package:bimyou_client/services/message_service.dart';
import 'package:bimyou_client/services/profile_service.dart';
import 'package:bimyou_client/services/property_service.dart';
import 'package:bimyou_client/shared/agents/agent_detail_view.dart';
import 'package:bimyou_client/shared/chat/chat_inbox_view.dart';
import 'package:bimyou_client/shared/chat/chat_models.dart';
import 'package:bimyou_client/shared/chat/chat_thread_view.dart';
import 'package:bimyou_client/shared/favorites/favorites_hub_view.dart';
import 'package:bimyou_client/shared/reviews/reviews_view.dart';
import 'package:bimyou_client/shared/shared_nav.dart';
import 'package:bimyou_client/themes/theme.dart';
import 'package:bimyou_client/views/booking/booking_form_view.dart';
import 'package:bimyou_client/views/chat/chat_view.dart' as client_chat;
import 'package:bimyou_client/views/discovery/tradesperson_profile_view.dart';
import 'package:bimyou_client/views/profile/profile_view.dart'
    as client_profile_view;
import 'package:flutter/material.dart';
import 'package:flutter/rendering.dart';
import 'package:flutter/services.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:provider/provider.dart';

/// Second batch of phone-size previews (390 x 844): messaging, favourites,
/// profile and settings, professional and agent pages, reviews, booking form,
/// listing form, visit requests and the professional dashboard, in French,
/// Arabic (right-to-left) and English. PNGs go to `build/previews/`; a layout
/// overflow fails the test of that screen.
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

Map<String, dynamic> _service(int id, String cat, String slug, int price) => {
  'id': id,
  'category_id': id,
  'title': 'Dépannage $cat',
  'price_type': 'hourly',
  'base_price': price,
  'description': 'Intervention soignée, devis gratuit.',
  'city': 'Casablanca',
  'is_active': true,
  'images': <dynamic>[],
  'category': _category(cat, slug, id),
};

Map<String, dynamic> _review(int id, int rating, String comment) => {
  'id': id,
  'booking_id': id,
  'rating': rating,
  'comment': comment,
  'verified': true,
  'client': {'id': 5, 'name': 'Sara Alaoui'},
  'created_at': '2026-11-2${id}T10:00:00Z',
};

Map<String, dynamic> _message(int id, int sender, String body) => {
  'id': id,
  'booking_id': 21,
  'sender_id': sender,
  'body': body,
  'created_at': '2026-12-03T1$id:00:00Z',
};

Map<String, dynamic> _chatMessage(int id, bool mine, String body) => {
  'id': id,
  'is_mine': mine,
  'body': body,
  'read_at': mine ? '2026-12-03T10:05:00Z' : null,
  'created_at': '2026-12-03T10:0$id:00Z',
};

Map<String, dynamic> _conversation(
  int id,
  String name,
  String kind,
  String subtitle,
  String last,
  int unread,
) => {
  'id': id,
  'person': {
    'id': id + 10,
    'name': name,
    'kind': kind,
    'subtitle': subtitle,
    'city': 'Casablanca',
  },
  'last_message': {'body': last, 'is_mine': unread == 0, 'has_attachment': false},
  'last_message_at': '2026-12-03T1$id:30:00Z',
  'unread_count': unread,
};

http.Response _json(Object body) => http.Response(
  jsonEncode(body),
  200,
  headers: {'content-type': 'application/json'},
);

final _reviewsPayload = {
  'data': [
    _review(1, 5, 'Travail soigné et ponctuel, je recommande vivement.'),
    _review(2, 4, 'Très professionnel, un peu de retard mais résultat parfait.'),
    _review(3, 5, 'Parfait.'),
  ],
  'meta': {
    'current_page': 1,
    'last_page': 1,
    'total': 3,
    'rating_avg': 4.7,
  },
};

Future<http.Response> _route(http.Request request) async {
  final p = request.url.path;
  if (p.endsWith('/chat/people')) return _json({'data': <dynamic>[]});
  if (RegExp(r'/chat/conversations/\d+/messages$').hasMatch(p)) {
    return _json({
      'data': [
        _chatMessage(1, false, 'Bonjour, je suis disponible demain matin.'),
        _chatMessage(2, true, 'Parfait, à 10h cela me convient.'),
        _chatMessage(3, false, 'Très bien, à demain !'),
      ],
      'meta': {'other_last_read_id': 2},
    });
  }
  if (p.endsWith('/chat/conversations')) {
    return _json({
      'data': [
        _conversation(1, 'Youssef Bennani', 'professional', 'Plombier',
            'Très bien, à demain !', 2),
        _conversation(2, 'Imane Tazi', 'agent', 'Atlas Immobilier',
            'La visite est confirmée pour samedi.', 0),
        _conversation(3, 'Sara Alaoui', 'client', '', 'Merci beaucoup', 0),
      ],
    });
  }
  if (p.endsWith('/favorites/ids')) {
    return _json({'data': {'agent': <dynamic>[]}});
  }
  if (p.endsWith('/favorites')) {
    return _json({
      'data': {
        'services': [
          {
            'id': 1,
            'title': 'Dépannage Plomberie',
            'tradesperson': {'id': 9, 'name': 'Youssef Bennani'},
            'total_price': 27500,
          },
        ],
        'professionals': [
          {'id': 9, 'name': 'Youssef Bennani', 'city': 'Casablanca'},
          {'id': 10, 'name': 'Karim Idrissi', 'city': 'Rabat'},
        ],
        'properties': [
          {
            'id': 31,
            'title': 'Villa avec jardin, Californie',
            'price': 250000000,
            'currency': 'MAD',
            'city': 'Casablanca',
          },
        ],
        'agents': [
          {
            'id': 3,
            'name': 'Imane Tazi',
            'agency_name': 'Atlas Immobilier',
            'city': 'Casablanca',
          },
        ],
      },
    });
  }
  if (p.endsWith('/notifications/preferences')) {
    return _json({
      'data': {'push_enabled': true},
    });
  }
  if (RegExp(r'/(agents|tradespeople)/\d+/reviews$').hasMatch(p)) {
    return _json(_reviewsPayload);
  }
  if (RegExp(r'/agents/\d+$').hasMatch(p)) {
    return _json({
      'data': {
        'id': 3,
        'name': 'Imane Tazi',
        'agency_name': 'Atlas Immobilier',
        'city': 'Casablanca',
        'bio':
            'Agente immobilière depuis 8 ans, spécialisée dans les appartements et les villas de Casablanca.',
        'rating_avg': 4.7,
        'reviews_count': 6,
        'phone': '+212600000000',
        'whatsapp': '212600000000',
      },
    });
  }
  if (RegExp(r'/tradespeople/\d+$').hasMatch(p)) {
    return _json({
      'data': {
        'id': 9,
        'name': 'Youssef Bennani',
        'city': 'Casablanca',
        'bio': 'Plombier certifié, 10 ans d\'expérience.',
        'years_experience': 10,
        'rating_avg': 4.8,
        'jobs_completed': 64,
        'service_radius_km': 20,
        'verification_status': 'approved',
        'is_favorite': false,
        'services': [
          _service(1, 'Plomberie', 'plumbing', 25000),
          _service(2, 'Électricité', 'electricity', 30000),
        ],
        'portfolio': <dynamic>[],
      },
      'reviews': _reviewsPayload,
    });
  }
  if (RegExp(r'/bookings/\d+/messages$').hasMatch(p)) {
    return _json({
      'data': [
        _message(1, 5, 'Bonjour, pouvez-vous passer demain à 10h ?'),
        _message(2, 9, 'Bonjour, oui sans problème.'),
        _message(3, 5, 'Merci, à demain.'),
      ],
    });
  }
  if (p.endsWith('/client/profile')) {
    return _json({
      'data': {
        'id': 1,
        'default_address': '12 rue Ibn Sina, Maarif',
        'default_city': 'Casablanca',
      },
    });
  }
  if (p.endsWith('/tradesperson/dashboard')) {
    return _json({
      'data': {
        'property_inquiries': 3,
        'profile_steps': [
          {'key': 'photo', 'done': true},
          {'key': 'bio', 'done': true},
          {'key': 'city', 'done': true},
          {'key': 'mission', 'done': true},
          {'key': 'portfolio', 'done': false},
        ],
      },
    });
  }
  if (p.endsWith('/tradesperson/stats')) {
    return _json({
      'data': {
        'revenue': {
          'period': 405000,
          'total': 1215000,
          'today': 0,
          'month': 405000,
          'year': 1215000,
        },
        'bookings': {
          'total': 14,
          'pending': 2,
          'confirmed': 3,
          'completed': 8,
          'cancelled': 1,
        },
        'series': {
          'revenue': [
            {'label': 'S1', 'value': 120000},
            {'label': 'S2', 'value': 90000},
            {'label': 'S3', 'value': 210000},
            {'label': 'S4', 'value': 160000},
          ],
          'bookings': [
            {'label': 'S1', 'value': 3},
            {'label': 'S2', 'value': 2},
            {'label': 'S3', 'value': 5},
            {'label': 'S4', 'value': 4},
          ],
        },
        'rating_avg': 4.8,
        'reviews_count': 12,
      },
    });
  }
  if (p.contains('/tradesperson/jobs')) {
    return _json({
      'data': [
        {
          'id': 11,
          'status': 'pending',
          'description': 'Fuite sous l\'évier de la cuisine.',
          'address': '12 rue Ibn Sina, Maarif, Casablanca',
          'scheduled_at': '2026-12-12T10:00:00Z',
          'created_at': '2026-12-01T09:00:00Z',
          'category': _category('Plomberie', 'plumbing', 1),
          'client': {
            'id': 5,
            'name': 'Sara Alaoui',
            'role': 'client',
            'status': 'active',
          },
        },
        {
          'id': 12,
          'status': 'accepted',
          'description': 'Changer le tableau électrique.',
          'address': '5 avenue Hassan II, Rabat',
          'scheduled_at': '2026-12-14T15:00:00Z',
          'created_at': '2026-12-02T09:00:00Z',
          'category': _category('Électricité', 'electricity', 2),
          'client': {
            'id': 6,
            'name': 'Omar Lahlou',
            'role': 'client',
            'status': 'active',
          },
        },
      ],
    });
  }
  if (p.endsWith('/tradesperson/earnings')) {
    return _json({
      'data': [
        {
          'id': 1,
          'booking_id': 1,
          'amount': 45000,
          'platform_fee': 4500,
          'payout_amount': 40500,
          'status': 'captured',
          'paid_at': '2026-12-01T10:00:00Z',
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
        'services': [_service(1, 'Plomberie', 'plumbing', 25000)],
        'documents': <dynamic>[],
      },
    });
  }
  if (p.contains('inquiries')) {
    return _json({
      'data': [
        {
          'id': 1,
          'property_id': 31,
          'property_title': 'Villa avec jardin, Californie',
          'type': 'visit',
          'name': 'Sara Alaoui',
          'phone': '+212611111111',
          'message': 'Bonjour, je souhaite visiter la villa ce week-end.',
          'status': 'new',
          'preferred_at': '2026-12-12T11:00:00Z',
          'created_at': '2026-12-03T09:00:00Z',
        },
        {
          'id': 2,
          'property_id': 32,
          'property_title': 'Appartement lumineux à louer, Maarif',
          'type': 'message',
          'name': 'Omar Lahlou',
          'message': 'Le loyer est-il négociable ?',
          'status': 'read',
          'created_at': '2026-12-02T09:00:00Z',
        },
        {
          'id': 3,
          'property_id': 33,
          'property_title': 'Appartement, Gauthier',
          'type': 'visit',
          'name': 'Nadia Berrada',
          'message': 'Visite confirmée.',
          'status': 'accepted',
          'scheduled_at': '2026-12-10T16:00:00Z',
          'created_at': '2026-12-01T09:00:00Z',
        },
      ],
      'meta': {'current_page': 1, 'last_page': 1},
    });
  }
  if (p.endsWith('/services/categories')) {
    return _json({
      'data': [
        _category('Plomberie', 'plumbing', 1),
        _category('Électricité', 'electricity', 2),
        _category('Nettoyage', 'cleaning', 4),
      ],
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
  for (var n = 0; n < 5; n++) {
    await tester.runAsync(
      () => Future<void>.delayed(const Duration(milliseconds: 250)),
    );
    await tester.pump(const Duration(milliseconds: 250));
  }
}

/// A tab of the shell has no Scaffold of its own: give it one.
Widget _tab(Widget child) =>
    Scaffold(body: SafeArea(bottom: false, child: child));

const _nav = SharedNav(openProfessional: _noOpen, openProperty: _noOpen);
void _noOpen(BuildContext context, int id) {}

class _Screen {
  const _Screen(this.name, this.build);
  final String name;
  final Widget Function() build;
}

/// Inbox with the "New conversation" sheet already open.
class _InboxWithPicker extends StatefulWidget {
  const _InboxWithPicker();

  @override
  State<_InboxWithPicker> createState() => _InboxWithPickerState();
}

class _InboxWithPickerState extends State<_InboxWithPicker> {
  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) startNewConversation(context);
    });
  }

  @override
  Widget build(BuildContext context) => const ChatInboxView();
}

final _clientScreens = <_Screen>[
  _Screen('client_chat_inbox', () => const ChatInboxView()),
  _Screen('client_chat_new', () => const _InboxWithPicker()),
  _Screen(
    'client_chat_thread',
    () => ChatThreadView(
      conversationId: 1,
      person: ChatPerson(
        id: 11,
        name: 'Youssef Bennani',
        kind: 'professional',
        subtitle: 'Plombier',
        city: 'Casablanca',
      ),
    ),
  ),
  _Screen(
    'client_booking_chat',
    () => const client_chat.ChatView(
      bookingId: 21,
      counterpartName: 'Youssef Bennani',
    ),
  ),
  _Screen('client_favorites', () => const FavoritesHubView(nav: _nav)),
  _Screen('client_profile', () => const client_profile_view.ProfileView()),
  _Screen(
    'client_pro_profile',
    () => const TradespersonProfileView(userId: 9),
  ),
  _Screen(
    'client_agent_detail',
    () => const AgentDetailView(agentId: 3, nav: _nav),
  ),
  _Screen('client_reviews', () => const ReviewsView(userId: 9, agent: false)),
  _Screen(
    'client_booking_form',
    () => BookingFormView(
      tradespersonId: 9,
      tradespersonName: 'Youssef Bennani',
      services: [
        TradespersonService(
          id: 1,
          categoryId: 1,
          title: 'Dépannage Plomberie',
          priceType: 'hourly',
          basePrice: 25000,
          category: ServiceCategory(
            id: 1,
            name: 'Plomberie',
            slug: 'plumbing',
          ),
        ),
        TradespersonService(
          id: 2,
          categoryId: 2,
          title: 'Installation électrique',
          priceType: 'fixed',
          basePrice: 80000,
          category: ServiceCategory(
            id: 2,
            name: 'Électricité',
            slug: 'electricity',
          ),
        ),
      ],
    ),
  ),
];

final _proScreens = <_Screen>[
  _Screen('pro_dashboard', () => _tab(const DashboardView())),
  _Screen(
    'pro_booking_chat',
    () => const pro_chat.ChatView(
      bookingId: 11,
      counterpartName: 'Sara Alaoui',
    ),
  ),
  _Screen(
    'pro_profile',
    () => _tab(const pro_profile_view.ProfileView()),
  ),
  _Screen('pro_reviews', () => const ReviewsView(userId: 9, agent: false)),
  _Screen('agent_listing_form', () => const PropertyFormView()),
  _Screen('agent_visit_requests', () => const PropertyInquiriesView()),
  _Screen(
    'agent_reviews',
    () => const ReviewsView(
      userId: 3,
      agent: true,
      accent: AgentColors.primary,
      accentSoft: AgentColors.soft,
    ),
  ),
];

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
    group('more screens in $lang', () {
      setUp(() {
        L10n.code = lang;
        pro_l10n.L10n.code = lang;
      });

      for (final screen in _clientScreens) {
        testWidgets('client ${screen.name}', (tester) async {
          tester.view.physicalSize = _phone;
          tester.view.devicePixelRatio = 1;
          addTearDown(tester.view.reset);

          await http.runWithClient(() async {
            final tokens = AuthTokenService();
            await tokens.save('test-token');
            final api = NetworkApiServices(
              connectivity: _Online(),
              client: MockClient(_route),
            );
            final auth = AuthService(api, tokens)
              ..currentUser = BimyouUser(
                id: 5,
                name: 'Sara Alaoui',
                email: 'sara@example.com',
                phone: '+212611111111',
                role: 'client',
                status: 'active',
              );
            final key = GlobalKey();
            await tester.pumpWidget(
              MultiProvider(
                providers: [
                  ChangeNotifierProvider<LocaleController>(
                    create: (_) => LocaleController(),
                  ),
                  ChangeNotifierProvider<AuthTokenService>.value(
                    value: tokens,
                  ),
                  ChangeNotifierProvider<AuthService>.value(value: auth),
                  ChangeNotifierProvider<BookingService>(
                    create: (_) => BookingService(api, tokens),
                  ),
                  ChangeNotifierProvider<PropertyService>(
                    create: (_) => PropertyService(api, tokens),
                  ),
                  ChangeNotifierProvider<ProfileService>(
                    create: (_) => ProfileService(api, tokens),
                  ),
                  ChangeNotifierProvider<DiscoveryService>(
                    create: (_) => DiscoveryService(api),
                  ),
                  ChangeNotifierProvider<FavoriteService>(
                    create: (_) => FavoriteService(api, tokens),
                  ),
                  ChangeNotifierProvider<MessageService>(
                    create: (_) => MessageService(api, tokens),
                  ),
                  ChangeNotifierProvider<CategoryService>(
                    create: (_) => CategoryService(api),
                  ),
                ],
                child: _app(key, lang, screen.build()),
              ),
            );
            await _settle(tester);
            expect(tester.takeException(), isNull, reason: screen.name);
            await _shot(tester, key, '${screen.name}_$lang');
            // Dispose the tree so polling timers of the chat are cancelled.
            await tester.pumpWidget(const SizedBox());
            await tester.pump();
          }, () => MockClient(_route));
        });
      }

      for (final screen in _proScreens) {
        testWidgets('pro ${screen.name}', (tester) async {
          tester.view.physicalSize = _phone;
          tester.view.devicePixelRatio = 1;
          addTearDown(tester.view.reset);

          await http.runWithClient(() async {
            final tokens = pro_token.AuthTokenService();
            await tokens.save('test-token');
            final api = pro_net.NetworkApiServices(
              connectivity: _ProOnline(),
              client: MockClient(_route),
            );
            final isAgent = screen.name.startsWith('agent_');
            final auth = pro_auth.AuthService(api, tokens)
              ..currentUser = pro_user.BimyouUser(
                id: isAgent ? 3 : 9,
                name: isAgent ? 'Imane Tazi' : 'Youssef Bennani',
                email: 'pro@example.com',
                phone: '+212600000000',
                role: isAgent ? 'agent' : 'tradesperson',
                status: 'active',
              );
            final bookings = pro_booking.BookingService(api, tokens);
            final profile = pro_profile.ProfileService(api, tokens);
            final earnings = EarningsService(api, tokens);
            final dashboard = pro_dashboard.DashboardService(api, tokens);
            if (screen.name == 'pro_dashboard' ||
                screen.name == 'pro_profile') {
              await bookings.loadJobs();
              await profile.load();
              await earnings.load();
              await dashboard.load();
            }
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
                  ChangeNotifierProvider<EarningsService>.value(
                    value: earnings,
                  ),
                  ChangeNotifierProvider<pro_dashboard.DashboardService>.value(
                    value: dashboard,
                  ),
                  ChangeNotifierProvider<pro_category.CategoryService>(
                    create: (_) => pro_category.CategoryService(api),
                  ),
                  ChangeNotifierProvider<pro_message.MessageService>(
                    create: (_) => pro_message.MessageService(api, tokens),
                  ),
                  ChangeNotifierProvider<pro_property.PropertyService>(
                    create: (_) => pro_property.PropertyService(api, tokens),
                  ),
                  ChangeNotifierProvider<pro_property.PropertyInquiryService>(
                    create: (_) =>
                        pro_property.PropertyInquiryService(api, tokens),
                  ),
                ],
                child: _app(key, lang, screen.build(), pro: true),
              ),
            );
            await _settle(tester);
            expect(tester.takeException(), isNull, reason: screen.name);
            await _shot(tester, key, '${screen.name}_$lang');
            await tester.pumpWidget(const SizedBox());
            await tester.pump();
          }, () => MockClient(_route));
        });
      }
    });
  }
}

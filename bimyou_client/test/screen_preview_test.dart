import 'dart:convert';
import 'dart:io';
import 'dart:ui' as ui;

import 'package:bimyou_client/app/onboarding_view.dart';
import 'package:bimyou_client/app/role_choice_view.dart';
import 'package:bimyou_client/data/network/network_api_services.dart';
import 'package:bimyou_client/data/network/network_connectivity.dart';
import 'package:bimyou_client/l10n/l10n.dart';
import 'package:bimyou_client/l10n/locale_controller.dart';
import 'package:bimyou_client/pro/data/network/network_api_services.dart'
    as pro_net;
import 'package:bimyou_client/pro/data/network/network_connectivity.dart'
    as pro_conn;
import 'package:bimyou_client/pro/l10n/l10n.dart' as pro_l10n;
import 'package:bimyou_client/pro/l10n/locale_controller.dart' as pro_locale;
import 'package:bimyou_client/pro/services/auth_service.dart' as pro_auth;
import 'package:bimyou_client/pro/services/auth_token_service.dart'
    as pro_token;
import 'package:bimyou_client/pro/services/category_service.dart'
    as pro_category;
import 'package:bimyou_client/pro/themes/theme.dart' as pro_theme;
import 'package:bimyou_client/pro/views/auth/login_view.dart' as pro_login;
import 'package:bimyou_client/pro/views/auth/register_agent_view.dart';
import 'package:bimyou_client/pro/views/auth/register_pro_view.dart';
import 'package:bimyou_client/services/auth_service.dart';
import 'package:bimyou_client/services/category_service.dart';
import 'package:bimyou_client/services/marketing_service.dart';
import 'package:bimyou_client/views/home/home_view.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:bimyou_client/shared/ui/category_glyph.dart';
import 'package:bimyou_client/shared/ui/category_icon_data.dart';
import 'package:bimyou_client/shared/ui/ui_kit.dart';
import 'package:bimyou_client/utils/components/app_bottom_bar.dart';
import 'package:bimyou_client/services/auth_token_service.dart';
import 'package:bimyou_client/themes/theme.dart';
import 'package:bimyou_client/views/auth/login_view.dart';
import 'package:bimyou_client/views/auth/register_view.dart';
import 'package:flutter/material.dart';
import 'package:flutter/rendering.dart';
import 'package:flutter/services.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:provider/provider.dart';

class _Online implements NetworkConnectivity {
  @override
  Future<bool> hasConnection() async => true;
}

class _ProOnline implements pro_conn.NetworkConnectivity {
  @override
  Future<bool> hasConnection() async => true;
}

/// Renders real screens at phone size and writes PNGs to `build/previews/`,
/// so the design can be looked at without a phone. It also fails on any layout
/// overflow or missing font, in French and in Arabic (right-to-left).
const _phone = Size(390, 844);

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
      theme: pro ? pro_theme.AppTheme.forLocale(locale) : AppTheme.forLocale(locale),
      home: home,
    ),
  );
}

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();

  setUpAll(() async {
    // Real icons in the previews (tests otherwise draw boxes for them).
    final root = Platform.environment['FLUTTER_ROOT'] ?? '/Users/jb/development/flutter';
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

  test('the two onboarding photos are the supplied files and decode', () async {
    for (final entry in {
      'assets/images/onboarding/electricity.webp': 1600,
      'assets/images/onboarding/plombie.jpeg': 335,
    }.entries) {
      final data = await rootBundle.load(entry.key);
      final codec = await ui.instantiateImageCodec(
        data.buffer.asUint8List(),
      );
      final frame = await codec.getNextFrame();
      expect(frame.image.width, entry.value, reason: entry.key);
    }
  });

  for (final lang in ['fr', 'ar']) {
    group('screens in $lang', () {
      setUp(() {
        L10n.code = lang;
        pro_l10n.L10n.code = lang;
      });

      Future<void> setSize(WidgetTester tester) async {
        tester.view.physicalSize = _phone;
        tester.view.devicePixelRatio = 1;
        addTearDown(tester.view.reset);
      }

      testWidgets('client home with the categories of the site', (tester) async {
        await setSize(tester);
        const names = {
          'plumbing': 'Plomberie',
          'electricity': 'Électricité',
          'painting-decoration': 'Peinture & décoration',
          'carpentry': 'Menuiserie',
          'cleaning': 'Nettoyage',
          'gardening': 'Jardinage',
          'aluminium-glass': 'Aluminium & verre',
          'land-houses-for-sale': 'Terrains et maisons',
        };
        final api = NetworkApiServices(
          connectivity: _Online(),
          client: MockClient((request) async {
            final body = request.url.path.contains('categories')
                ? {
                    'data': [
                      for (final e in names.entries.indexed)
                        {
                          'id': e.$1 + 1,
                          'slug': e.$2.key,
                          'name': e.$2.value,
                          'children': [],
                        },
                    ],
                  }
                : {'data': []};
            return http.Response(
              jsonEncode(body),
              200,
              headers: {'content-type': 'application/json'},
            );
          }),
        );
        final key = GlobalKey();
        await tester.pumpWidget(
          MultiProvider(
            providers: [
              ChangeNotifierProvider<LocaleController>(
                create: (_) => LocaleController(),
              ),
              ChangeNotifierProvider<CategoryService>(
                create: (_) => CategoryService(api),
              ),
              ChangeNotifierProvider<MarketingService>(
                create: (_) => MarketingService(api),
              ),
            ],
            child: _app(key, lang, const HomeView()),
          ),
        );
        for (var n = 0; n < 4; n++) {
          await tester.runAsync(
            () => Future<void>.delayed(const Duration(milliseconds: 300)),
          );
          await tester.pump(const Duration(milliseconds: 300));
        }
        expect(tester.takeException(), isNull);
        await _shot(tester, key, 'client_home_$lang');
        await tester.pumpWidget(const SizedBox());
      });

      testWidgets('category grid and bottom bar', (tester) async {
        await setSize(tester);
        final key = GlobalKey();
        await tester.pumpWidget(
          ChangeNotifierProvider<LocaleController>(
            create: (_) => LocaleController(),
            child: _app(
              key,
              lang,
              Scaffold(
                body: ListView(
                  padding: const EdgeInsets.all(20),
                  children: [
                    const UiSectionHeader(title: 'Catégories'),
                    const SizedBox(height: 12),
                    UiCard(
                      child: GridView.count(
                        crossAxisCount: 4,
                        shrinkWrap: true,
                        physics: const NeverScrollableScrollPhysics(),
                        childAspectRatio: 0.78,
                        children: [
                          for (final kind in kCategoryIconPaths.keys)
                            CategoryTile(
                              label: kind,
                              kind: kind,
                              onTap: () {},
                            ),
                        ],
                      ),
                    ),
                  ],
                ),
                bottomNavigationBar: AppBottomBar(
                  currentIndex: 0,
                  onSelected: (_) {},
                  items: const [
                    AppBottomBarItem(icon: Icons.home_outlined, activeIcon: Icons.home_rounded, label: 'Accueil'),
                    AppBottomBarItem(icon: Icons.handyman_outlined, label: 'Services'),
                    AppBottomBarItem(icon: Icons.assignment_outlined, label: 'Réservations'),
                    AppBottomBarItem(icon: Icons.chat_bubble_outline, label: 'Messages'),
                    AppBottomBarItem(icon: Icons.menu, label: 'Menu'),
                  ],
                ),
              ),
            ),
          ),
        );
        await tester.pumpAndSettle();
        expect(tester.takeException(), isNull);
        await _shot(tester, key, 'categories_bar_$lang');
      });

      testWidgets('role choice', (tester) async {
        await setSize(tester);
        final key = GlobalKey();
        await tester.pumpWidget(
          ChangeNotifierProvider<LocaleController>(
            create: (_) => LocaleController(),
            child: _app(key, lang, const RoleChoiceView()),
          ),
        );
        await tester.pumpAndSettle();
        expect(tester.takeException(), isNull);
        await _shot(tester, key, 'role_choice_$lang');
      });

      testWidgets('onboarding, three pages', (tester) async {
        await setSize(tester);
        final key = GlobalKey();
        await tester.pumpWidget(
          ChangeNotifierProvider<LocaleController>(
            create: (_) => LocaleController(),
            child: _app(key, lang, OnboardingView(onDone: () {})),
          ),
        );
        await tester.pump(const Duration(milliseconds: 600));
        for (var i = 1; i <= 3; i++) {
          for (var n = 0; n < 5; n++) {
            await tester.runAsync(
              () => Future<void>.delayed(const Duration(milliseconds: 500)),
            );
            await tester.pump(const Duration(milliseconds: 200));
          }
          expect(tester.takeException(), isNull);
          await _shot(tester, key, 'onboarding_${i}_$lang');
          if (i < 3) {
            await tester.tap(find.byType(FilledButton));
            await tester.pump(const Duration(milliseconds: 600));
          }
        }
      });

      testWidgets('client login and register', (tester) async {
        await setSize(tester);
        final tokens = AuthTokenService();
        final api = NetworkApiServices(connectivity: _Online());
        final auth = AuthService(api, tokens);
        for (final entry in <String, Widget>{
          'client_login': const LoginView(),
          'client_register': const RegisterView(),
        }.entries) {
          final key = GlobalKey();
          await tester.pumpWidget(
            MultiProvider(
              providers: [
                ChangeNotifierProvider<LocaleController>(
                  create: (_) => LocaleController(),
                ),
                ChangeNotifierProvider<AuthService>.value(value: auth),
              ],
              child: _app(key, lang, entry.value),
            ),
          );
          await tester.pumpAndSettle();
          expect(tester.takeException(), isNull);
          await _shot(tester, key, '${entry.key}_$lang');
        }
      });

      testWidgets('pro login, pro register, agent register', (tester) async {
        await setSize(tester);
        final tokens = pro_token.AuthTokenService();
        final api = pro_net.NetworkApiServices(connectivity: _ProOnline());
        final auth = pro_auth.AuthService(api, tokens);
        for (final entry in <String, Widget>{
          'pro_login': const pro_login.LoginView(),
          'pro_register': const RegisterProView(),
          'agent_register': const RegisterAgentView(),
        }.entries) {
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
                ChangeNotifierProvider<pro_category.CategoryService>(
                  create: (_) => pro_category.CategoryService(api),
                ),
              ],
              child: _app(key, lang, entry.value, pro: true),
            ),
          );
          await tester.pumpAndSettle();
          expect(tester.takeException(), isNull);
          await _shot(tester, key, '${entry.key}_$lang');
        }
      });
    });
  }
}

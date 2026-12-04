import 'dart:async';

import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:provider/provider.dart';
import 'package:provider/single_child_widget.dart';

import '../data/network/network_api_services.dart';
import '../data/network/session_events.dart';
import 'language_refresher.dart';
import '../l10n/l10n.dart';
import '../l10n/locale_controller.dart';
import '../services/auth_service.dart';
import '../services/auth_token_service.dart';
import '../services/booking_service.dart';
import '../services/category_service.dart';
import '../services/coupon_service.dart';
import '../services/dashboard_service.dart';
import '../services/discovery_service.dart';
import '../services/favorite_service.dart';
import '../services/marketing_service.dart';
import '../services/message_service.dart';
import '../services/notification_service.dart';
import '../services/profile_service.dart';
import '../services/property_service.dart';
import '../services/service_listing_service.dart';
import '../shared/shared_api.dart';
import '../themes/theme.dart';
import '../views/splash/splash_view.dart';

/// Every feature service takes NetworkApiServices + AuthTokenService by
/// reference (not a snapshot), so a plain ChangeNotifierProvider is enough —
/// no ProxyProvider needed, since a later token change is read fresh at
/// request time via `_tokenService.authHeaders`. Same approach as
/// bimyou_provider — see that app's providers.dart.
List<SingleChildWidget> appProviders = [
  Provider<NetworkApiServices>(create: (_) => NetworkApiServices()),
  ChangeNotifierProvider(create: (_) => AuthTokenService()),
  ChangeNotifierProvider(
    create: (ctx) => AuthService(
      ctx.read<NetworkApiServices>(),
      ctx.read<AuthTokenService>(),
    ),
  ),
  ChangeNotifierProvider(
    create: (ctx) => ProfileService(
      ctx.read<NetworkApiServices>(),
      ctx.read<AuthTokenService>(),
    ),
  ),
  ChangeNotifierProvider(
    create: (ctx) => CategoryService(ctx.read<NetworkApiServices>()),
  ),
  ChangeNotifierProvider(
    create: (ctx) => MarketingService(ctx.read<NetworkApiServices>()),
  ),
  ChangeNotifierProvider(
    create: (ctx) => DiscoveryService(ctx.read<NetworkApiServices>()),
  ),
  ChangeNotifierProvider(
    create: (ctx) => ServiceListingService(ctx.read<NetworkApiServices>()),
  ),
  ChangeNotifierProvider(
    create: (ctx) => FavoriteService(
      ctx.read<NetworkApiServices>(),
      ctx.read<AuthTokenService>(),
    ),
  ),
  ChangeNotifierProvider(
    create: (ctx) => DashboardService(
      ctx.read<NetworkApiServices>(),
      ctx.read<AuthTokenService>(),
    ),
  ),
  ChangeNotifierProvider(
    create: (ctx) => PropertyService(
      ctx.read<NetworkApiServices>(),
      ctx.read<AuthTokenService>(),
    ),
  ),
  ChangeNotifierProvider(
    create: (ctx) => CouponService(ctx.read<NetworkApiServices>()),
  ),
  ChangeNotifierProvider(
    create: (ctx) => BookingService(
      ctx.read<NetworkApiServices>(),
      ctx.read<AuthTokenService>(),
    ),
  ),
  ChangeNotifierProvider(
    create: (ctx) => MessageService(
      ctx.read<NetworkApiServices>(),
      ctx.read<AuthTokenService>(),
    ),
  ),
  ChangeNotifierProvider(
    create: (ctx) => AppNotificationService(
      ctx.read<NetworkApiServices>(),
      ctx.read<AuthTokenService>(),
    ),
  ),
];

/// App root. Listens for session resets (a 401 from the API, sign-out, account
/// deletion) and rebuilds the whole provider tree under a new key, so no
/// screen or service keeps the previous user's data, then the splash opens the
/// app on Home as a guest (browsing needs no account; see `AuthGate`).
///
/// The [LocaleController] lives above the epoch-keyed tree, so the chosen
/// language survives a session reset.
class BimyouClientApp extends StatefulWidget {
  const BimyouClientApp({super.key});

  @override
  State<BimyouClientApp> createState() => _BimyouClientAppState();
}

class _BimyouClientAppState extends State<BimyouClientApp> {
  final GlobalKey<ScaffoldMessengerState> _messengerKey =
      GlobalKey<ScaffoldMessengerState>();
  final LocaleController _localeController = LocaleController();
  StreamSubscription<SessionResetReason>? _subscription;
  int _epoch = 0;
  bool _resetting = false;

  @override
  void initState() {
    super.initState();
    _subscription = SessionEvents.instance.resets.listen(_onReset);
    // The shared screens (messages, favourites, agents) report an expired
    // token here, so they reset the client side like any other 401.
    SharedApi.onUnauthorized = () => SessionEvents.instance.notifyExpired();
    // Restore the saved language (failures are swallowed inside).
    _localeController.load();
  }

  @override
  void dispose() {
    _subscription?.cancel();
    _localeController.dispose();
    super.dispose();
  }

  Future<void> _onReset(SessionResetReason reason) async {
    if (_resetting) return;
    _resetting = true;
    try {
      await AuthTokenService.wipeStoredToken();
    } catch (_) {
      // Secure storage unavailable: the reset below still drops the in-memory token.
    }
    if (!mounted) return;
    setState(() => _epoch++);
    _resetting = false;

    final messageKey = switch (reason) {
      SessionResetReason.expired => 'errors.session_expired',
      SessionResetReason.accountDeleted => 'errors.account_deleted',
      SessionResetReason.signedOut => null,
    };
    if (messageKey != null) {
      Future<void>.delayed(const Duration(milliseconds: 400), () {
        // Translated when shown, so a language change in between is honoured.
        _messengerKey.currentState?.showSnackBar(
          SnackBar(content: Text(L10n.tr(messageKey))),
        );
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return ChangeNotifierProvider<LocaleController>.value(
      value: _localeController,
      child: MultiProvider(
        key: ValueKey<int>(_epoch),
        providers: appProviders,
        child: LanguageRefresher(
          child: Consumer<LocaleController>(
          builder: (context, localeController, _) => MaterialApp(
            title: 'BIMYON',
            debugShowCheckedModeBanner: false,
            scaffoldMessengerKey: _messengerKey,
            locale: localeController.locale,
            supportedLocales: L10n.supportedLocales,
            localizationsDelegates: const [
              GlobalMaterialLocalizations.delegate,
              GlobalWidgetsLocalizations.delegate,
              GlobalCupertinoLocalizations.delegate,
            ],
            theme: AppTheme.forLocale(localeController.locale),
            themeMode: ThemeMode.light,
            home: const SplashView(),
          ),
        ),
        ),
      ),
    );
  }
}

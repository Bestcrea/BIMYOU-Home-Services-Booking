import 'dart:async';

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:provider/single_child_widget.dart';

import '../../shared/shared_api.dart';
import '../data/network/network_api_services.dart';
import '../data/network/session_events.dart';
import 'language_refresher.dart';
import '../l10n/l10n.dart';
import '../l10n/locale_controller.dart';
import '../services/auth_service.dart';
import '../services/auth_token_service.dart';
import '../services/booking_service.dart';
import '../services/category_service.dart';
import '../services/dashboard_service.dart';
import '../services/earnings_service.dart';
import '../services/message_service.dart';
import '../services/notification_service.dart';
import '../services/portfolio_service.dart';
import '../services/profile_service.dart';
import '../services/property_service.dart';
import '../themes/theme.dart';
import '../views/splash/splash_view.dart';

/// Every feature service takes NetworkApiServices + AuthTokenService by
/// reference (not a snapshot), so a plain ChangeNotifierProvider is enough —
/// no ProxyProvider needed, since a later token change is read fresh at
/// request time via `_tokenService.authHeaders`.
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
    create: (ctx) => EarningsService(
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
  ChangeNotifierProvider(
    create: (ctx) => CategoryService(ctx.read<NetworkApiServices>()),
  ),
  ChangeNotifierProvider(
    create: (ctx) => PortfolioService(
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
    create: (ctx) => PropertyInquiryService(
      ctx.read<NetworkApiServices>(),
      ctx.read<AuthTokenService>(),
    ),
  ),
];

/// App root. Listens for session resets (a 401 from the API, sign-out, account
/// deletion) and rebuilds the whole provider tree under a new key, so no
/// screen or service keeps the previous user's data, then the splash routes to
/// the login screen.
class BimyouProApp extends StatefulWidget {
  const BimyouProApp({super.key});

  @override
  State<BimyouProApp> createState() => _BimyouProAppState();
}

class _BimyouProAppState extends State<BimyouProApp> {
  final GlobalKey<ScaffoldMessengerState> _messengerKey =
      GlobalKey<ScaffoldMessengerState>();
  // Lives above the epoch-keyed provider tree: a session reset keeps the
  // language the user chose.
  final LocaleController _localeController = LocaleController();
  StreamSubscription<SessionResetReason>? _subscription;
  int _epoch = 0;
  bool _resetting = false;
  DateTime? _lastResetAt;

  @override
  void initState() {
    super.initState();
    _subscription = SessionEvents.instance.resets.listen(_onReset);
    // The shared screens (messages, spaces, settings) report an expired token
    // here, so they reset this side of the app like any other 401.
    SharedApi.onUnauthorized = () => SessionEvents.instance.notifyExpired();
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
    // Requests of the session that was just thrown away may still be in flight
    // and each answer 401 on its own. They must not reset the session again,
    // least of all a new one the user has just signed in to.
    final last = _lastResetAt;
    if (reason == SessionResetReason.expired &&
        last != null &&
        DateTime.now().difference(last) < const Duration(seconds: 5)) {
      return;
    }
    _resetting = true;
    try {
      await AuthTokenService.wipeStoredToken();
    } catch (_) {
      // Secure storage unavailable: the reset below still drops the in-memory token.
    }
    if (!mounted) return;
    _lastResetAt = DateTime.now();
    setState(() => _epoch++);
    _resetting = false;

    final messageKey = switch (reason) {
      SessionResetReason.expired => 'errors.sessionExpired',
      SessionResetReason.accountDeleted => 'errors.accountDeleted',
      SessionResetReason.signedOut => null,
    };
    if (messageKey != null) {
      Future<void>.delayed(const Duration(milliseconds: 400), () {
        // Resolved when shown, so it follows the language at that moment.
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
        child: Builder(
          builder: (context) {
            final locale = context.watch<LocaleController>().locale;
            return LanguageRefresher(child: MaterialApp(
              title: 'BIMYON',
              debugShowCheckedModeBanner: false,
              scaffoldMessengerKey: _messengerKey,
              locale: locale,
              supportedLocales: L10n.supportedLocales,
              localizationsDelegates: L10n.delegates,
              theme: AppTheme.forLocale(locale),
              themeMode: ThemeMode.light,
              home: const SplashView(),
            ));
          },
        ),
      ),
    );
  }
}

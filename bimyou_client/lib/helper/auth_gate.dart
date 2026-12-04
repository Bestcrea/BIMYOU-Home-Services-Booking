import 'dart:async';

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../services/auth_service.dart';
import '../views/auth/login_view.dart';
import '../views/auth/register_view.dart';

/// "Browse freely, sign in to act."
///
/// The app opens straight into the normal shell without an account. Anything
/// that needs one (requesting a booking, bookings, messages, notifications,
/// the account menu) goes through [require]:
///
/// * signed in: returns `true` immediately, nothing is shown;
/// * guest: pushes the sign-in flow (the existing login / register / OTP /
///   forgot-password screens) on top of the current page, with a short reason
///   banner, and resolves `true` once the user has signed in or registered and
///   confirmed the code, `false` if they back out. On success the flow is
///   popped, so the caller is exactly where it was and can carry on (for
///   example open the booking form for the same professional).
///
/// Only one gate can be open at a time; a second call while one is open
/// resolves `false` without opening anything.
class AuthGate {
  AuthGate._();

  /// Name of the route that holds the sign-in screen of an open gate.
  static const String routeName = 'auth_gate';

  /// Replaces the sign-in screen the gate opens. Tests only.
  @visibleForTesting
  static Widget Function(String reasonKey)? debugLoginBuilder;

  static _GateSession? _session;

  /// True while a gate is open.
  static bool get isActive => _session?.isLive ?? false;

  /// Resolves `true` when the user is (or becomes) signed in, `false` when the
  /// user backs out of the sign-in flow. [reasonKey] is the l10n key of the
  /// sentence shown on the sign-in screen ("Sign in to book this pro").
  /// With [startOnRegister] the create-account screen is opened on top of it.
  ///
  /// After awaiting, check `context.mounted` before using [context] again.
  static Future<bool> require(
    BuildContext context, {
    required String reasonKey,
    bool startOnRegister = false,
  }) {
    if (context.read<AuthService>().isLoggedIn) {
      return Future<bool>.value(true);
    }
    if (isActive) return Future<bool>.value(false);

    // A gate whose navigator is gone (the app root rebuilt) is stale.
    _session?.abandon();
    _session = null;

    // Everything that can throw runs before the session is registered, so a
    // failure can never leave a gate "open" that nothing will ever close.
    final navigator = Navigator.of(context);
    final callerRoute = ModalRoute.of(context);
    final builder = debugLoginBuilder;
    final Widget loginPage = builder != null
        ? builder(reasonKey)
        : LoginView(gateReasonKey: reasonKey);

    final session = _GateSession(
      navigator: navigator,
      callerRoute: callerRoute,
    );
    _session = session;

    unawaited(
      navigator
          .push<void>(
            _route(page: loginPage, name: routeName, instant: startOnRegister),
          )
          .then((_) {
            // The sign-in flow is gone. If nothing completed it, the user
            // backed out.
            if (identical(_session, session)) _session = null;
            session.abandon();
          }),
    );

    if (startOnRegister) {
      // Sits on top of the sign-in screen, which stays underneath so that
      // "Already have an account? Sign in" simply goes back to it.
      unawaited(
        navigator.push<void>(_route(page: const RegisterView(), instant: true)),
      );
    }

    return session.completer.future;
  }

  /// Called by the sign-in and OTP screens after a successful sign-in.
  /// Pops the whole flow back to the page that opened it and resolves the
  /// pending [require] with `true`. Returns false when no gate is open (the
  /// caller then falls back to its own navigation).
  static bool complete(BuildContext context) {
    final session = _session;
    if (session == null || !session.isLive) return false;
    _session = null;

    final callerRoute = session.callerRoute;
    Navigator.of(
      context,
    ).popUntil((route) => route == callerRoute || route.isFirst);
    session.completer.complete(true);
    return true;
  }

  /// Called after a password reset: goes back to the gate's sign-in screen
  /// (dropping forgot-password and reset-password). Returns false when no
  /// gate is open.
  static bool returnToLogin(BuildContext context) {
    if (!isActive) return false;
    Navigator.of(
      context,
    ).popUntil((route) => route.settings.name == routeName || route.isFirst);
    return true;
  }

  static PageRoute<void> _route({
    required Widget page,
    String? name,
    bool instant = false,
  }) {
    return PageRouteBuilder<void>(
      settings: RouteSettings(name: name),
      transitionDuration: instant
          ? Duration.zero
          : const Duration(milliseconds: 300),
      reverseTransitionDuration: const Duration(milliseconds: 300),
      pageBuilder: (context, animation, secondaryAnimation) => page,
      transitionsBuilder: (context, animation, secondaryAnimation, child) {
        final tween = Tween(
          begin: const Offset(1, 0),
          end: Offset.zero,
        ).chain(CurveTween(curve: Curves.easeOutCubic));
        return SlideTransition(position: animation.drive(tween), child: child);
      },
    );
  }
}

/// One open gate: the pending result, the navigator it lives in and the page
/// that opened it.
class _GateSession {
  _GateSession({required this.navigator, required this.callerRoute});

  final NavigatorState navigator;
  final Route<dynamic>? callerRoute;
  final Completer<bool> completer = Completer<bool>();

  bool get isLive => !completer.isCompleted && navigator.mounted;

  /// Resolves the result as "not signed in" unless it already has a result.
  void abandon() {
    if (!completer.isCompleted) completer.complete(false);
  }
}

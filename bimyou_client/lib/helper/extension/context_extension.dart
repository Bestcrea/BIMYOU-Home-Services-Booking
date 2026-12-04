import 'package:flutter/material.dart';

extension ContextNavigation on BuildContext {
  /// True when the route this context lives in is no longer the top one, i.e.
  /// a page was already pushed/popped from it (a second tap on the same card).
  bool get _routeIsCovered {
    final route = ModalRoute.of(this);
    return route != null && !route.isCurrent;
  }

  /// Pops the route this context lives in at most once. A second tap on a
  /// dialog or sheet button while it is animating out would otherwise pop the
  /// page underneath as well.
  void popOnce<T extends Object?>([T? result]) {
    if (_routeIsCovered) return;
    Navigator.of(this).pop<T>(result);
  }

  Future<T?> toPage<T>(Widget page) {
    // A double tap must not stack the same page twice.
    if (_routeIsCovered) return Future<T?>.value();
    return Navigator.of(this).push<T>(
      PageRouteBuilder<T>(
        pageBuilder: (context, animation, secondaryAnimation) => page,
        transitionsBuilder: (context, animation, secondaryAnimation, child) {
          final tween = Tween(
            begin: const Offset(1, 0),
            end: Offset.zero,
          ).chain(CurveTween(curve: Curves.easeOutCubic));
          return SlideTransition(
            position: animation.drive(tween),
            child: child,
          );
        },
      ),
    );
  }

  Future<T?> replacePage<T, TO>(Widget page) {
    if (_routeIsCovered) return Future<T?>.value();
    return Navigator.of(this).pushReplacement<T, TO>(
      PageRouteBuilder<T>(
        pageBuilder: (context, animation, secondaryAnimation) => page,
        transitionsBuilder: (context, animation, secondaryAnimation, child) {
          final tween = Tween(
            begin: const Offset(1, 0),
            end: Offset.zero,
          ).chain(CurveTween(curve: Curves.easeOutCubic));
          return SlideTransition(
            position: animation.drive(tween),
            child: child,
          );
        },
      ),
    );
  }
}

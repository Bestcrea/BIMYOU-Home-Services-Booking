import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../data/network/session_events.dart';
import '../../l10n/l10n.dart';
import '../../services/auth_service.dart';
import '../../utils/components/confirm_dialog.dart';

/// Asks for confirmation, then signs the user out. The app root then rebuilds
/// from scratch and the splash routes to the sign-in screen, so callers must
/// not navigate themselves.
///
/// [onConfirmed] runs once the user has confirmed, right before the request
/// goes out (use it to show a busy state).
Future<void> confirmAndSignOut(
  BuildContext context, {
  VoidCallback? onConfirmed,
}) async {
  final auth = context.read<AuthService>();
  final confirmed = await showConfirmDialog(
    context,
    title: context.tr('profile.signOut.title'),
    message: context.tr('profile.signOut.message'),
    confirmLabel: context.tr('profile.menu.signOut'),
  );
  if (!confirmed) return;

  onConfirmed?.call();
  try {
    await auth.logout();
  } catch (_) {
    // The local session is cleared regardless of what the server answered.
  }
  SessionEvents.instance.notifySignedOut();
}

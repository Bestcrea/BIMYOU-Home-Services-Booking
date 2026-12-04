import 'package:flutter/material.dart';

/// Shows a short message, replacing any snack bar that is still visible.
void showAppSnackBar(BuildContext context, String message) {
  ScaffoldMessenger.of(context)
    ..hideCurrentSnackBar()
    ..showSnackBar(SnackBar(content: Text(message)));
}

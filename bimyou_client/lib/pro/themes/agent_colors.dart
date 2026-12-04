import 'package:flutter/material.dart';

/// Accent of the real-estate agent space: a deep green that sets it apart from
/// the blue of the professional space and the client side, on top of the shared
/// brand tokens in [AppColors].
class AgentColors {
  AgentColors._();

  static const Color primary = Color(0xFF0B6B57);
  static const Color primaryDark = Color(0xFF064539);
  static const Color soft = Color(0xFFE6F3EF);

  static const LinearGradient gradient = LinearGradient(
    begin: AlignmentDirectional.topStart,
    end: AlignmentDirectional.bottomEnd,
    colors: [primary, primaryDark],
  );
}

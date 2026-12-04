import 'package:flutter/material.dart';

import '../../themes/colors.dart';

/// Round avatar showing the person's initials. The API only exposes a storage
/// path for profile photos (no resolvable URL), so initials are always used.
class UserAvatar extends StatelessWidget {
  const UserAvatar({
    super.key,
    required this.name,
    this.radius = 20,
    this.imageUrl,
  });

  final String? name;
  final double radius;

  /// Profile photo; the initials are shown when it is missing or fails to load.
  final String? imageUrl;

  String get _initials {
    final parts = (name ?? '')
        .trim()
        .split(RegExp(r'\s+'))
        .where((p) => p.isNotEmpty)
        .toList();
    if (parts.isEmpty) return '?';
    String first(String s) => String.fromCharCode(s.runes.first).toUpperCase();
    if (parts.length == 1) return first(parts.first);
    return first(parts.first) + first(parts.last);
  }

  @override
  Widget build(BuildContext context) {
    final url = imageUrl;
    if (url != null && url.isNotEmpty) {
      return ExcludeSemantics(
        child: ClipOval(
          child: SizedBox(
            width: radius * 2,
            height: radius * 2,
            child: Image.network(
              url,
              fit: BoxFit.cover,
              errorBuilder: (_, _, _) => UserAvatar(name: name, radius: radius),
            ),
          ),
        ),
      );
    }
    return ExcludeSemantics(
      child: CircleAvatar(
        radius: radius,
        backgroundColor: AppColors.primary,
        child: Text(
          _initials,
          textScaler: TextScaler.noScaling,
          style: TextStyle(
            color: AppColors.white,
            fontWeight: FontWeight.w700,
            fontSize: radius * 0.75,
          ),
        ),
      ),
    );
  }
}

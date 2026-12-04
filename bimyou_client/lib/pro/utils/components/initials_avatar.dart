import 'package:flutter/material.dart';

import '../../themes/colors.dart';
import '../../themes/theme.dart';

/// Round avatar showing the initials of [name] (or "?" when it is empty).
class InitialsAvatar extends StatelessWidget {
  const InitialsAvatar({
    super.key,
    required this.name,
    this.radius = 24,
    this.imageUrl,
  });

  final String name;
  final double radius;

  /// Profile photo; the initials are shown when it is missing or fails to load.
  final String? imageUrl;

  static String initialsOf(String name) {
    final parts = name
        .trim()
        .split(RegExp(r'\s+'))
        .where((p) => p.isNotEmpty)
        .toList();
    if (parts.isEmpty) return '?';
    final first = String.fromCharCode(parts.first.runes.first).toUpperCase();
    if (parts.length == 1) return first;
    final last = String.fromCharCode(parts.last.runes.first).toUpperCase();
    return '$first$last';
  }

  @override
  Widget build(BuildContext context) {
    final url = imageUrl;
    if (url != null && url.isNotEmpty) {
      return ExcludeSemantics(
        child: Container(
          height: radius * 2,
          width: radius * 2,
          decoration: BoxDecoration(
            shape: BoxShape.circle,
            border: Border.all(
              color: AppColors.gold,
              width: radius >= 24 ? 2 : 1,
            ),
          ),
          child: ClipOval(
            child: Image.network(
              url,
              fit: BoxFit.cover,
              errorBuilder: (_, _, _) =>
                  InitialsAvatar(name: name, radius: radius),
            ),
          ),
        ),
      );
    }
    return ExcludeSemantics(
      child: Container(
        height: radius * 2,
        width: radius * 2,
        alignment: Alignment.center,
        decoration: BoxDecoration(
          shape: BoxShape.circle,
          gradient: AppColors.brandGradient,
          border: Border.all(
            color: AppColors.gold,
            width: radius >= 24 ? 2 : 1,
          ),
        ),
        child: Padding(
          padding: EdgeInsets.all(radius * 0.3),
          child: FittedBox(
            child: Text(
              initialsOf(name),
              style: TextStyle(
                color: AppColors.white,
                fontWeight: AppTheme.semiBold(context),
                fontSize: radius * 0.8,
              ),
            ),
          ),
        ),
      ),
    );
  }
}

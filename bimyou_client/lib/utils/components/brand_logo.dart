import 'package:flutter/material.dart';

import '../../themes/colors.dart';

/// BIMYON logo, drawn from the real assets with no tile behind it:
/// `assets/images/logo_mark.png` (house-and-smiley logo) or, with [full], the
/// same artwork as the mark `assets/images/logo_full.png`. If the asset
/// cannot be loaded a navy "B" monogram is shown instead.
///
/// [size] is the height of the image (the width follows its aspect ratio).
class BrandLogo extends StatelessWidget {
  const BrandLogo({super.key, this.size = 48, this.full = false});

  final double size;

  /// True for the full lockup (same artwork as the mark), false for the mark.
  final bool full;

  @override
  Widget build(BuildContext context) {
    return Image.asset(
      full ? 'assets/images/logo_full.png' : 'assets/images/logo_mark.png',
      height: size,
      fit: BoxFit.contain,
      semanticLabel: 'BIMYON',
      errorBuilder: (context, error, stackTrace) => SizedBox(
        height: size,
        width: size,
        child: Center(
          child: Text(
            'B',
            semanticsLabel: 'BIMYON',
            style: TextStyle(
              color: AppColors.navy,
              fontSize: size * 0.7,
              fontWeight: FontWeight.w800,
              height: 1,
            ),
          ),
        ),
      ),
    );
  }
}

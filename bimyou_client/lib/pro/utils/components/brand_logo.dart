import 'package:flutter/material.dart';

import '../../themes/colors.dart';

/// BIMYON logo, drawn from the real assets with no tile behind it.
///
/// [size] is the height. With [full] the full logo (same artwork as the mark,
/// `assets/images/logo_full.png`) is shown, otherwise the mark alone
/// (`assets/images/logo_mark.png`). If the asset cannot be loaded a navy "B"
/// monogram is shown instead.
class BrandLogo extends StatelessWidget {
  const BrandLogo({super.key, this.size = 88, this.full = false});

  final double size;
  final bool full;

  @override
  Widget build(BuildContext context) {
    return Image.asset(
      full ? 'assets/images/logo_full.png' : 'assets/images/logo_mark.png',
      height: size,
      fit: BoxFit.contain,
      // A brand name is not translated.
      semanticLabel: 'BIMYON',
      errorBuilder: (context, error, stackTrace) => _Monogram(size: size),
    );
  }
}

class _Monogram extends StatelessWidget {
  const _Monogram({required this.size});

  final double size;

  @override
  Widget build(BuildContext context) {
    return Container(
      height: size,
      width: size,
      alignment: Alignment.center,
      decoration: BoxDecoration(
        color: AppColors.surfaceSoft,
        borderRadius: BorderRadius.circular(size * 0.27),
      ),
      child: Text(
        'B',
        style: TextStyle(
          color: AppColors.navy,
          fontSize: size * 0.5,
          fontWeight: FontWeight.w800,
        ),
      ),
    );
  }
}

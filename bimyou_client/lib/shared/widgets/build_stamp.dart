import 'package:flutter/material.dart';

/// Small caption "BIMYON v1.0.0 (build 21)" shown at the bottom of the profile
/// screens, so anyone can see which build is really running on the phone.
/// The number is injected by scripts/build_release_aab.sh with
/// --dart-define=APP_BUILD=versionCode; a debug run shows "dev".
class BuildStamp extends StatelessWidget {
  const BuildStamp({super.key});

  static const String buildNumber = String.fromEnvironment(
    'APP_BUILD',
    defaultValue: 'dev',
  );

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 12),
      child: Center(
        child: Text(
          'BIMYON v1.0.0 (build $buildNumber)',
          style: Theme.of(context).textTheme.bodySmall?.copyWith(
            color: Theme.of(context).hintColor,
          ),
        ),
      ),
    );
  }
}

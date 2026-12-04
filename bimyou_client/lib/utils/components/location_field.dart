import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';

import '../../l10n/l10n.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';

enum LocationOutcome { ok, servicesOff, denied, deniedForever, failed }

/// Result of [resolveCurrentLocation]: either coordinates or a reason.
class LocationResult {
  const LocationResult.ok(this.lat, this.lng) : outcome = LocationOutcome.ok;

  const LocationResult.failure(this.outcome) : lat = null, lng = null;

  final LocationOutcome outcome;
  final double? lat;
  final double? lng;

  bool get isOk => outcome == LocationOutcome.ok;

  /// True when the user can fix the problem from the system settings.
  bool get needsSettings =>
      outcome == LocationOutcome.servicesOff ||
      outcome == LocationOutcome.deniedForever;

  String get message {
    switch (outcome) {
      case LocationOutcome.ok:
        return '';
      case LocationOutcome.servicesOff:
        return L10n.tr('common.location.services_off');
      case LocationOutcome.denied:
        return L10n.tr('common.location.denied');
      case LocationOutcome.deniedForever:
        return L10n.tr('common.location.denied_forever');
      case LocationOutcome.failed:
        return L10n.tr('common.location.failed');
    }
  }
}

/// Asks for permission if needed and reads the device position. Never throws.
Future<LocationResult> resolveCurrentLocation() async {
  try {
    final enabled = await Geolocator.isLocationServiceEnabled();
    if (!enabled) {
      return const LocationResult.failure(LocationOutcome.servicesOff);
    }

    var permission = await Geolocator.checkPermission();
    if (permission == LocationPermission.denied) {
      permission = await Geolocator.requestPermission();
    }
    if (permission == LocationPermission.deniedForever) {
      return const LocationResult.failure(LocationOutcome.deniedForever);
    }
    if (permission == LocationPermission.denied) {
      return const LocationResult.failure(LocationOutcome.denied);
    }

    final position = await Geolocator.getCurrentPosition(
      locationSettings: const LocationSettings(
        accuracy: LocationAccuracy.high,
        timeLimit: Duration(seconds: 15),
      ),
    );
    return LocationResult.ok(position.latitude, position.longitude);
  } catch (_) {
    return const LocationResult.failure(LocationOutcome.failed);
  }
}

/// Opens the system screen where the user can fix [result]. Never throws.
Future<void> openLocationFix(LocationResult result) async {
  try {
    if (result.outcome == LocationOutcome.servicesOff) {
      await Geolocator.openLocationSettings();
    } else {
      await Geolocator.openAppSettings();
    }
  } catch (_) {
    // Nothing else to do: the message above already tells the user what to change.
  }
}

/// "Use my current location" block shared by the booking form and the default
/// address screen: shows whether a location is set, the button, and a clear
/// message (with a shortcut to settings) when location is unavailable.
class CurrentLocationField extends StatefulWidget {
  const CurrentLocationField({
    super.key,
    required this.hasLocation,
    required this.onLocated,
    this.errorText,
  });

  final bool hasLocation;
  final void Function(double lat, double lng) onLocated;

  /// Validation message from the parent form (e.g. location is required).
  final String? errorText;

  @override
  State<CurrentLocationField> createState() => _CurrentLocationFieldState();
}

class _CurrentLocationFieldState extends State<CurrentLocationField> {
  bool _busy = false;
  LocationResult? _problem;

  Future<void> _locate() async {
    setState(() {
      _busy = true;
      _problem = null;
    });
    final result = await resolveCurrentLocation();
    if (!mounted) return;
    setState(() {
      _busy = false;
      _problem = result.isOk ? null : result;
    });
    if (result.isOk) widget.onLocated(result.lat!, result.lng!);
  }

  @override
  Widget build(BuildContext context) {
    final problem = _problem;
    final errorText = problem?.message ?? widget.errorText;

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            Icon(
              widget.hasLocation
                  ? Icons.check_circle_outline
                  : Icons.location_off_outlined,
              size: 20,
              color: widget.hasLocation
                  ? AppColors.success
                  : AppColors.textSecondary,
            ),
            const SizedBox(width: AppSpacing.sm),
            Expanded(
              child: Text(
                widget.hasLocation
                    ? context.tr('common.location.set')
                    : context.tr('common.location.not_set'),
                style: const TextStyle(color: AppColors.textSecondary),
              ),
            ),
          ],
        ),
        const SizedBox(height: AppSpacing.sm),
        OutlinedButton.icon(
          onPressed: _busy ? null : _locate,
          icon: _busy
              ? SizedBox(
                  height: 18,
                  width: 18,
                  child: CircularProgressIndicator(
                    strokeWidth: 2.2,
                    semanticsLabel: context.tr('common.location.locating'),
                  ),
                )
              : const Icon(Icons.my_location_outlined),
          label: Text(
            widget.hasLocation
                ? context.tr('common.location.update')
                : context.tr('common.location.use_current'),
            textAlign: TextAlign.center,
          ),
        ),
        if (errorText != null) ...[
          const SizedBox(height: AppSpacing.sm),
          Text(
            errorText,
            style: const TextStyle(color: AppColors.danger, fontSize: 13),
          ),
        ],
        if (problem != null && problem.needsSettings)
          Align(
            alignment: AlignmentDirectional.centerStart,
            child: TextButton(
              onPressed: () => openLocationFix(problem),
              child: Text(
                problem.outcome == LocationOutcome.servicesOff
                    ? context.tr('common.location.open_location_settings')
                    : context.tr('common.location.open_app_settings'),
              ),
            ),
          ),
      ],
    );
  }
}

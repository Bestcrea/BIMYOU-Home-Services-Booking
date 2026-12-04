import 'package:flutter/material.dart';

/// Best-effort icon for a service category slug. Categories are seeded on
/// the backend with free-form slugs, so this is a keyword match (English and
/// French stems) with a sensible fallback rather than an exhaustive enum.
IconData categoryIconFor(String slug) {
  final s = slug.toLowerCase();
  bool has(List<String> keywords) => keywords.any(s.contains);

  if (has(['land-houses', 'real-estate', 'immobilier', 'property'])) {
    return Icons.real_estate_agent_outlined;
  }
  if (has(['plumb', 'plomb'])) return Icons.plumbing_outlined;
  if (has(['electric', 'electri'])) return Icons.electrical_services_outlined;
  if (has(['clean', 'nettoy', 'menage'])) {
    return Icons.cleaning_services_outlined;
  }
  if (has(['paint', 'peintur'])) return Icons.format_paint_outlined;
  if (has(['move', 'moving', 'demenag'])) return Icons.local_shipping_outlined;
  if (has(['garden', 'landscap', 'jardin'])) return Icons.yard_outlined;
  if (has([
    'hvac',
    'aircon',
    'air-cond',
    'air_cond',
    'clim',
    'cooling',
    'heating',
  ])) {
    return Icons.hvac_outlined;
  }
  if (has(['carpen', 'wood', 'menuis'])) return Icons.carpenter_outlined;
  if (has(['appliance', 'electromenager'])) return Icons.kitchen_outlined;
  if (has(['lock', 'serrur'])) return Icons.lock_outline;
  if (has(['pest', 'nuisible'])) return Icons.pest_control_outlined;
  if (has(['roof', 'toit'])) return Icons.roofing_outlined;
  if (has(['mason', 'macon', 'tiling', 'tile', 'carrel', 'build'])) {
    return Icons.construction_outlined;
  }
  if (has(['plaster', 'platr'])) return Icons.layers_outlined;
  if (has(['weld', 'metal', 'soud'])) {
    return Icons.precision_manufacturing_outlined;
  }
  if (has(['alumin', 'glass', 'vitr'])) return Icons.window_outlined;
  if (has(['pool', 'piscine'])) return Icons.pool_outlined;
  if (has(['secur', 'surveill'])) return Icons.videocam_outlined;
  if (has(['solar', 'solaire'])) return Icons.solar_power_outlined;
  if (has(['architect'])) return Icons.architecture_outlined;
  if (has(['survey', 'topogr'])) return Icons.map_outlined;
  if (has(['upholster', 'curtain', 'rideau', 'tapiss'])) {
    return Icons.weekend_outlined;
  }
  if (has(['engineer', 'ingenieur'])) return Icons.engineering_outlined;
  if (has(['handyman', 'bricol', 'repair'])) return Icons.handyman_outlined;
  return Icons.home_repair_service_outlined;
}

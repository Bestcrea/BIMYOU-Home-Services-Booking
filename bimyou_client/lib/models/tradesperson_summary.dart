import 'tradesperson_service.dart';
import 'package:bimyou_client/helper/json_num.dart';

/// Row shape returned by `GET /services/tradespeople` (search/browse list).
class TradespersonSummary {
  TradespersonSummary({
    required this.id,
    required this.profileId,
    this.name,
    this.avatarPath,
    this.avatarUrl,
    this.city,
    this.bio,
    this.yearsExperience,
    this.ratingAvg,
    this.jobsCompleted,
    this.serviceRadiusKm,
    this.lat,
    this.lng,
    this.distanceKm,
    this.services = const [],
  });

  final int id;
  final int profileId;
  final String? name;
  final String? avatarPath;
  final String? avatarUrl;
  final String? city;
  final String? bio;
  final int? yearsExperience;
  final double? ratingAvg;
  final int? jobsCompleted;
  final double? serviceRadiusKm;
  final double? lat;
  final double? lng;
  final double? distanceKm;
  final List<TradespersonService> services;

  factory TradespersonSummary.fromJson(Map<String, dynamic> json) {
    final servicesJson = json['services'];
    return TradespersonSummary(
      id: json['id'] as int,
      profileId: json['profile_id'] as int? ?? json['id'] as int,
      name: json['name'] as String?,
      avatarPath: json['avatar_path'] as String?,
      avatarUrl: json['avatar_url'] as String?,
      city: json['city'] as String?,
      bio: json['bio'] as String?,
      yearsExperience: (json['years_experience'] as num?)?.toInt(),
      ratingAvg: asDouble(json['rating_avg']),
      jobsCompleted: (json['jobs_completed'] as num?)?.toInt(),
      serviceRadiusKm: (json['service_radius_km'] as num?)?.toDouble(),
      lat: asDouble(json['lat']),
      lng: asDouble(json['lng']),
      distanceKm: (json['distance_km'] as num?)?.toDouble(),
      services: servicesJson is List
          ? servicesJson
                .whereType<Map<String, dynamic>>()
                .map(TradespersonService.fromJson)
                .toList()
          : const [],
    );
  }
}

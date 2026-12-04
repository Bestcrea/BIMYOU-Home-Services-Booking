import 'review.dart';
import 'tradesperson_service.dart';
import 'package:bimyou_client/helper/json_num.dart';

/// Full shape returned by `GET /tradespeople/{user}` (profile detail page).
class TradespersonPublicProfile {
  TradespersonPublicProfile({
    required this.id,
    required this.name,
    this.avatarPath,
    this.avatarUrl,
    this.city,
    this.bio,
    this.yearsExperience,
    this.ratingAvg,
    this.jobsCompleted,
    this.serviceRadiusKm,
    this.verificationStatus,
    this.services = const [],
    this.portfolio = const [],
    this.isFavorite = false,
    this.reviews = const [],
  });

  final int id;
  final String name;
  final String? avatarPath;
  final String? avatarUrl;
  final String? city;
  final String? bio;
  final int? yearsExperience;
  final double? ratingAvg;
  final int? jobsCompleted;
  final double? serviceRadiusKm;
  final String? verificationStatus;
  final List<TradespersonService> services;

  /// URLs of the photos of the professional's past work.
  final List<String> portfolio;
  final bool isFavorite;
  final List<Review> reviews;

  factory TradespersonPublicProfile.fromJson(
    Map<String, dynamic> json, {
    List<Review> reviews = const [],
  }) {
    final servicesJson = json['services'];
    final portfolioJson = json['portfolio'];
    return TradespersonPublicProfile(
      id: json['id'] as int,
      name: json['name'] as String? ?? '',
      avatarPath: json['avatar_path'] as String?,
      avatarUrl: json['avatar_url'] as String?,
      city: json['city'] as String?,
      bio: json['bio'] as String?,
      yearsExperience: (json['years_experience'] as num?)?.toInt(),
      ratingAvg: asDouble(json['rating_avg']),
      jobsCompleted: (json['jobs_completed'] as num?)?.toInt(),
      serviceRadiusKm: (json['service_radius_km'] as num?)?.toDouble(),
      verificationStatus: json['verification_status'] as String?,
      services: servicesJson is List
          ? servicesJson
                .whereType<Map<String, dynamic>>()
                .map(TradespersonService.fromJson)
                .toList()
          : const [],
      portfolio: portfolioJson is List
          ? portfolioJson
                .whereType<Map<String, dynamic>>()
                .map((p) => p['url'])
                .whereType<String>()
                .where((u) => u.isNotEmpty)
                .toList()
          : const [],
      isFavorite: json['is_favorite'] == true,
      reviews: reviews,
    );
  }
}

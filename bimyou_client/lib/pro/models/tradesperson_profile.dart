import 'document.dart';
import 'tradesperson_service.dart';
import 'package:bimyou_client/helper/json_num.dart';

enum VerificationStatus { pending, approved, rejected }

VerificationStatus verificationStatusFromString(String? value) {
  switch (value) {
    case 'approved':
      return VerificationStatus.approved;
    case 'rejected':
      return VerificationStatus.rejected;
    default:
      return VerificationStatus.pending;
  }
}

class TradespersonProfile {
  TradespersonProfile({
    required this.id,
    this.bio,
    this.address,
    this.city,
    required this.yearsExperience,
    required this.verificationStatus,
    required this.serviceRadiusKm,
    this.lat,
    this.lng,
    required this.ratingAvg,
    required this.jobsCompleted,
    this.services = const [],
    this.documents = const [],
  });

  final int id;
  final String? bio;
  final String? address;
  final String? city;
  final int yearsExperience;
  final VerificationStatus verificationStatus;
  final int serviceRadiusKm;
  final double? lat;
  final double? lng;
  final double ratingAvg;
  final int jobsCompleted;
  final List<TradespersonService> services;
  final List<TradespersonDocument> documents;

  factory TradespersonProfile.fromJson(Map<String, dynamic> json) {
    final servicesJson = json['services'];
    final documentsJson = json['documents'];

    return TradespersonProfile(
      id: json['id'] as int,
      bio: json['bio'] as String?,
      address: json['address'] as String?,
      city: json['city'] as String?,
      yearsExperience: (json['years_experience'] as num?)?.toInt() ?? 0,
      verificationStatus: verificationStatusFromString(
        json['verification_status'] as String?,
      ),
      serviceRadiusKm: (json['service_radius_km'] as num?)?.toInt() ?? 10,
      lat: asDouble(json['lat']),
      lng: asDouble(json['lng']),
      ratingAvg: asDouble(json['rating_avg']) ?? 0,
      jobsCompleted: (json['jobs_completed'] as num?)?.toInt() ?? 0,
      services: servicesJson is List
          ? servicesJson
                .whereType<Map<String, dynamic>>()
                .map(TradespersonService.fromJson)
                .toList()
          : const [],
      documents: documentsJson is List
          ? documentsJson
                .whereType<Map<String, dynamic>>()
                .map(TradespersonDocument.fromJson)
                .toList()
          : const [],
    );
  }
}

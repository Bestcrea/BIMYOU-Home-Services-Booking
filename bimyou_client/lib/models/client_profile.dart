import 'package:bimyou_client/helper/json_num.dart';
class ClientProfile {
  ClientProfile({
    this.id,
    this.defaultAddress,
    this.defaultCity,
    this.defaultLat,
    this.defaultLng,
  });

  final int? id;
  final String? defaultAddress;
  final String? defaultCity;
  final double? defaultLat;
  final double? defaultLng;

  factory ClientProfile.fromJson(Map<String, dynamic> json) {
    return ClientProfile(
      id: json['id'] as int?,
      defaultAddress: json['default_address'] as String?,
      defaultCity: json['default_city'] as String?,
      defaultLat: asDouble(json['default_lat']),
      defaultLng: asDouble(json['default_lng']),
    );
  }
}

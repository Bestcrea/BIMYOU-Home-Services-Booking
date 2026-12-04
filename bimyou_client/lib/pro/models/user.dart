import 'tradesperson_profile.dart';

class BimyouUser {
  BimyouUser({
    required this.id,
    required this.name,
    this.email,
    this.phone,
    required this.role,
    required this.status,
    this.avatarPath,
    this.avatarUrl,
    this.tradespersonProfile,
  });

  final int id;
  final String name;
  final String? email;
  final String? phone;
  final String role;
  final String status;
  final String? avatarPath;
  final String? avatarUrl;
  final TradespersonProfile? tradespersonProfile;

  factory BimyouUser.fromJson(Map<String, dynamic> json) {
    final profileJson = json['tradesperson_profile'];
    return BimyouUser(
      id: json['id'] as int,
      name: json['name'] as String? ?? '',
      email: json['email'] as String?,
      phone: json['phone'] as String?,
      role: json['role'] as String? ?? 'tradesperson',
      status: json['status'] as String? ?? 'active',
      avatarPath: json['avatar_path'] as String?,
      avatarUrl: json['avatar_url'] as String?,
      tradespersonProfile: profileJson is Map<String, dynamic>
          ? TradespersonProfile.fromJson(profileJson)
          : null,
    );
  }
}

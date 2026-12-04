import 'client_profile.dart';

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
    this.clientProfile,
  });

  final int id;
  final String name;
  final String? email;
  final String? phone;
  final String role;
  final String status;
  final String? avatarPath;
  final String? avatarUrl;
  final ClientProfile? clientProfile;

  factory BimyouUser.fromJson(Map<String, dynamic> json) {
    final profileJson = json['client_profile'];
    return BimyouUser(
      id: json['id'] as int,
      name: json['name'] as String? ?? '',
      email: json['email'] as String?,
      phone: json['phone'] as String?,
      role: json['role'] as String? ?? 'client',
      status: json['status'] as String? ?? 'active',
      avatarPath: json['avatar_path'] as String?,
      avatarUrl: json['avatar_url'] as String?,
      clientProfile: profileJson is Map<String, dynamic>
          ? ClientProfile.fromJson(profileJson)
          : null,
    );
  }
}

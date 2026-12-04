import 'package:bimyou_client/helper/json_num.dart';
/// One photo of a listing (`images[]` of the property resource).
class PropertyImage {
  PropertyImage({required this.id, required this.url});

  final int id;
  final String url;

  factory PropertyImage.fromJson(Map<String, dynamic> json) {
    return PropertyImage(
      id: (json['id'] as num?)?.toInt() ?? 0,
      url: json['url'] as String? ?? '',
    );
  }
}

/// Values the API accepts for a listing (see `GET /properties/options`).
/// They are fixed by the backend enums, so the apps keep them here instead of
/// making a request before every screen.
class PropertyKinds {
  PropertyKinds._();

  static const String sale = 'sale';
  static const String rent = 'rent';
  static const List<String> listingTypes = [sale, rent];

  static const List<String> types = [
    'apartment',
    'villa',
    'house',
    'riad',
    'land',
    'farm',
    'shop',
    'office',
    'warehouse',
    'other',
  ];

  /// Types described by an area only: no bedrooms, bathrooms or floor.
  static const List<String> roomless = ['land', 'farm'];

  static bool hasRooms(String type) => !roomless.contains(type);

  static const List<String> amenities = [
    'parking',
    'elevator',
    'terrace',
    'balcony',
    'garden',
    'pool',
    'security',
    'air_conditioning',
    'heating',
    'sea_view',
    'furnished',
    'cellar',
  ];

  /// Statuses of a listing as the owner sees them.
  static const String pending = 'pending';
  static const String published = 'published';
  static const String rejected = 'rejected';
  static const String archived = 'archived';
}

/// A real-estate listing (`PropertyResource`). Prices are in minor units.
/// The owner-only fields (`address`, `rejectionReason`, `viewsCount`,
/// `inquiriesCount`) are null for everybody else.
class Property {
  Property({
    required this.id,
    required this.title,
    required this.listingType,
    required this.propertyType,
    required this.status,
    required this.price,
    required this.currency,
    required this.city,
    this.slug,
    this.description = '',
    this.district,
    this.address,
    this.lat,
    this.lng,
    this.surfaceM2,
    this.landAreaM2,
    this.bedrooms,
    this.bathrooms,
    this.floor,
    this.yearBuilt,
    this.amenities = const [],
    this.isFeatured = false,
    this.coverUrl,
    this.images = const [],
    this.ownerName,
    this.ownerId,
    this.contactName,
    this.agencyName,
    this.contactPhone,
    this.contactWhatsapp,
    this.contactIsAgent = false,
    this.contactAvatarUrl,
    this.rejectionReason,
    this.viewsCount,
    this.inquiriesCount,
    this.publishedAt,
  });

  final int id;
  final String? slug;
  final String title;
  final String description;
  final String listingType;
  final String propertyType;
  final String status;

  /// Minor units (centimes).
  final int price;
  final String currency;
  final String city;
  final String? district;
  final String? address;
  final double? lat;
  final double? lng;
  final int? surfaceM2;
  final int? landAreaM2;
  final int? bedrooms;
  final int? bathrooms;
  final int? floor;
  final int? yearBuilt;
  final List<String> amenities;
  final bool isFeatured;
  final String? coverUrl;
  final List<PropertyImage> images;
  final String? ownerName;

  /// The user who published it (an agent or a professional): the in-app chat
  /// and the agent page open from here.
  final int? ownerId;

  /// How to reach the publisher (`contact` of the API).
  final String? contactName;
  final String? agencyName;
  final String? contactPhone;
  final String? contactWhatsapp;
  final bool contactIsAgent;
  final String? contactAvatarUrl;
  final String? rejectionReason;
  final int? viewsCount;
  final int? inquiriesCount;
  final DateTime? publishedAt;

  bool get isRent => listingType == PropertyKinds.rent;
  bool get hasRooms => PropertyKinds.hasRooms(propertyType);

  /// First photo: the cover, or the first image when the cover is missing.
  String? get firstImageUrl {
    final cover = coverUrl;
    if (cover != null && cover.isNotEmpty) return cover;
    return images.isEmpty ? null : images.first.url;
  }

  /// "District, City" or just the city.
  String get location {
    final d = district;
    if (d == null || d.trim().isEmpty) return city;
    return '${d.trim()}, $city';
  }

  /// The main area to show: built surface, else the land area.
  int? get mainArea => surfaceM2 ?? landAreaM2;

  factory Property.fromJson(Map<String, dynamic> json) {
    final imagesJson = json['images'];
    final amenitiesJson = json['amenities'];
    final owner = json['owner'];
    final contact = json['contact'];

    return Property(
      id: (json['id'] as num).toInt(),
      slug: json['slug'] as String?,
      title: json['title'] as String? ?? '',
      description: json['description'] as String? ?? '',
      listingType: json['listing_type'] as String? ?? PropertyKinds.sale,
      propertyType: json['property_type'] as String? ?? 'other',
      status: json['status'] as String? ?? PropertyKinds.published,
      price: (json['price'] as num?)?.toInt() ?? 0,
      currency: json['currency'] as String? ?? '',
      city: json['city'] as String? ?? '',
      district: json['district'] as String?,
      address: json['address'] as String?,
      lat: asDouble(json['lat']),
      lng: asDouble(json['lng']),
      surfaceM2: (json['surface_m2'] as num?)?.toInt(),
      landAreaM2: (json['land_area_m2'] as num?)?.toInt(),
      bedrooms: (json['bedrooms'] as num?)?.toInt(),
      bathrooms: (json['bathrooms'] as num?)?.toInt(),
      floor: (json['floor'] as num?)?.toInt(),
      yearBuilt: (json['year_built'] as num?)?.toInt(),
      amenities: amenitiesJson is List
          ? amenitiesJson.whereType<String>().toList()
          : const [],
      isFeatured: json['is_featured'] == true,
      coverUrl: json['cover_url'] as String?,
      images: imagesJson is List
          ? imagesJson
                .whereType<Map<String, dynamic>>()
                .map(PropertyImage.fromJson)
                .toList()
          : const [],
      ownerName: owner is Map<String, dynamic>
          ? owner['name'] as String?
          : null,
      ownerId: owner is Map<String, dynamic>
          ? (owner['id'] as num?)?.toInt()
          : null,
      contactName: contact is Map<String, dynamic>
          ? contact['name'] as String?
          : null,
      agencyName: contact is Map<String, dynamic>
          ? contact['agency_name'] as String?
          : null,
      contactPhone: contact is Map<String, dynamic>
          ? contact['phone'] as String?
          : null,
      contactWhatsapp: contact is Map<String, dynamic>
          ? contact['whatsapp'] as String?
          : null,
      contactIsAgent: contact is Map<String, dynamic> && contact['is_agent'] == true,
      contactAvatarUrl: contact is Map<String, dynamic>
          ? contact['avatar_url'] as String?
          : null,
      rejectionReason: json['rejection_reason'] as String?,
      viewsCount: (json['views_count'] as num?)?.toInt(),
      inquiriesCount: (json['inquiries_count'] as num?)?.toInt(),
      publishedAt: json['published_at'] is String
          ? DateTime.tryParse(json['published_at'] as String)?.toLocal()
          : null,
    );
  }
}

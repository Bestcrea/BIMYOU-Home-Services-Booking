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

  /// Limits enforced by the backend (config/bimyou.php `properties`).
  static const int maxImages = 12;
  static const int maxImageBytes = 5 * 1024 * 1024;

  /// Statuses of a listing as the owner sees them.
  static const String pending = 'pending';
  static const String published = 'published';
  static const String rejected = 'rejected';
  static const String archived = 'archived';
  static const String sold = 'sold';
  static const String rented = 'rented';

  /// Building conditions and land uses the backend accepts.
  static const List<String> conditions = [
    'new',
    'good',
    'to_renovate',
    'under_construction',
  ];
  static const List<String> landUses = [
    'constructible',
    'agricultural',
    'industrial',
    'other',
  ];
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
    this.livingAreaM2,
    this.livingRooms,
    this.floorsTotal,
    this.parkingSpaces,
    this.condition,
    this.availableFrom,
    this.landUse,
    this.frontageM,
    this.roadAccess,
    this.urbanInfo,
    this.amenities = const [],
    this.isFeatured = false,
    this.coverUrl,
    this.images = const [],
    this.ownerName,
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

  // Buildings
  final int? livingAreaM2;
  final int? livingRooms;
  final int? floorsTotal;
  final int? parkingSpaces;

  /// One of [PropertyKinds.conditions].
  final String? condition;

  /// `yyyy-MM-dd`.
  final String? availableFrom;

  // Land
  /// One of [PropertyKinds.landUses].
  final String? landUse;
  final int? frontageM;
  final bool? roadAccess;
  final String? urbanInfo;

  final List<String> amenities;
  final bool isFeatured;
  final String? coverUrl;
  final List<PropertyImage> images;
  final String? ownerName;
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
      livingAreaM2: (json['living_area_m2'] as num?)?.toInt(),
      livingRooms: (json['living_rooms'] as num?)?.toInt(),
      floorsTotal: (json['floors_total'] as num?)?.toInt(),
      parkingSpaces: (json['parking_spaces'] as num?)?.toInt(),
      condition: json['condition'] as String?,
      availableFrom: json['available_from'] as String?,
      landUse: json['land_use'] as String?,
      frontageM: (json['frontage_m'] as num?)?.toInt(),
      roadAccess: json['road_access'] is bool
          ? json['road_access'] as bool
          : null,
      urbanInfo: json['urban_info'] as String?,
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
      rejectionReason: json['rejection_reason'] as String?,
      viewsCount: (json['views_count'] as num?)?.toInt(),
      inquiriesCount: (json['inquiries_count'] as num?)?.toInt(),
      publishedAt: json['published_at'] is String
          ? DateTime.tryParse(json['published_at'] as String)?.toLocal()
          : null,
    );
  }
}

/// A message or visit request received on one of the pro's listings
/// (`PropertyInquiryResource`). Includes the sender's contact details.
class PropertyInquiry {
  PropertyInquiry({
    required this.id,
    required this.propertyId,
    required this.type,
    required this.name,
    required this.message,
    required this.status,
    this.userId,
    this.scheduledAt,
    this.responseNote,
    this.propertyTitle,
    this.email,
    this.phone,
    this.preferredAt,
    this.createdAt,
  });

  final int id;
  final int propertyId;
  final String? propertyTitle;

  /// The signed-in client who wrote it (null for a guest): the agent can
  /// answer in the in-app chat.
  final int? userId;

  /// Visit date confirmed by the agent, and the note sent with the answer.
  final DateTime? scheduledAt;
  final String? responseNote;

  /// `message` or `visit`.
  final String type;
  final String name;
  final String? email;
  final String? phone;
  final String message;
  final DateTime? preferredAt;

  /// `new`, `read`, `accepted`, `declined` or `archived`.
  final String status;
  final DateTime? createdAt;

  bool get isVisit => type == 'visit';
  bool get isNew => status == 'new';
  bool get isAnswered => status == 'accepted' || status == 'declined';

  factory PropertyInquiry.fromJson(Map<String, dynamic> json) {
    DateTime? date(Object? value) =>
        value is String ? DateTime.tryParse(value)?.toLocal() : null;

    return PropertyInquiry(
      id: (json['id'] as num).toInt(),
      propertyId: (json['property_id'] as num?)?.toInt() ?? 0,
      userId: (json['user_id'] as num?)?.toInt(),
      scheduledAt: date(json['scheduled_at']),
      responseNote: json['response_note'] as String?,
      propertyTitle: json['property_title'] as String?,
      type: json['type'] as String? ?? 'message',
      name: json['name'] as String? ?? '',
      email: json['email'] as String?,
      phone: json['phone'] as String?,
      message: json['message'] as String? ?? '',
      preferredAt: date(json['preferred_at']),
      status: json['status'] as String? ?? 'new',
      createdAt: date(json['created_at']),
    );
  }
}

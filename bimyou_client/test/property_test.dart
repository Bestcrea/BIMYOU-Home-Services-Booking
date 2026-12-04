import 'package:bimyou_client/helper/property_format.dart';
import 'package:bimyou_client/l10n/l10n.dart';
import 'package:bimyou_client/models/property.dart';
import 'package:bimyou_client/models/service_category.dart';
import 'package:bimyou_client/services/property_service.dart';
import 'package:flutter_test/flutter_test.dart';

Map<String, dynamic> _json({String listingType = 'sale'}) => {
  'id': 7,
  'slug': 'villa-agadir',
  'title': 'Villa avec piscine',
  'description': 'Belle villa à deux pas de la plage.',
  'listing_type': listingType,
  'property_type': 'villa',
  'status': 'published',
  'price': 250000000,
  'currency': 'MAD',
  'price_period': listingType == 'rent' ? 'month' : null,
  'city': 'Agadir',
  'district': 'Founty',
  'lat': 30.4,
  'lng': -9.6,
  'surface_m2': 320,
  'land_area_m2': 600,
  'bedrooms': 4,
  'bathrooms': 3,
  'floor': null,
  'year_built': 2018,
  'amenities': ['pool', 'garden'],
  'is_featured': true,
  'cover_url': 'https://bimyou.ma/storage/a.jpg',
  'images': [
    {'id': 1, 'url': 'https://bimyou.ma/storage/a.jpg', 'sort_order': 0},
    {'id': 2, 'url': 'https://bimyou.ma/storage/b.jpg', 'sort_order': 1},
  ],
  'owner': {'id': 3, 'name': 'Karim B.'},
  'published_at': '2026-10-01T10:00:00+00:00',
};

void main() {
  setUp(() => L10n.code = 'en');

  test('Property.fromJson reads a public listing', () {
    final p = Property.fromJson(_json());
    expect(p.id, 7);
    expect(p.price, 250000000);
    expect(p.isRent, isFalse);
    expect(p.hasRooms, isTrue);
    expect(p.location, 'Founty, Agadir');
    expect(p.mainArea, 320);
    expect(p.images, hasLength(2));
    expect(p.firstImageUrl, 'https://bimyou.ma/storage/a.jpg');
    expect(p.amenities, ['pool', 'garden']);
    expect(p.ownerName, 'Karim B.');
    expect(p.inquiriesCount, isNull);
  });

  test('land has no rooms and falls back to the land area', () {
    final p = Property.fromJson({
      ..._json(),
      'property_type': 'land',
      'surface_m2': null,
      'district': null,
    });
    expect(p.hasRooms, isFalse);
    expect(p.mainArea, 600);
    expect(p.location, 'Agadir');
  });

  test('rent prices get the per month suffix', () {
    final rent = Property.fromJson(_json(listingType: 'rent'));
    expect(PropertyFormat.price(rent), contains('/ month'));
    final sale = Property.fromJson(_json());
    expect(PropertyFormat.price(sale), isNot(contains('/ month')));
  });

  test('PropertyQuery only sends what is set', () {
    expect(const PropertyQuery().toParams(page: 2), {
      'page': '2',
      'per_page': '15',
    });
    const query = PropertyQuery(
      listingType: 'sale',
      propertyType: 'land',
      city: 'Agadir',
      minPrice: 100000,
      bedrooms: 3,
      sort: 'price_asc',
    );
    expect(query.toParams(page: 1), {
      'page': '1',
      'per_page': '15',
      'listing_type': 'sale',
      'property_type': 'land',
      'city': 'Agadir',
      'min_price': '100000',
      'bedrooms': '3',
      'sort': 'price_asc',
    });
  });

  test('real-estate categories are recognised', () {
    ServiceCategory category(String slug) =>
        ServiceCategory(id: 1, name: slug, slug: slug);

    expect(category('land-houses-for-sale').isRealEstate, isTrue);
    expect(category('land-houses-for-sale-villas-for-sale').isRealEstate, isTrue);
    expect(
      category('land-houses-for-sale-villas-for-sale').realEstatePropertyType,
      'villa',
    );
    expect(category('land-surveyors').isRealEstate, isFalse);
    expect(category('plumbers').isRealEstate, isFalse);
  });
}

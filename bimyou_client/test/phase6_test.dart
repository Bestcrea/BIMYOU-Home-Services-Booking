import 'package:bimyou_client/models/property.dart';
import 'package:bimyou_client/pro/models/tradesperson_service.dart';
import 'package:bimyou_client/shared/shared_nav.dart';
import 'package:flutter_test/flutter_test.dart';

Map<String, dynamic> _listing(Map<String, dynamic> extra) => {
  'id': 9,
  'slug': 'appartement-casa',
  'title': 'Appartement Maarif',
  'description': 'Lumineux.',
  'listing_type': 'sale',
  'property_type': 'apartment',
  'status': 'published',
  'price': 120000000,
  'currency': 'MAD',
  'city': 'Casablanca',
  'amenities': <String>[],
  'images': <Map<String, dynamic>>[],
  ...extra,
};

void main() {
  group('listing publisher', () {
    test('the owner id and the contact card are read', () {
      final p = Property.fromJson(
        _listing({
          'owner': {'id': 12, 'name': 'Amina I.'},
          'contact': {
            'name': 'Amina Idrissi',
            'agency_name': 'Atlas Immo',
            'phone': '+212600000000',
            'whatsapp': '+212611111111',
            'is_agent': true,
            'avatar_url': null,
          },
        }),
      );
      expect(p.ownerId, 12);
      expect(p.contactName, 'Amina Idrissi');
      expect(p.agencyName, 'Atlas Immo');
      expect(p.contactWhatsapp, '+212611111111');
      expect(p.contactIsAgent, isTrue);
    });

    test('a listing without owner or contact still parses', () {
      final p = Property.fromJson(_listing({}));
      expect(p.ownerId, isNull);
      expect(p.contactWhatsapp, isNull);
      expect(p.contactIsAgent, isFalse);
    });
  });

  group('professional service', () {
    test('contact, availability and gallery are read', () {
      final s = TradespersonService.fromJson({
        'id': 4,
        'category_id': 2,
        'price_type': 'fixed',
        'base_price': 10000,
        'phone': '+212600000000',
        'whatsapp': '+212622222222',
        'availability': 'Lun-Sam 9h-18h',
        'images': [
          {'id': 1, 'url': 'https://bimyou.ma/a.jpg'},
          {'id': 2, 'url': 'https://bimyou.ma/b.jpg'},
        ],
      });
      expect(s.basePrice, 10000);
      expect(s.whatsapp, '+212622222222');
      expect(s.availability, 'Lun-Sam 9h-18h');
      expect(s.images.map((i) => i.id), [1, 2]);
    });

    test('a service without gallery has an empty list', () {
      final s = TradespersonService.fromJson({
        'id': 4,
        'category_id': 2,
      });
      expect(s.images, isEmpty);
      expect(s.phone, isNull);
    });
  });

  group('money', () {
    test('minor units are shown as whole dirhams with thousands spaces', () {
      expect(sharedMoney(10000, 'MAD'), '100 DH');
      // Thousands are separated by a non-breaking space so a number never wraps.
      expect(sharedMoney(110000000, null), '1\u00A0100\u00A0000 DH');
      expect(sharedMoney(0, 'MAD'), '0 DH');
    });

    test('centimes are kept, never rounded away', () {
      expect(sharedMoney(5550, 'MAD'), '55,50 DH');
      expect(sharedMoney(5505, null), '55,05 DH');
      expect(sharedMoney(-250, null), '-2,50 DH');
    });

    test('service example: 100 DH + 10 % commission = 110 DH paid', () {
      const base = 10000;
      final commission = (base * 10 / 100).round();
      expect(sharedMoney(base, 'MAD'), '100 DH');
      expect(sharedMoney(commission, 'MAD'), '10 DH');
      expect(sharedMoney(base + commission, 'MAD'), '110 DH');
    });
  });
}

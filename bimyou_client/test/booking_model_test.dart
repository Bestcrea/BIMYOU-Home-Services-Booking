import 'package:bimyou_client/helper/money.dart';
import 'package:bimyou_client/l10n/l10n.dart';
import 'package:bimyou_client/models/booking.dart';
import 'package:flutter_test/flutter_test.dart';

Map<String, dynamic> _booking({
  String status = 'completed',
  Object? isPaid,
  Object? hasReview,
  Object? amount,
}) => {
  'id': 7,
  'status': status,
  'description': 'Leaking tap',
  'address': '12 Rue de Rivoli',
  'scheduled_at': '2026-10-10T08:00:00+00:00',
  'is_paid': ?isPaid,
  'has_review': ?hasReview,
  'amount': ?amount,
};

void main() {
  test(
    'pay and review are offered for completed bookings the server says are open',
    () {
      final booking = Booking.fromJson(
        _booking(isPaid: false, hasReview: false, amount: 5000),
      );
      expect(booking.amount, 5000);
      expect(booking.canPay, isTrue);
      expect(booking.canReview, isTrue);
    },
  );

  test('a paid or reviewed booking hides the matching action', () {
    final booking = Booking.fromJson(_booking(isPaid: true, hasReview: true));
    expect(booking.canPay, isFalse);
    expect(booking.canReview, isFalse);
  });

  test(
    'unknown flags stay optimistic and non-completed bookings never show pay',
    () {
      expect(Booking.fromJson(_booking()).canPay, isTrue);
      expect(Booking.fromJson(_booking(status: 'pending')).canPay, isFalse);
    },
  );

  test('timestamps are converted to local time', () {
    final booking = Booking.fromJson(_booking());
    expect(booking.scheduledAt?.isUtc, isFalse);
  });

  test('Money formats minor units in dirhams (DH)', () {
    L10n.code = 'en';
    expect(Money.format(12050), contains('120.50'));
    expect(Money.format(12050), contains('DH'));
  });

  test('Money uses French patterns for French and Arabic (Latin digits)', () {
    for (final code in ['fr', 'ar']) {
      L10n.code = code;
      expect(Money.format(12050), contains('120,50'));
    }
    L10n.code = 'en';
  });
}

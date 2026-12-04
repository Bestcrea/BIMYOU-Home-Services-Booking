/// Translations for the notifications area. Keys look like `notifications.screen.name`.
const Map<String, Map<String, String>> notificationsStrings = {
  'notifications.empty.title': {
    'ar': 'لا جديد لديك',
    'fr': 'Vous êtes à jour',
    'en': 'You’re all caught up',
  },
  'notifications.empty.message': {
    'ar': 'ستظهر هنا الطلبات والرسائل والدفعات الجديدة.',
    'fr': 'Les nouvelles demandes, messages et paiements apparaîtront ici.',
    'en': 'New requests, messages and payments will show up here.',
  },
  'notifications.unread': {'ar': 'غير مقروء', 'fr': 'Non lue', 'en': 'Unread'},
  'notifications.type.bookingOffered': {
    'ar': 'طلب حجز جديد',
    'fr': 'Nouvelle demande de réservation',
    'en': 'New booking request',
  },
  'notifications.type.bookingStatusChanged': {
    'ar': 'تم تحديث حالة الحجز',
    'fr': 'Statut de la réservation mis à jour',
    'en': 'Booking status updated',
  },
  'notifications.type.messageNew': {
    'ar': 'رسالة جديدة',
    'fr': 'Nouveau message',
    'en': 'New message',
  },
  'notifications.type.paymentCaptured': {
    'ar': 'تم استلام دفعة',
    'fr': 'Paiement reçu',
    'en': 'Payment received',
  },
  'notifications.type.verificationApproved': {
    'ar': 'تم قبول التحقق',
    'fr': 'Vérification approuvée',
    'en': 'Verification approved',
  },
  'notifications.type.verificationRejected': {
    'ar': 'التحقق يحتاج إلى انتباهك',
    'fr': 'La vérification demande votre attention',
    'en': 'Verification needs attention',
  },
  'notifications.type.default': {
    'ar': 'إشعار',
    'fr': 'Notification',
    'en': 'Notification',
  },
};

/// notifications strings. Keys are `notifications.screen.name`; every key has ar, fr and en.
const Map<String, Map<String, String>> notificationsStrings = {
  'notifications.empty': {
    'ar': 'لقد اطّلعت على كل شيء.',
    'fr': 'Vous êtes à jour.',
    'en': "You're all caught up.",
  },
  'notifications.unread': {'ar': 'غير مقروء', 'fr': 'Non lue', 'en': 'Unread'},
  'notifications.booking_ref': {
    'ar': 'الحجز رقم {n}',
    'fr': 'Réservation n° {n}',
    'en': 'Booking #{n}',
  },
  'notifications.type.booking_offered': {
    'ar': 'طلب حجز جديد',
    'fr': 'Nouvelle demande de réservation',
    'en': 'New booking request',
  },
  'notifications.type.status_changed': {
    'ar': 'تم تحديث حالة الحجز',
    'fr': 'Statut de la réservation mis à jour',
    'en': 'Booking status updated',
  },
  'notifications.type.message_new': {
    'ar': 'رسالة جديدة',
    'fr': 'Nouveau message',
    'en': 'New message',
  },
  'notifications.type.payment': {
    'ar': 'تم استلام الدفعة',
    'fr': 'Paiement reçu',
    'en': 'Payment received',
  },
  'notifications.type.verification_approved': {
    'ar': 'تمت الموافقة على التحقق',
    'fr': 'Vérification approuvée',
    'en': 'Verification approved',
  },
  'notifications.type.verification_rejected': {
    'ar': 'التحقق يحتاج إلى انتباهك',
    'fr': 'La vérification nécessite votre attention',
    'en': 'Verification needs attention',
  },
  'notifications.type.generic': {
    'ar': 'إشعار',
    'fr': 'Notification',
    'en': 'Notification',
  },
};

/// Booking status strings. Keys are `status.name`; every key has ar, fr and en.
///
/// `status.<api value>` is the label of a booking status; `status.desc.<api
/// value>` is the one-line explanation shown in the booking detail header.
const Map<String, Map<String, String>> statusStrings = {
  'status.pending': {'ar': 'قيد الانتظار', 'fr': 'En attente', 'en': 'Pending'},
  'status.accepted': {'ar': 'مقبول', 'fr': 'Acceptée', 'en': 'Accepted'},
  'status.in_progress': {
    'ar': 'قيد التنفيذ',
    'fr': 'En cours',
    'en': 'In progress',
  },
  'status.completed': {'ar': 'مكتمل', 'fr': 'Terminée', 'en': 'Completed'},
  'status.cancelled': {'ar': 'ملغى', 'fr': 'Annulée', 'en': 'Cancelled'},
  'status.disputed': {'ar': 'قيد النزاع', 'fr': 'En litige', 'en': 'Disputed'},
  'status.desc.pending': {
    'ar': 'في انتظار قبول المحترف لطلبك.',
    'fr': 'En attente de l\'acceptation de votre demande par le professionnel.',
    'en': 'Waiting for the pro to accept your request.',
  },
  'status.desc.accepted': {
    'ar': 'قبل المحترف طلبك. يمكنك التواصل معه للاتفاق على التفاصيل.',
    'fr':
        'Le professionnel a accepté votre demande. Vous pouvez échanger avec lui pour convenir des détails.',
    'en':
        'The pro accepted your request. You can chat to agree on the details.',
  },
  'status.desc.in_progress': {
    'ar': 'العمل قيد التنفيذ.',
    'fr': 'La prestation est en cours.',
    'en': 'The job is under way.',
  },
  'status.desc.completed': {
    'ar': 'تم إنجاز العمل.',
    'fr': 'La prestation est terminée.',
    'en': 'The job is done.',
  },
  'status.desc.cancelled': {
    'ar': 'تم إلغاء هذا الحجز.',
    'fr': 'Cette réservation a été annulée.',
    'en': 'This booking was cancelled.',
  },
  'status.desc.disputed': {
    'ar': 'تم الإبلاغ عن مشكلة في هذا الحجز. يقوم فريقنا بمراجعتها.',
    'fr':
        'Un problème a été signalé sur cette réservation. Notre équipe l\'examine.',
    'en':
        'A problem has been reported on this booking. Our team is reviewing it.',
  },
};

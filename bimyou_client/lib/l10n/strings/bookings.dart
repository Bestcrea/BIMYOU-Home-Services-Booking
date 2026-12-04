/// Bookings list, booking detail and messages tab strings. Keys are
/// `bookings.screen.name`; every key has ar, fr and en.
///
/// `{ref}` is the booking reference ("#12", already direction-isolated) and
/// `{amount}` a formatted amount (also direction-isolated).
const Map<String, Map<String, String>> bookingsStrings = {
  'bookings.filter.all': {'ar': 'الكل', 'fr': 'Toutes', 'en': 'All'},
  'bookings.list.empty': {
    'ar': 'لا توجد حجوزات بعد. ابحث عن محترف للبدء.',
    'fr':
        'Aucune réservation pour le moment. Trouvez un professionnel pour commencer.',
    'en': 'No bookings yet. Find a pro to get started.',
  },
  'bookings.list.empty_filtered': {
    'ar': 'لا توجد حجوزات بالحالة: {status}.',
    'fr': 'Aucune réservation avec le statut : {status}.',
    'en': 'No bookings with status: {status}.',
  },
  'bookings.list.booking_n': {
    'ar': 'الحجز {ref}',
    'fr': 'Réservation {ref}',
    'en': 'Booking {ref}',
  },
  'bookings.list.waiting': {
    'ar': 'في انتظار قبول أحد المحترفين',
    'fr': 'En attente de l\'acceptation d\'un professionnel',
    'en': 'Waiting for a pro to accept',
  },
  'bookings.your_pro': {
    'ar': 'المحترف الخاص بك',
    'fr': 'Votre professionnel',
    'en': 'Your pro',
  },
  'bookings.messages.empty': {
    'ar':
        'لا توجد محادثات بعد. بمجرد أن يقبل المحترف حجزك، يمكنك التواصل معه هنا.',
    'fr':
        'Aucune conversation pour le moment. Dès qu\'un professionnel accepte une réservation, vous pouvez échanger ici.',
    'en':
        'No conversations yet. Once a pro accepts a booking, you can chat here.',
  },
  'bookings.detail.title': {
    'ar': 'الحجز {ref}',
    'fr': 'Réservation {ref}',
    'en': 'Booking {ref}',
  },
  'bookings.detail.not_found': {
    'ar': 'تعذّر العثور على هذا الحجز.',
    'fr': 'Cette réservation est introuvable.',
    'en': 'This booking could not be found.',
  },
  'bookings.detail.info': {
    'ar': 'تفاصيل الحجز',
    'fr': 'Détails de la réservation',
    'en': 'Booking details',
  },
  'bookings.detail.description': {
    'ar': 'الوصف',
    'fr': 'Description',
    'en': 'Description',
  },
  'bookings.detail.address': {
    'ar': 'العنوان',
    'fr': 'Adresse',
    'en': 'Address',
  },
  'bookings.detail.scheduled': {
    'ar': 'الموعد المحدد',
    'fr': 'Prévue le',
    'en': 'Scheduled for',
  },
  'bookings.detail.requested': {
    'ar': 'تاريخ الطلب',
    'fr': 'Demandée le',
    'en': 'Requested on',
  },
  'bookings.detail.amount': {'ar': 'المبلغ', 'fr': 'Montant', 'en': 'Amount'},
  'bookings.detail.paid_notice': {
    'ar': 'تم استلام الدفع. شكرًا لك!',
    'fr': 'Paiement reçu. Merci !',
    'en': 'Payment received. Thank you!',
  },
  'bookings.action.pay': {
    'ar': 'ادفع الآن',
    'fr': 'Payer maintenant',
    'en': 'Pay now',
  },
  'bookings.action.review': {
    'ar': 'اترك تقييمًا',
    'fr': 'Laisser un avis',
    'en': 'Leave a review',
  },
  'bookings.action.message': {
    'ar': 'راسل المحترف',
    'fr': 'Écrire à votre professionnel',
    'en': 'Message your pro',
  },
  'bookings.action.cancel': {
    'ar': 'إلغاء الحجز',
    'fr': 'Annuler la réservation',
    'en': 'Cancel booking',
  },
  'bookings.action.report': {
    'ar': 'الإبلاغ عن مشكلة',
    'fr': 'Signaler un problème',
    'en': 'Report a problem',
  },
  'bookings.cancel.title': {
    'ar': 'هل تريد إلغاء هذا الحجز؟',
    'fr': 'Annuler cette réservation ?',
    'en': 'Cancel this booking?',
  },
  'bookings.cancel.body': {
    'ar': 'لا يمكن التراجع عن الإلغاء.',
    'fr': 'L\'annulation est définitive.',
    'en': 'Cancelling can\'t be undone.',
  },
  'bookings.cancel.keep': {
    'ar': 'الإبقاء على الحجز',
    'fr': 'Conserver la réservation',
    'en': 'Keep booking',
  },
  'bookings.msg.cancelled': {
    'ar': 'تم إلغاء الحجز.',
    'fr': 'La réservation a été annulée.',
    'en': 'Booking cancelled.',
  },
  'bookings.pay.title': {
    'ar': 'هل تريد دفع مقابل هذا الحجز؟',
    'fr': 'Payer cette réservation ?',
    'en': 'Pay for this booking?',
  },
  'bookings.pay.not_now': {
    'ar': 'ليس الآن',
    'fr': 'Pas maintenant',
    'en': 'Not now',
  },
  'bookings.pay.confirm_amount_pro': {
    'ar': 'سيتم خصم {amount} فورًا مقابل العمل الذي أنجزه {name}.',
    'fr':
        'Un montant de {amount} sera débité immédiatement pour la prestation réalisée par {name}.',
    'en':
        'You will be charged {amount} right away for the job completed by {name}.',
  },
  'bookings.pay.confirm_amount': {
    'ar': 'سيتم خصم {amount} فورًا مقابل العمل المنجز.',
    'fr':
        'Un montant de {amount} sera débité immédiatement pour la prestation réalisée.',
    'en': 'You will be charged {amount} right away for the completed job.',
  },
  'bookings.pay.confirm_pro': {
    'ar': 'سيتم الخصم منك فورًا مقابل العمل الذي أنجزه {name}.',
    'fr':
        'Vous serez débité immédiatement pour la prestation réalisée par {name}.',
    'en': 'You will be charged right away for the job completed by {name}.',
  },
  'bookings.pay.confirm_plain': {
    'ar': 'سيتم الخصم منك فورًا مقابل العمل المنجز.',
    'fr': 'Vous serez débité immédiatement pour la prestation réalisée.',
    'en': 'You will be charged right away for the completed job.',
  },
  'bookings.pay.received_title': {
    'ar': 'تم استلام الدفع',
    'fr': 'Paiement reçu',
    'en': 'Payment received',
  },
  'bookings.pay.received_body': {
    'ar': 'لقد دفعت {amount} مقابل الحجز {ref}.',
    'fr': 'Vous avez payé {amount} pour la réservation {ref}.',
    'en': 'You paid {amount} for booking {ref}.',
  },
  'bookings.msg.pay_failed': {
    'ar': 'لم تتم عملية الدفع. يرجى المحاولة مرة أخرى.',
    'fr': 'Le paiement n\'a pas abouti. Veuillez réessayer.',
    'en': 'The payment did not go through. Please try again.',
  },
  'bookings.msg.pay_unconfirmed': {
    'ar':
        'تعذّر تأكيد عملية الدفع. تحقق من هذا الحجز مرة أخرى قبل إعادة المحاولة.',
    'fr':
        'Nous n\'avons pas pu confirmer votre paiement. Consultez de nouveau cette réservation avant de réessayer.',
    'en':
        'We could not confirm your payment. Check this booking again before trying once more.',
  },
  'bookings.review.title': {
    'ar': 'قيّم المحترف',
    'fr': 'Évaluez votre professionnel',
    'en': 'Rate your pro',
  },
  'bookings.review.star': {
    'ar': 'التقييم: {n} من 5',
    'fr': 'Note : {n} sur 5',
    'en': 'Rating: {n} of 5',
  },
  'bookings.review.comment': {
    'ar': 'تعليق (اختياري)',
    'fr': 'Commentaire (facultatif)',
    'en': 'Comment (optional)',
  },
  'bookings.review.submit': {
    'ar': 'إرسال التقييم',
    'fr': 'Envoyer l\'avis',
    'en': 'Submit review',
  },
  'bookings.msg.reviewed': {
    'ar': 'شكرًا على تقييمك!',
    'fr': 'Merci pour votre avis !',
    'en': 'Thanks for your review!',
  },
  'bookings.dispute.hint': {
    'ar': 'ما الذي حدث؟',
    'fr': 'Que s\'est-il passé ?',
    'en': 'What went wrong?',
  },
  'bookings.msg.reported': {
    'ar': 'تم إرسال البلاغ. سيقوم فريقنا بمراجعته.',
    'fr': 'Problème signalé. Notre équipe va l\'examiner.',
    'en': 'Problem reported. Our team will review it.',
  },
  'bookings.guest.title': {
    'ar': 'حجوزاتك تظهر هنا',
    'fr': 'Vos réservations apparaîtront ici',
    'en': 'Your bookings will appear here',
  },
  'bookings.guest.message': {
    'ar': 'سجّل الدخول أو أنشئ حسابًا لحجز حرفي ومتابعة حجوزاتك.',
    'fr':
        'Connectez-vous ou créez un compte pour réserver un professionnel et suivre vos réservations.',
    'en':
        'Sign in or create an account to book a pro and follow your bookings.',
  },
  'bookings.messages.guest.title': {
    'ar': 'تواصل مع الحرفيين',
    'fr': 'Discutez avec vos professionnels',
    'en': 'Chat with your pros',
  },
  'bookings.messages.guest.message': {
    'ar': 'عندما يقبل الحرفي طلبك يمكنك مراسلته هنا. سجّل الدخول للبدء.',
    'fr':
        'Dès qu’un professionnel accepte votre demande, vous pouvez lui écrire ici. Connectez-vous pour commencer.',
    'en':
        'Once a pro accepts your request, you can message them here. Sign in to get started.',
  },
};

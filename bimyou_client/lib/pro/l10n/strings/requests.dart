/// Translations for the requests area. Keys look like `requests.screen.name`.
const Map<String, Map<String, String>> requestsStrings = {
  'requests.booking.number': {
    'ar': 'حجز رقم {id}',
    'fr': 'Réservation n° {id}',
    'en': 'Booking #{id}',
  },
  'requests.filter.all': {'ar': 'الكل', 'fr': 'Toutes', 'en': 'All'},
  'requests.list.emptyTitle': {
    'ar': 'لا توجد طلبات',
    'fr': 'Aucune demande',
    'en': 'No requests',
  },
  'requests.list.emptyAll': {
    'ar': 'ستظهر هنا طلبات الحجز الجديدة من العملاء.',
    'fr':
        'Les nouvelles demandes de réservation de vos clients apparaîtront ici.',
    'en': 'New booking requests from clients will appear here.',
  },
  'requests.list.emptyFiltered': {
    'ar': 'لا توجد لديك طلبات بحالة «{status}» حاليًا.',
    'fr': 'Vous n’avez aucune demande « {status} » pour le moment.',
    'en': 'You have no {status} requests right now.',
  },
  'requests.client': {'ar': 'العميل', 'fr': 'Client', 'en': 'Client'},
  'requests.messages.emptyTitle': {
    'ar': 'لا توجد محادثات بعد',
    'fr': 'Aucune conversation pour le moment',
    'en': 'No conversations yet',
  },
  'requests.messages.emptyMessage': {
    'ar': 'بعد قبولك لطلب ما، يمكنك مراسلة العميل من هنا.',
    'fr': 'Une fois une demande acceptée, vous pourrez écrire au client ici.',
    'en': 'Once you accept a request, you can message the client here.',
  },
  'requests.detail.service': {'ar': 'الخدمة', 'fr': 'Service', 'en': 'Service'},
  'requests.detail.infoTitle': {
    'ar': 'التفاصيل',
    'fr': 'Informations',
    'en': 'Details',
  },
  'requests.detail.address': {
    'ar': 'العنوان',
    'fr': 'Adresse',
    'en': 'Address',
  },
  'requests.detail.addressMissing': {
    'ar': 'غير محدد',
    'fr': 'Non renseignée',
    'en': 'Not provided',
  },
  'requests.detail.clientUnavailable': {
    'ar': 'غير متوفر',
    'fr': 'Non disponible',
    'en': 'Not available',
  },
  'requests.detail.scheduled': {
    'ar': 'الموعد المحدد',
    'fr': 'Prévue le',
    'en': 'Scheduled for',
  },
  'requests.detail.requestedOn': {
    'ar': 'تاريخ الطلب',
    'fr': 'Demandée le',
    'en': 'Requested on',
  },
  'requests.detail.description': {
    'ar': 'الوصف',
    'fr': 'Description',
    'en': 'Description',
  },
  'requests.detail.noDescription': {
    'ar': 'لم يتم تقديم أي وصف.',
    'fr': 'Aucune description fournie.',
    'en': 'No description provided.',
  },
  'requests.detail.openMaps': {
    'ar': 'فتح في الخرائط',
    'fr': 'Ouvrir dans Maps',
    'en': 'Open in maps',
  },
  'requests.detail.messageClient': {
    'ar': 'مراسلة العميل',
    'fr': 'Écrire au client',
    'en': 'Message client',
  },
  'requests.detail.notFoundTitle': {
    'ar': 'الحجز غير موجود',
    'fr': 'Réservation introuvable',
    'en': 'Booking not found',
  },
  'requests.detail.blockedNotice': {
    'ar':
        'حسابك غير موثَّق حاليًا، لذلك لا يمكنك قبول طلبات جديدة. راجع صفحة التحقق في القائمة. لا يزال بإمكانك رفض هذا الطلب.',
    'fr':
        'Votre compte n’est pas vérifié pour le moment, vous ne pouvez donc pas accepter de nouvelles demandes. Consultez l’écran Vérification dans le menu. Vous pouvez toujours refuser cette demande.',
    'en':
        'Your account is not verified right now, so you cannot accept new requests. Check the Verification screen in the menu. You can still decline this request.',
  },
  'requests.detail.hint.pending': {
    'ar': 'هذا الطلب بانتظار ردّك.',
    'fr': 'Cette demande attend votre réponse.',
    'en': 'This request is waiting for your reply.',
  },
  'requests.detail.hint.accepted': {
    'ar': 'تم قبول الطلب. ابدأ العمل عندما تكون جاهزًا.',
    'fr': 'Demande acceptée. Démarrez la mission quand vous êtes prêt.',
    'en': 'Request accepted. Start the job when you are ready.',
  },
  'requests.detail.hint.inProgress': {
    'ar': 'العمل جارٍ حاليًا.',
    'fr': 'La mission est en cours.',
    'en': 'This job is in progress.',
  },
  'requests.detail.hint.completed': {
    'ar': 'تم إنجاز هذا العمل.',
    'fr': 'Cette mission est terminée.',
    'en': 'This job is complete.',
  },
  'requests.detail.hint.cancelled': {
    'ar': 'تم إلغاء هذا الحجز.',
    'fr': 'Cette réservation a été annulée.',
    'en': 'This booking was cancelled.',
  },
  'requests.detail.hint.disputed': {
    'ar': 'هذا الحجز محل نزاع.',
    'fr': 'Cette réservation fait l’objet d’un litige.',
    'en': 'This booking is under dispute.',
  },
  'requests.action.accept': {'ar': 'قبول', 'fr': 'Accepter', 'en': 'Accept'},
  'requests.action.start': {
    'ar': 'بدء العمل',
    'fr': 'Démarrer la mission',
    'en': 'Start job',
  },
  'requests.action.complete': {
    'ar': 'تحديد العمل كمنجز',
    'fr': 'Marquer comme terminée',
    'en': 'Mark as complete',
  },
  'requests.action.decline': {'ar': 'رفض', 'fr': 'Refuser', 'en': 'Decline'},
  'requests.action.cancel': {
    'ar': 'إلغاء الحجز',
    'fr': 'Annuler la réservation',
    'en': 'Cancel booking',
  },
  'requests.confirm.decline.title': {
    'ar': 'رفض هذا الطلب؟',
    'fr': 'Refuser cette demande ?',
    'en': 'Decline this request?',
  },
  'requests.confirm.decline.message': {
    'ar':
        'سيتم إبلاغ العميل بأنك لا تستطيع تنفيذ هذا العمل. لا يمكن التراجع عن هذا الإجراء.',
    'fr':
        'Le client sera informé que vous ne pouvez pas prendre cette mission. Cette action est irréversible.',
    'en':
        'The client will be told you cannot take this job. This cannot be undone.',
  },
  'requests.confirm.decline.confirm': {
    'ar': 'رفض الطلب',
    'fr': 'Refuser la demande',
    'en': 'Decline request',
  },
  'requests.confirm.cancel.title': {
    'ar': 'إلغاء هذا الحجز؟',
    'fr': 'Annuler cette réservation ?',
    'en': 'Cancel this booking?',
  },
  'requests.confirm.cancel.message': {
    'ar':
        'سيتم إشعار العميل بأنك تلغي هذا الحجز. لا يمكن التراجع عن هذا الإجراء.',
    'fr':
        'Le client sera informé que vous annulez cette réservation. Cette action est irréversible.',
    'en':
        'The client will be notified that you are cancelling. This cannot be undone.',
  },
  'requests.confirm.cancel.confirm': {
    'ar': 'إلغاء الحجز',
    'fr': 'Annuler la réservation',
    'en': 'Cancel booking',
  },
  'requests.confirm.complete.title': {
    'ar': 'تحديد هذا العمل كمنجز؟',
    'fr': 'Marquer cette mission comme terminée ?',
    'en': 'Mark this job as complete?',
  },
  'requests.confirm.complete.message': {
    'ar': 'لا تؤكد إلا بعد الانتهاء من العمل. لا يمكن التراجع عن هذا الإجراء.',
    'fr':
        'Ne confirmez qu’une fois le travail terminé. Cette action est irréversible.',
    'en': 'Only confirm once the work is finished. This cannot be undone.',
  },
  'requests.confirm.complete.confirm': {
    'ar': 'تحديد كمنجز',
    'fr': 'Marquer comme terminée',
    'en': 'Mark as complete',
  },
  'requests.success.accepted': {
    'ar': 'تم قبول الطلب.',
    'fr': 'Demande acceptée.',
    'en': 'Request accepted.',
  },
  'requests.success.started': {
    'ar': 'تم بدء العمل.',
    'fr': 'Mission démarrée.',
    'en': 'Job started.',
  },
  'requests.success.completed': {
    'ar': 'تم تحديد العمل كمنجز.',
    'fr': 'Mission marquée comme terminée.',
    'en': 'Job marked as complete.',
  },
  'requests.success.declined': {
    'ar': 'تم رفض الطلب.',
    'fr': 'Demande refusée.',
    'en': 'Request declined.',
  },
  'requests.success.cancelled': {
    'ar': 'تم إلغاء الحجز.',
    'fr': 'Réservation annulée.',
    'en': 'Booking cancelled.',
  },
  'requests.success.updated': {
    'ar': 'تم تحديث الحجز.',
    'fr': 'Réservation mise à jour.',
    'en': 'Booking updated.',
  },
  'requests.error.updateFailed': {
    'ar': 'تعذّر تحديث هذا الحجز. يرجى المحاولة مرة أخرى.',
    'fr': 'Impossible de mettre à jour cette réservation. Veuillez réessayer.',
    'en': 'Could not update this booking. Please try again.',
  },
};

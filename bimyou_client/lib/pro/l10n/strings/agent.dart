/// Translations of the real-estate agent space of the professional/agent app
/// (sign-up, sign-in, sold/rented, visit answers, dynamic listing fields).
/// Every key has ar, fr and en.
const Map<String, Map<String, String>> agentStrings = {
  // --- Sign-up / sign-in as an agent ---
  'auth.register.title.agent': {
    'ar': 'إنشاء حساب وكيل عقاري',
    'fr': 'Créer un compte agent immobilier',
    'en': 'Create a real estate agent account',
  },
  'auth.register.subtitle.agent': {
    'ar': 'انشر عقاراتك واستقبل طلبات الزيارة والتواصل.',
    'fr': 'Publiez vos biens et recevez des demandes de visite et de contact.',
    'en': 'Publish your listings and receive visit and contact requests.',
  },
  'auth.register.agency': {
    'ar': 'اسم الوكالة (اختياري)',
    'fr': "Nom de l'agence (facultatif)",
    'en': 'Agency name (optional)',
  },
  'auth.register.whatsapp': {
    'ar': 'رقم واتساب (اختياري)',
    'fr': 'Numéro WhatsApp (facultatif)',
    'en': 'WhatsApp number (optional)',
  },
  'auth.login.title.agent': {
    'ar': 'مساحة الوكلاء العقاريين',
    'fr': 'Espace agent immobilier',
    'en': 'Real estate agent space',
  },
  'auth.login.subtitle.agent': {
    'ar': 'سجّل الدخول لإدارة إعلاناتك وزياراتك.',
    'fr': 'Connectez-vous pour gérer vos annonces et vos visites.',
    'en': 'Sign in to manage your listings and visits.',
  },
  'auth.login.createAgent': {
    'ar': 'إنشاء حساب وكيل عقاري',
    'fr': 'Créer un compte agent',
    'en': 'Create an agent account',
  },
  'auth.login.benefit.agentListings': {
    'ar': 'انشر شققك ومنازلك وأراضيك',
    'fr': 'Publiez appartements, maisons et terrains',
    'en': 'Publish apartments, houses and land',
  },
  'auth.login.benefit.agentVisits': {
    'ar': 'استقبل طلبات الزيارة',
    'fr': 'Recevez des demandes de visite',
    'en': 'Receive visit requests',
  },
  'auth.login.benefit.agentStats': {
    'ar': 'تابع إحصائياتك',
    'fr': 'Suivez vos statistiques',
    'en': 'Follow your statistics',
  },

  // --- Sold / rented ---
  'properties.status.sold': {'ar': 'مباع', 'fr': 'Vendu', 'en': 'Sold'},
  'properties.status.rented': {'ar': 'مكترى', 'fr': 'Loué', 'en': 'Rented'},
  'properties.action.sold': {
    'ar': 'تحديد كمباع',
    'fr': 'Marquer comme vendu',
    'en': 'Mark as sold',
  },
  'properties.action.rented': {
    'ar': 'تحديد كمكترى',
    'fr': 'Marquer comme loué',
    'en': 'Mark as rented',
  },
  'properties.close.title.sold': {
    'ar': 'تحديد الإعلان كمباع؟',
    'fr': 'Marquer cette annonce comme vendue ?',
    'en': 'Mark this listing as sold?',
  },
  'properties.close.title.rented': {
    'ar': 'تحديد الإعلان كمكترى؟',
    'fr': 'Marquer cette annonce comme louée ?',
    'en': 'Mark this listing as rented?',
  },
  'properties.close.message': {
    'ar': '«{title}» لن يظهر بعد الآن في الموقع. يمكنك إعادة فتحه لاحقًا.',
    'fr': '« {title} » ne sera plus visible sur le site. Vous pourrez la rouvrir plus tard.',
    'en': '“{title}” will no longer appear on the site. You can reopen it later.',
  },
  'properties.close.done.sold': {
    'ar': 'تم تحديد الإعلان كمباع.',
    'fr': 'Annonce marquée comme vendue.',
    'en': 'Listing marked as sold.',
  },
  'properties.close.done.rented': {
    'ar': 'تم تحديد الإعلان كمكترى.',
    'fr': 'Annonce marquée comme louée.',
    'en': 'Listing marked as rented.',
  },

  // --- Answering visit requests ---
  'properties.inquiries.filter.accepted': {'ar': 'مقبولة', 'fr': 'Acceptées', 'en': 'Accepted'},
  'properties.inquiries.filter.declined': {'ar': 'مرفوضة', 'fr': 'Refusées', 'en': 'Declined'},
  'properties.inquiries.accept': {'ar': 'قبول الزيارة', 'fr': 'Accepter la visite', 'en': 'Accept visit'},
  'properties.inquiries.decline': {'ar': 'رفض', 'fr': 'Refuser', 'en': 'Decline'},
  'properties.inquiries.acceptTitle': {
    'ar': 'قبول طلب الزيارة',
    'fr': 'Accepter la demande de visite',
    'en': 'Accept the visit request',
  },
  'properties.inquiries.declineTitle': {
    'ar': 'رفض طلب الزيارة',
    'fr': 'Refuser la demande de visite',
    'en': 'Decline the visit request',
  },
  'properties.inquiries.noteHint': {
    'ar': 'رسالة للعميل (اختياري)',
    'fr': 'Message pour le client (facultatif)',
    'en': 'Message for the client (optional)',
  },
  'properties.inquiries.respondDone': {
    'ar': 'تم إرسال ردك.',
    'fr': 'Votre réponse a été envoyée.',
    'en': 'Your answer was sent.',
  },
  'properties.inquiries.respondFailed': {
    'ar': 'تعذر إرسال الرد.',
    'fr': "Impossible d'envoyer la réponse.",
    'en': 'The answer could not be sent.',
  },
  'properties.inquiries.answered.accepted': {
    'ar': 'تم قبول الزيارة',
    'fr': 'Visite acceptée',
    'en': 'Visit accepted',
  },
  'properties.inquiries.answered.declined': {
    'ar': 'تم رفض الزيارة',
    'fr': 'Visite refusée',
    'en': 'Visit declined',
  },
  'properties.inquiries.chat': {'ar': 'مراسلة', 'fr': 'Message', 'en': 'Message'},

  // --- Dynamic listing fields ---
  'properties.form.livingArea': {
    'ar': 'المساحة المسكونة (م²)',
    'fr': 'Surface habitable (m²)',
    'en': 'Living area (m²)',
  },
  'properties.form.livingRooms': {'ar': 'عدد الصالونات', 'fr': 'Salons', 'en': 'Living rooms'},
  'properties.form.floorsTotal': {
    'ar': 'عدد الطوابق في البناية',
    'fr': "Nombre d'étages de l'immeuble",
    'en': 'Floors in the building',
  },
  'properties.form.parking': {'ar': 'أماكن الركن', 'fr': 'Places de parking', 'en': 'Parking spaces'},
  'properties.form.condition': {'ar': 'الحالة', 'fr': 'État du bien', 'en': 'Condition'},
  'properties.form.availableFrom': {
    'ar': 'متاح ابتداءً من',
    'fr': 'Disponible à partir du',
    'en': 'Available from',
  },
  'properties.form.landUse': {'ar': 'تخصيص الأرض', 'fr': 'Usage du terrain', 'en': 'Land use'},
  'properties.form.frontage': {
    'ar': 'الواجهة (م)',
    'fr': 'Façade (m)',
    'en': 'Frontage (m)',
  },
  'properties.form.roadAccess': {
    'ar': 'الوصول عبر طريق',
    'fr': 'Accès à la route',
    'en': 'Road access',
  },
  'properties.form.urbanInfo': {
    'ar': 'معلومات التعمير (اختياري)',
    'fr': "Informations d'urbanisme (facultatif)",
    'en': 'Planning information (optional)',
  },
  'properties.form.section.gps': {'ar': 'الموقع على الخريطة', 'fr': 'Position GPS', 'en': 'GPS position'},
  'properties.form.gps.use': {'ar': 'استخدام موقعي', 'fr': 'Utiliser ma position', 'en': 'Use my location'},
  'properties.form.gps.none': {
    'ar': 'لم يتم تحديد الموقع.',
    'fr': 'Position non renseignée.',
    'en': 'Position not set.',
  },
  'properties.form.gps.clear': {'ar': 'إزالة الموقع', 'fr': 'Effacer la position', 'en': 'Clear position'},
  'properties.form.gps.denied': {
    'ar': 'لم يتم السماح بالوصول إلى الموقع.',
    'fr': "L'accès à la position a été refusé.",
    'en': 'Location access was denied.',
  },
  'properties.form.gps.failed': {
    'ar': 'تعذر تحديد موقعك.',
    'fr': 'Impossible de déterminer votre position.',
    'en': 'Could not determine your position.',
  },
  'properties.condition.new': {'ar': 'جديد', 'fr': 'Neuf', 'en': 'New'},
  'properties.condition.good': {'ar': 'جيد', 'fr': 'Bon état', 'en': 'Good'},
  'properties.condition.to_renovate': {'ar': 'يحتاج إلى ترميم', 'fr': 'À rénover', 'en': 'To renovate'},
  'properties.condition.under_construction': {
    'ar': 'قيد الإنشاء',
    'fr': 'En construction',
    'en': 'Under construction',
  },
  'properties.landUse.constructible': {'ar': 'قابلة للبناء', 'fr': 'Constructible', 'en': 'Buildable'},
  'properties.landUse.agricultural': {'ar': 'فلاحية', 'fr': 'Agricole', 'en': 'Agricultural'},
  'properties.landUse.industrial': {'ar': 'صناعية', 'fr': 'Industriel', 'en': 'Industrial'},
  'properties.landUse.other': {'ar': 'أخرى', 'fr': 'Autre', 'en': 'Other'},
};

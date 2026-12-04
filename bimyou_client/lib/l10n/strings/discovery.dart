/// discovery strings. Keys are `discovery.screen.name`; every key has ar, fr and en.
const Map<String, Map<String, String>> discoveryStrings = {
  'discovery.title': {
    'ar': 'ابحث عن حرفي',
    'fr': 'Trouver un professionnel',
    'en': 'Find a pro',
  },
  'discovery.search.hint': {
    'ar': 'ابحث بالاسم أو الخدمة',
    'fr': 'Rechercher par nom ou service',
    'en': 'Search by name or service',
  },
  'discovery.search.clear': {'ar': 'مسح', 'fr': 'Effacer', 'en': 'Clear'},
  'discovery.filter.all': {'ar': 'الكل', 'fr': 'Tous', 'en': 'All'},
  'discovery.radius.within': {
    'ar': 'ضمن {km} كم',
    'fr': 'Dans un rayon de {km} km',
    'en': 'Within {km} km',
  },
  'discovery.radius.km': {'ar': '{km} كم', 'fr': '{km} km', 'en': '{km} km'},
  'discovery.empty.radius': {
    'ar': 'لم نعثر على حرفيين ضمن {km} كم. جرّب نطاقًا أوسع أو فئة أخرى.',
    'fr':
        'Aucun professionnel trouvé dans un rayon de {km} km. Essayez un rayon plus grand ou une autre catégorie.',
    'en':
        'No pros found within {km} km. Try a larger radius or another category.',
  },
  'discovery.empty.category': {
    'ar': 'لا يوجد حرفيون في هذه الفئة بعد.',
    'fr': 'Aucun professionnel trouvé pour cette catégorie pour le moment.',
    'en': 'No pros found for this category yet.',
  },
  'discovery.empty.no_match': {
    'ar': 'لا توجد نتائج مطابقة لبحثك.',
    'fr': 'Aucun professionnel ne correspond à votre recherche.',
    'en': 'No pros match your search.',
  },
  'discovery.location.showing_all': {
    'ar': '{message} سنعرض جميع الحرفيين.',
    'fr': '{message} Nous affichons tous les professionnels.',
    'en': '{message} Showing all pros.',
  },
  'discovery.card.fallback_name': {
    'ar': 'حرفي',
    'fr': 'Professionnel',
    'en': 'Tradesperson',
  },
  'discovery.card.distance': {
    'ar': 'على بعد {km} كم',
    'fr': 'À {km} km',
    'en': '{km} km away',
  },
  'discovery.profile.title': {
    'ar': 'الملف الشخصي',
    'fr': 'Profil',
    'en': 'Profile',
  },
  'discovery.profile.not_found': {
    'ar': 'تعذّر العثور على هذا الملف الشخصي.',
    'fr': 'Ce profil est introuvable.',
    'en': 'This profile could not be found.',
  },
  'discovery.profile.verified_pro': {
    'ar': 'حرفي موثّق',
    'fr': 'Professionnel vérifié',
    'en': 'Verified pro',
  },
  'discovery.profile.jobs_completed': {
    'ar': 'الأعمال المنجزة: {n}',
    'fr': 'Missions réalisées : {n}',
    'en': 'Jobs completed: {n}',
  },
  'discovery.profile.services': {
    'ar': 'الخدمات',
    'fr': 'Services',
    'en': 'Services',
  },
  'discovery.profile.no_services': {
    'ar': 'لم يُدرج هذا الحرفي أي خدمة بعد.',
    'fr': 'Ce professionnel n’a pas encore renseigné de services.',
    'en': 'This pro has not listed any services yet.',
  },
  'discovery.profile.service_fallback': {
    'ar': 'خدمة',
    'fr': 'Service',
    'en': 'Service',
  },
  'discovery.profile.price.hourly': {
    'ar': '{price} / الساعة',
    'fr': '{price} / heure',
    'en': '{price} / hour',
  },
  'discovery.profile.price.fixed': {
    'ar': 'سعر ثابت: {price}',
    'fr': 'Prix fixe : {price}',
    'en': '{price} fixed price',
  },
  'discovery.profile.price.quote': {
    'ar': 'السعر عند الطلب',
    'fr': 'Devis sur demande',
    'en': 'Quote on request',
  },
  'discovery.profile.reviews': {
    'ar': 'التقييمات',
    'fr': 'Avis',
    'en': 'Reviews',
  },
  'discovery.profile.no_reviews': {
    'ar': 'لا توجد تقييمات بعد.',
    'fr': 'Aucun avis pour le moment.',
    'en': 'No reviews yet.',
  },
  'discovery.profile.more_reviews': {
    'ar': 'عرض المزيد من التقييمات',
    'fr': 'Afficher plus d’avis',
    'en': 'Show more reviews',
  },
  'discovery.profile.book': {
    'ar': 'احجز هذا الحرفي',
    'fr': 'Réserver ce professionnel',
    'en': 'Book this pro',
  },
  'discovery.review.client_fallback': {
    'ar': 'عميل',
    'fr': 'Client',
    'en': 'Client',
  },
  'discovery.review.stars': {
    'ar': '{n} من 5 نجوم',
    'fr': '{n} sur 5 étoiles',
    'en': '{n} out of 5 stars',
  },
};

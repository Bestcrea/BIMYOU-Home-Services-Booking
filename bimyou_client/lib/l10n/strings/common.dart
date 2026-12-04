/// Shared strings: generic buttons, language names, navigation, trust points.
///
/// Keys are `area.screen.name`; every key has ar, fr and en.
const Map<String, Map<String, String>> commonStrings = {
  'common.ok': {'ar': 'موافق', 'fr': 'OK', 'en': 'OK'},
  'common.cancel': {'ar': 'إلغاء', 'fr': 'Annuler', 'en': 'Cancel'},
  'common.retry': {
    'ar': 'إعادة المحاولة',
    'fr': 'Réessayer',
    'en': 'Try again',
  },
  'common.save': {'ar': 'حفظ', 'fr': 'Enregistrer', 'en': 'Save'},
  'common.close': {'ar': 'إغلاق', 'fr': 'Fermer', 'en': 'Close'},
  'common.continue': {'ar': 'متابعة', 'fr': 'Continuer', 'en': 'Continue'},
  'common.back': {'ar': 'رجوع', 'fr': 'Retour', 'en': 'Back'},
  'common.done': {'ar': 'تم', 'fr': 'Terminé', 'en': 'Done'},
  'common.confirm': {'ar': 'تأكيد', 'fr': 'Confirmer', 'en': 'Confirm'},
  'common.delete': {'ar': 'حذف', 'fr': 'Supprimer', 'en': 'Delete'},
  'common.edit': {'ar': 'تعديل', 'fr': 'Modifier', 'en': 'Edit'},
  'common.send': {'ar': 'إرسال', 'fr': 'Envoyer', 'en': 'Send'},
  'common.search': {'ar': 'بحث', 'fr': 'Rechercher', 'en': 'Search'},
  'common.see_all': {'ar': 'عرض الكل', 'fr': 'Voir tout', 'en': 'See all'},
  'common.yes': {'ar': 'نعم', 'fr': 'Oui', 'en': 'Yes'},
  'common.no': {'ar': 'لا', 'fr': 'Non', 'en': 'No'},
  'common.optional': {'ar': 'اختياري', 'fr': 'Facultatif', 'en': 'Optional'},
  'common.loading': {'ar': 'جارٍ التحميل', 'fr': 'Chargement', 'en': 'Loading'},
  'common.language': {'ar': 'اللغة', 'fr': 'Langue', 'en': 'Language'},
  'common.language.choose': {
    'ar': 'اختر لغتك',
    'fr': 'Choisissez votre langue',
    'en': 'Choose your language',
  },
  'common.language.ar': {'ar': 'العربية', 'fr': 'العربية', 'en': 'العربية'},
  'common.language.fr': {'ar': 'Français', 'fr': 'Français', 'en': 'Français'},
  'common.language.en': {'ar': 'English', 'fr': 'English', 'en': 'English'},
  'common.nav.home': {'ar': 'الرئيسية', 'fr': 'Accueil', 'en': 'Home'},
  'common.nav.bookings': {
    'ar': 'الحجوزات',
    'fr': 'Réservations',
    'en': 'Bookings',
  },
  'common.nav.messages': {'ar': 'الرسائل', 'fr': 'Messages', 'en': 'Messages'},
  'common.nav.menu': {'ar': 'القائمة', 'fr': 'Menu', 'en': 'Menu'},
  'common.nav.title.bookings': {
    'ar': 'حجوزاتي',
    'fr': 'Mes réservations',
    'en': 'My bookings',
  },
  'common.nav.title.messages': {
    'ar': 'الرسائل',
    'fr': 'Messages',
    'en': 'Messages',
  },
  'common.nav.title.menu': {'ar': 'القائمة', 'fr': 'Menu', 'en': 'Menu'},
  'common.notifications': {
    'ar': 'الإشعارات',
    'fr': 'Notifications',
    'en': 'Notifications',
  },
  'common.notifications.unread': {
    'ar': 'الإشعارات، غير المقروءة: {n}',
    'fr': 'Notifications, non lues : {n}',
    'en': 'Notifications, unread: {n}',
  },
  'common.password.show': {
    'ar': 'إظهار كلمة المرور',
    'fr': 'Afficher le mot de passe',
    'en': 'Show password',
  },
  'common.password.hide': {
    'ar': 'إخفاء كلمة المرور',
    'fr': 'Masquer le mot de passe',
    'en': 'Hide password',
  },
  'common.splash.offline': {
    'ar': 'لا يوجد اتصال بالإنترنت. جارٍ إعادة المحاولة…',
    'fr': 'Pas de connexion Internet. Nouvelle tentative…',
    'en': 'No internet connection. Retrying…',
  },
  'common.splash.unavailable': {
    'ar': 'تعذّر الوصول إلى BIMYON حاليًا. تحقق من اتصالك وحاول مرة أخرى.',
    'fr':
        'Impossible de joindre BIMYON pour le moment. Vérifiez votre connexion et réessayez.',
    'en':
        'We cannot reach BIMYON right now. Check your connection and try again.',
  },
  'common.trust.verified': {
    'ar': 'محترفون موثّقون',
    'fr': 'Pros vérifiés',
    'en': 'Verified pros',
  },
  'common.trust.chat': {
    'ar': 'تواصل مباشر',
    'fr': 'Contact direct',
    'en': 'Direct chat',
  },
  'common.trust.payment': {
    'ar': 'دفع آمن',
    'fr': 'Paiement sécurisé',
    'en': 'Secure payment',
  },
  'common.trust.reviews': {
    'ar': 'تقييمات حقيقية',
    'fr': 'Avis réels',
    'en': 'Real reviews',
  },
  'common.pro.verified': {'ar': 'موثّق', 'fr': 'Vérifié', 'en': 'Verified'},
  'common.pro.rating': {
    'ar': 'التقييم: {rating}، عدد التقييمات: {n}',
    'fr': 'Note : {rating}, avis : {n}',
    'en': 'Rating: {rating}, reviews: {n}',
  },
  'common.pro.contact': {'ar': 'تواصل', 'fr': 'Contacter', 'en': 'Contact'},
  'common.pro.book': {'ar': 'احجز', 'fr': 'Réserver', 'en': 'Book'},
  'common.location.set': {
    'ar': 'تم تحديد الموقع',
    'fr': 'Position définie',
    'en': 'Location set',
  },
  'common.location.not_set': {
    'ar': 'لم يتم تحديد الموقع بعد',
    'fr': 'Aucune position définie',
    'en': 'No location set yet',
  },
  'common.location.update': {
    'ar': 'تحديث موقعي',
    'fr': 'Mettre à jour ma position',
    'en': 'Update my location',
  },
  'common.location.use_current': {
    'ar': 'استخدام موقعي الحالي',
    'fr': 'Utiliser ma position actuelle',
    'en': 'Use my current location',
  },
  'common.location.locating': {
    'ar': 'جارٍ تحديد الموقع',
    'fr': 'Localisation en cours',
    'en': 'Locating',
  },
  'common.location.open_location_settings': {
    'ar': 'فتح إعدادات الموقع',
    'fr': 'Ouvrir les réglages de localisation',
    'en': 'Open location settings',
  },
  'common.location.open_app_settings': {
    'ar': 'فتح إعدادات التطبيق',
    'fr': 'Ouvrir les réglages de l\'application',
    'en': 'Open app settings',
  },
  'common.location.services_off': {
    'ar': 'خدمات الموقع متوقفة على جهازك.',
    'fr': 'Les services de localisation sont désactivés sur votre appareil.',
    'en': 'Location services are turned off on your device.',
  },
  'common.location.denied': {
    'ar': 'تم رفض إذن الموقع.',
    'fr': 'L\'autorisation de localisation a été refusée.',
    'en': 'Location permission was denied.',
  },
  'common.location.denied_forever': {
    'ar': 'إذن الموقع محظور. يمكنك السماح به من إعدادات جهازك.',
    'fr':
        'L\'autorisation de localisation est bloquée. Vous pouvez l\'activer dans les réglages de votre appareil.',
    'en':
        'Location permission is blocked. You can allow it in your device settings.',
  },
  'common.location.failed': {
    'ar': 'تعذّر تحديد موقعك.',
    'fr': 'Nous n\'avons pas pu obtenir votre position.',
    'en': 'We could not get your location.',
  },
};

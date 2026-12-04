/// User-facing messages of the network layer and the services.
const Map<String, Map<String, String>> errorsStrings = {
  'errors.unexpected': {
    'ar': 'حدث خطأ ما. يرجى المحاولة مرة أخرى.',
    'fr': 'Une erreur s’est produite. Veuillez réessayer.',
    'en': 'Something went wrong. Please try again.',
  },
  'errors.noInternet': {
    'ar': 'لا يوجد اتصال بالإنترنت.',
    'fr': 'Pas de connexion Internet.',
    'en': 'No internet connection.',
  },
  'errors.noInternetRetry': {
    'ar': 'لا يوجد اتصال بالإنترنت. تحقق من اتصالك وحاول مرة أخرى.',
    'fr': 'Pas de connexion Internet. Vérifiez votre connexion et réessayez.',
    'en': 'No internet connection. Check your connection and try again.',
  },
  'errors.timeout': {
    'ar': 'الخادم يستغرق وقتًا طويلًا للرد. يرجى المحاولة مرة أخرى.',
    'fr': 'Le serveur met trop de temps à répondre. Veuillez réessayer.',
    'en': 'The server is taking too long to respond. Please try again.',
  },
  'errors.unreachable': {
    'ar': 'تعذّر الوصول إلى الخادم. تحقق من اتصالك وحاول مرة أخرى.',
    'fr':
        'Impossible de joindre le serveur. Vérifiez votre connexion et réessayez.',
    'en': 'Cannot reach the server. Check your connection and try again.',
  },
  'errors.secureConnection': {
    'ar': 'تعذّر إنشاء اتصال آمن بالخادم.',
    'fr': 'Impossible d’établir une connexion sécurisée avec le serveur.',
    'en': 'Could not establish a secure connection to the server.',
  },
  'errors.badAddress': {
    'ar': 'عنوان الخادم غير صالح.',
    'fr': 'L’adresse du serveur n’est pas valide.',
    'en': 'The server address is not valid.',
  },
  'errors.badResponse': {
    'ar': 'أرسل الخادم ردًا غير متوقع. يرجى المحاولة مرة أخرى.',
    'fr': 'Le serveur a envoyé une réponse inattendue. Veuillez réessayer.',
    'en': 'The server sent an unexpected response. Please try again.',
  },
  'errors.badRequest': {
    'ar': 'يرجى التحقق من البيانات التي أدخلتها.',
    'fr': 'Veuillez vérifier les informations saisies.',
    'en': 'Please check the details you entered.',
  },
  'errors.sessionExpired': {
    'ar': 'انتهت جلستك. يرجى تسجيل الدخول مرة أخرى.',
    'fr': 'Votre session a expiré. Veuillez vous reconnecter.',
    'en': 'Your session has expired. Please sign in again.',
  },
  'errors.forbidden': {
    'ar': 'ليست لديك صلاحية للقيام بذلك.',
    'fr': 'Vous n’avez pas l’autorisation d’effectuer cette action.',
    'en': 'You do not have permission to do that.',
  },
  'errors.notFound': {
    'ar': 'لم نتمكن من العثور على ما كنت تبحث عنه.',
    'fr': 'Nous n’avons pas trouvé ce que vous cherchiez.',
    'en': 'We could not find what you were looking for.',
  },
  'errors.rateLimit': {
    'ar': 'محاولات كثيرة جدًا. يرجى الانتظار قليلًا ثم المحاولة مرة أخرى.',
    'fr': 'Trop de tentatives. Veuillez patienter un instant puis réessayer.',
    'en': 'Too many attempts. Please wait a moment and try again.',
  },
  'errors.server': {
    'ar': 'حدث خطأ من جانبنا. يرجى المحاولة لاحقًا.',
    'fr':
        'Une erreur est survenue de notre côté. Veuillez réessayer plus tard.',
    'en': 'Something went wrong on our side. Please try again later.',
  },
  'errors.requestFailed': {
    'ar': 'فشل الطلب. يرجى المحاولة مرة أخرى.',
    'fr': 'La requête a échoué. Veuillez réessayer.',
    'en': 'Request failed. Please try again.',
  },
  'errors.accountDeleted': {
    'ar': 'تم حذف حسابك.',
    'fr': 'Votre compte a été supprimé.',
    'en': 'Your account has been deleted.',
  },
  'errors.bookingUnavailable': {
    'ar': 'هذا الحجز لم يعد متاحًا.',
    'fr': 'Cette réservation n’est plus disponible.',
    'en': 'This booking is no longer available.',
  },
  'errors.document.type': {
    'ar': 'اختر ملفًا بصيغة JPG أو PNG أو PDF.',
    'fr': 'Choisissez un fichier JPG, PNG ou PDF.',
    'en': 'Choose a JPG, PNG or PDF file.',
  },
  'errors.document.size': {
    'ar': 'حجم الملف كبير جدًا. الحد الأقصى هو 10 ميغابايت.',
    'fr': 'Ce fichier est trop volumineux. La taille maximale est de 10 Mo.',
    'en': 'That file is too large. The maximum size is 10 MB.',
  },
  'errors.config.title': {
    'ar': 'خطأ في الإعداد',
    'fr': 'Erreur de configuration',
    'en': 'Configuration error',
  },
  'errors.link_failed': {
    'ar': 'تعذّر فتح الرابط.',
    'fr': "Impossible d'ouvrir le lien.",
    'en': 'Could not open the link.',
  },
};

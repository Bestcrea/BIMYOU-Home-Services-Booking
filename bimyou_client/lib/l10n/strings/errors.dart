/// User-facing messages of the network layer and services (use L10n.tr).
///
/// Keys are `area.screen.name`; every key has ar, fr and en.
const Map<String, Map<String, String>> errorsStrings = {
  'errors.unexpected': {
    'ar': 'حدث خطأ ما. يرجى المحاولة مرة أخرى.',
    'fr': 'Une erreur est survenue. Veuillez réessayer.',
    'en': 'Something went wrong. Please try again.',
  },
  'errors.no_internet': {
    'ar': 'لا يوجد اتصال بالإنترنت.',
    'fr': 'Pas de connexion Internet.',
    'en': 'No internet connection.',
  },
  'errors.no_internet_retry': {
    'ar': 'لا يوجد اتصال بالإنترنت. تحقق من اتصالك وحاول مرة أخرى.',
    'fr': 'Pas de connexion Internet. Vérifiez votre connexion et réessayez.',
    'en': 'No internet connection. Check your connection and try again.',
  },
  'errors.timeout': {
    'ar': 'الخادم يستغرق وقتًا طويلًا للاستجابة. يرجى المحاولة مرة أخرى.',
    'fr': 'Le serveur met trop de temps à répondre. Veuillez réessayer.',
    'en': 'The server is taking too long to respond. Please try again.',
  },
  'errors.cannot_reach': {
    'ar': 'تعذّر الوصول إلى الخادم. تحقق من اتصالك وحاول مرة أخرى.',
    'fr':
        'Impossible de joindre le serveur. Vérifiez votre connexion et réessayez.',
    'en': 'Cannot reach the server. Check your connection and try again.',
  },
  'errors.secure_connection': {
    'ar': 'تعذّر إنشاء اتصال آمن بالخادم.',
    'fr': 'Impossible d\'établir une connexion sécurisée avec le serveur.',
    'en': 'Could not establish a secure connection to the server.',
  },
  'errors.bad_address': {
    'ar': 'عنوان الخادم غير صالح.',
    'fr': 'L\'adresse du serveur n\'est pas valide.',
    'en': 'The server address is not valid.',
  },
  'errors.check_details': {
    'ar': 'يرجى التحقق من البيانات التي أدخلتها.',
    'fr': 'Veuillez vérifier les informations saisies.',
    'en': 'Please check the details you entered.',
  },
  'errors.session_expired': {
    'ar': 'انتهت جلستك. يرجى تسجيل الدخول مرة أخرى.',
    'fr': 'Votre session a expiré. Veuillez vous reconnecter.',
    'en': 'Your session has expired. Please sign in again.',
  },
  'errors.account_deleted': {
    'ar': 'تم حذف حسابك.',
    'fr': 'Votre compte a été supprimé.',
    'en': 'Your account has been deleted.',
  },
  'errors.forbidden': {
    'ar': 'ليست لديك صلاحية للقيام بذلك.',
    'fr': 'Vous n\'avez pas l\'autorisation d\'effectuer cette action.',
    'en': 'You do not have permission to do that.',
  },
  'errors.not_found': {
    'ar': 'لم نعثر على ما تبحث عنه.',
    'fr': 'Nous n\'avons pas trouvé ce que vous cherchiez.',
    'en': 'We could not find what you were looking for.',
  },
  'errors.rate_limit': {
    'ar': 'محاولات كثيرة. يرجى الانتظار قليلًا ثم المحاولة مرة أخرى.',
    'fr': 'Trop de tentatives. Veuillez patienter un instant puis réessayer.',
    'en': 'Too many attempts. Please wait a moment and try again.',
  },
  'errors.server': {
    'ar': 'حدث خطأ من جانبنا. يرجى المحاولة لاحقًا.',
    'fr':
        'Un problème est survenu de notre côté. Veuillez réessayer plus tard.',
    'en': 'Something went wrong on our side. Please try again later.',
  },
  'errors.request_failed': {
    'ar': 'فشل الطلب. يرجى المحاولة مرة أخرى.',
    'fr': 'La requête a échoué. Veuillez réessayer.',
    'en': 'Request failed. Please try again.',
  },
  'errors.bad_response': {
    'ar': 'أرسل الخادم استجابة غير متوقعة. يرجى المحاولة مرة أخرى.',
    'fr': 'Le serveur a envoyé une réponse inattendue. Veuillez réessayer.',
    'en': 'The server sent an unexpected response. Please try again.',
  },
  'errors.sign_in_failed': {
    'ar': 'تعذّر تسجيل دخولك. يرجى المحاولة مرة أخرى.',
    'fr': 'Nous n\'avons pas pu vous connecter. Veuillez réessayer.',
    'en': 'We could not sign you in. Please try again.',
  },
  'errors.link_failed': {
    'ar': 'تعذّر فتح الرابط.',
    'fr': 'Impossible d\'ouvrir le lien.',
    'en': 'Could not open the link.',
  },
  'errors.config.api_url_missing': {
    'ar':
        'لم يتم ضبط API_BASE_URL. قم بالبناء باستخدام --dart-define=API_BASE_URL=https://your-api-host/api/v1',
    'fr':
        'API_BASE_URL n\'est pas défini. Compilez avec --dart-define=API_BASE_URL=https://your-api-host/api/v1',
    'en':
        'API_BASE_URL is not set. Build with --dart-define=API_BASE_URL=https://your-api-host/api/v1',
  },
  'errors.config.api_url_https': {
    'ar': 'يجب أن يستخدم API_BASE_URL بروتوكول https:// في نسخ الإصدار.',
    'fr':
        'API_BASE_URL doit utiliser https:// dans les versions de production.',
    'en': 'API_BASE_URL must use https:// in release builds.',
  },
};

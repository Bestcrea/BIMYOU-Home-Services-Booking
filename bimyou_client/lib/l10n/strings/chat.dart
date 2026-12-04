/// chat strings. Keys are `chat.screen.name`; every key has ar, fr and en.
const Map<String, Map<String, String>> chatStrings = {
  'chat.refresh': {
    'ar': 'تحديث الرسائل',
    'fr': 'Actualiser les messages',
    'en': 'Refresh messages',
  },
  'chat.day.today': {'ar': 'اليوم', 'fr': "Aujourd'hui", 'en': 'Today'},
  'chat.day.yesterday': {'ar': 'أمس', 'fr': 'Hier', 'en': 'Yesterday'},
  'chat.empty': {
    'ar': 'لا توجد رسائل بعد. ابدأ المحادثة بتحية.',
    'fr':
        "Aucun message pour le moment. Dites bonjour pour démarrer l'échange.",
    'en': 'No messages yet. Say hello to get things moving.',
  },
  'chat.photo.attached': {
    'ar': 'صورة مرفقة',
    'fr': 'Photo jointe',
    'en': 'Photo attached',
  },
  'chat.photo.enlarge': {
    'ar': 'صورة مرفقة. اضغط مرتين لتكبيرها.',
    'fr': "Photo jointe. Appuyez deux fois pour l'agrandir.",
    'en': 'Photo attachment. Double tap to enlarge.',
  },
  'chat.photo.ready': {
    'ar': 'الصورة جاهزة للإرسال',
    'fr': 'Photo prête à être envoyée',
    'en': 'Photo ready to send',
  },
  'chat.photo.remove': {
    'ar': 'إزالة الصورة',
    'fr': 'Retirer la photo',
    'en': 'Remove photo',
  },
  'chat.photo.attach': {
    'ar': 'إرفاق صورة',
    'fr': 'Joindre une photo',
    'en': 'Attach a photo',
  },
  'chat.input.hint': {
    'ar': 'اكتب رسالة',
    'fr': 'Écrivez un message',
    'en': 'Write a message',
  },
  'chat.sending': {
    'ar': 'جارٍ الإرسال',
    'fr': 'Envoi en cours',
    'en': 'Sending',
  },
  'chat.error.photos': {
    'ar': 'تعذّر فتح صورك. تأكد من أن التطبيق مسموح له بالوصول إليها.',
    'fr':
        "Impossible d'ouvrir vos photos. Vérifiez que l'application est autorisée à y accéder.",
    'en':
        'Could not open your photos. Check the app has permission to access them.',
  },
  'chat.error.send': {
    'ar': 'تعذّر إرسال رسالتك. يرجى المحاولة مرة أخرى.',
    'fr': "Votre message n'a pas pu être envoyé. Veuillez réessayer.",
    'en': 'Your message could not be sent. Please try again.',
  },
};

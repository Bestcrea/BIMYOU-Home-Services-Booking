/// Translations for the profile area. Keys look like `profile.screen.name`.
const Map<String, Map<String, String>> profileStrings = {
  // Menu tab
  'profile.rating.none': {
    'ar': 'لا توجد تقييمات بعد',
    'fr': 'Pas encore d’avis',
    'en': 'No ratings yet',
  },
  'profile.rating.summary': {
    'ar': '{rating} · الأعمال المنجزة: {n}',
    'fr': '{rating} · Travaux terminés : {n}',
    'en': '{rating} · Jobs completed: {n}',
  },
  'profile.verification.approved': {
    'ar': 'حساب موثّق',
    'fr': 'Compte vérifié',
    'en': 'Verified',
  },
  'profile.verification.pending': {
    'ar': 'التحقق قيد المراجعة',
    'fr': 'Vérification en cours',
    'en': 'Verification pending',
  },
  'profile.verification.rejected': {
    'ar': 'التحقق يحتاج إلى إجراء',
    'fr': 'Vérification à corriger',
    'en': 'Verification needs attention',
  },
  'profile.group.account': {'ar': 'الحساب', 'fr': 'Compte', 'en': 'Account'},
  'profile.group.help': {
    'ar': 'المساعدة والمعلومات القانونية',
    'fr': 'Aide et informations légales',
    'en': 'Help and legal',
  },
  'profile.menu.editProfile': {
    'ar': 'تعديل الملف الشخصي',
    'fr': 'Modifier le profil',
    'en': 'Edit profile',
  },
  'profile.menu.services': {
    'ar': 'المهام التي أقدمها',
    'fr': 'Missions proposées',
    'en': 'Missions I offer',
  },
  'profile.menu.verification': {
    'ar': 'التحقق والمستندات',
    'fr': 'Vérification et documents',
    'en': 'Verification and documents',
  },
  'profile.menu.changePassword': {
    'ar': 'تغيير كلمة المرور',
    'fr': 'Changer le mot de passe',
    'en': 'Change password',
  },
  'profile.menu.terms': {
    'ar': 'شروط الاستخدام',
    'fr': 'Conditions d’utilisation',
    'en': 'Terms of service',
  },
  'profile.menu.privacy': {
    'ar': 'سياسة الخصوصية',
    'fr': 'Politique de confidentialité',
    'en': 'Privacy policy',
  },
  'profile.menu.support': {
    'ar': 'الدعم',
    'fr': 'Support',
    'en': 'Contact support',
  },
  'profile.menu.signOut': {
    'ar': 'تسجيل الخروج',
    'fr': 'Se déconnecter',
    'en': 'Sign out',
  },
  'profile.menu.deleteAccount': {
    'ar': 'حذف الحساب',
    'fr': 'Supprimer le compte',
    'en': 'Delete account',
  },

  // Sign out
  'profile.signOut.title': {
    'ar': 'تسجيل الخروج؟',
    'fr': 'Se déconnecter ?',
    'en': 'Sign out?',
  },
  'profile.signOut.message': {
    'ar': 'ستحتاج إلى تسجيل الدخول مرة أخرى للاطلاع على أعمالك.',
    'fr': 'Vous devrez vous reconnecter pour consulter vos travaux.',
    'en': 'You will need to sign in again to see your jobs.',
  },

  // Delete account
  'profile.delete.title': {
    'ar': 'حذف حسابك؟',
    'fr': 'Supprimer votre compte ?',
    'en': 'Delete your account?',
  },
  'profile.delete.message': {
    'ar':
        'سيؤدي هذا إلى حذف بياناتك الشخصية نهائيًا وتسجيل خروجك من جميع الأجهزة. لا يمكن التراجع عن هذا الإجراء. يجب إنهاء الحجوزات المفتوحة أو إلغاؤها أولًا.',
    'fr':
        'Cette action supprime définitivement vos données personnelles et vous déconnecte de tous vos appareils. Elle est irréversible. Les réservations en cours doivent d’abord être terminées ou annulées.',
    'en':
        'This permanently removes your personal data and signs you out everywhere. It cannot be undone. Bookings that are still open must be finished or cancelled first.',
  },
  'profile.delete.password': {
    'ar': 'كلمة المرور',
    'fr': 'Mot de passe',
    'en': 'Password',
  },
  'profile.delete.passwordRequired': {
    'ar': 'أدخل كلمة المرور للتأكيد.',
    'fr': 'Saisissez votre mot de passe pour confirmer.',
    'en': 'Enter your password to confirm.',
  },
  'profile.delete.failed': {
    'ar': 'تعذّر حذف حسابك.',
    'fr': 'Impossible de supprimer votre compte.',
    'en': 'Could not delete your account.',
  },

  // Edit profile
  'profile.edit.title': {
    'ar': 'تعديل الملف الشخصي',
    'fr': 'Modifier le profil',
    'en': 'Edit profile',
  },
  'profile.edit.loadFailed': {
    'ar': 'تعذّر تحميل ملفك الشخصي.',
    'fr': 'Impossible de charger votre profil.',
    'en': 'Could not load your profile.',
  },
  'profile.edit.about': {
    'ar': 'نبذة عنك',
    'fr': 'À propos de vous',
    'en': 'About you',
  },
  'profile.edit.aboutHint': {
    'ar': 'عرّف العملاء بخبرتك والأعمال التي تقوم بها',
    'fr': 'Présentez à vos clients votre expérience et votre métier',
    'en': 'Tell clients about your experience and the work you do',
  },
  'profile.edit.years': {
    'ar': 'سنوات الخبرة',
    'fr': 'Années d’expérience',
    'en': 'Years of experience',
  },
  'profile.edit.yearsRequired': {
    'ar': 'أدخل عدد سنوات خبرتك.',
    'fr': 'Saisissez vos années d’expérience.',
    'en': 'Enter your years of experience.',
  },
  'profile.edit.yearsRange': {
    'ar': 'أدخل رقمًا بين 0 و70.',
    'fr': 'Saisissez un nombre entre 0 et 70.',
    'en': 'Enter a number between 0 and 70.',
  },
  'profile.edit.radius': {
    'ar': 'نطاق الخدمة: {n} كم',
    'fr': 'Rayon d’intervention : {n} km',
    'en': 'Service radius: {n} km',
  },
  'profile.edit.radiusHint': {
    'ar': 'المسافة التي تقبل التنقل إليها لتنفيذ عمل.',
    'fr': 'La distance que vous acceptez de parcourir pour une intervention.',
    'en': 'How far you are willing to travel for a job.',
  },
  'profile.edit.radiusLabel': {'ar': '{n} كم', 'fr': '{n} km', 'en': '{n} km'},
  'profile.edit.radiusSemantic': {
    'ar': '{n} كيلومترًا',
    'fr': '{n} kilomètres',
    'en': '{n} kilometres',
  },
  'profile.edit.location': {'ar': 'الموقع', 'fr': 'Position', 'en': 'Location'},
  'profile.edit.locationNone': {
    'ar': 'لم يتم تحديد موقع بعد.',
    'fr': 'Aucune position définie pour le moment.',
    'en': 'No location set yet.',
  },
  'profile.edit.locationSet': {
    'ar': 'تم تحديد موقعك.',
    'fr': 'Votre position est définie.',
    'en': 'Your location is set.',
  },
  'profile.edit.locationUpdated': {
    'ar': 'تم تحديث الموقع. احفظ لتطبيقه.',
    'fr': 'Position mise à jour. Enregistrez pour l’appliquer.',
    'en': 'Location updated. Save to apply it.',
  },
  'profile.edit.locationUse': {
    'ar': 'استخدام موقعي الحالي',
    'fr': 'Utiliser ma position actuelle',
    'en': 'Use my current location',
  },
  'profile.edit.locationUpdate': {
    'ar': 'التحديث إلى موقعي الحالي',
    'fr': 'Mettre à jour avec ma position actuelle',
    'en': 'Update to my current location',
  },
  'profile.edit.locationDenied': {
    'ar': 'إذن الموقع غير مفعّل. اسمح به من إعدادات هاتفك لاستخدام هذه الميزة.',
    'fr':
        'L’autorisation de localisation est désactivée. Activez-la dans les réglages de votre téléphone pour utiliser cette fonction.',
    'en':
        'Location permission is off. Allow it in your phone settings to use this.',
  },
  'profile.edit.locationFailed': {
    'ar': 'تعذّر تحديد موقعك. تأكد من تشغيل خدمات الموقع.',
    'fr':
        'Impossible d’obtenir votre position. Vérifiez que la localisation est activée.',
    'en': 'Could not get your location. Check that location services are on.',
  },
  'profile.edit.save': {
    'ar': 'حفظ التغييرات',
    'fr': 'Enregistrer les modifications',
    'en': 'Save changes',
  },
  'profile.edit.saved': {
    'ar': 'تم حفظ الملف الشخصي.',
    'fr': 'Profil enregistré.',
    'en': 'Profile saved.',
  },
  'profile.edit.saveFailed': {
    'ar': 'تعذّر حفظ ملفك الشخصي. حاول مرة أخرى.',
    'fr': 'Impossible d’enregistrer votre profil. Veuillez réessayer.',
    'en': 'Could not save your profile. Try again.',
  },
  'profile.edit.discardTitle': {
    'ar': 'تجاهل التغييرات؟',
    'fr': 'Abandonner les modifications ?',
    'en': 'Discard changes?',
  },
  'profile.edit.discardMessage': {
    'ar': 'لم يتم حفظ تغييراتك.',
    'fr': 'Vos modifications n’ont pas été enregistrées.',
    'en': 'Your changes have not been saved.',
  },
  'profile.edit.discardConfirm': {
    'ar': 'تجاهل',
    'fr': 'Abandonner',
    'en': 'Discard',
  },
  'profile.edit.keepEditing': {
    'ar': 'متابعة التعديل',
    'fr': 'Continuer à modifier',
    'en': 'Keep editing',
  },

  // Change password
  'profile.password.title': {
    'ar': 'تغيير كلمة المرور',
    'fr': 'Changer le mot de passe',
    'en': 'Change password',
  },
  'profile.password.current': {
    'ar': 'كلمة المرور الحالية',
    'fr': 'Mot de passe actuel',
    'en': 'Current password',
  },
  'profile.password.currentRequired': {
    'ar': 'أدخل كلمة المرور الحالية.',
    'fr': 'Saisissez votre mot de passe actuel.',
    'en': 'Enter your current password.',
  },
  'profile.password.new': {
    'ar': 'كلمة المرور الجديدة',
    'fr': 'Nouveau mot de passe',
    'en': 'New password',
  },
  'profile.password.hint': {
    'ar': '8 أحرف على الأقل.',
    'fr': 'Au moins 8 caractères.',
    'en': 'At least 8 characters.',
  },
  'profile.password.confirm': {
    'ar': 'تأكيد كلمة المرور الجديدة',
    'fr': 'Confirmer le nouveau mot de passe',
    'en': 'Confirm new password',
  },
  'profile.password.update': {
    'ar': 'تحديث كلمة المرور',
    'fr': 'Mettre à jour le mot de passe',
    'en': 'Update password',
  },
  'profile.password.updated': {
    'ar': 'تم تحديث كلمة المرور.',
    'fr': 'Mot de passe mis à jour.',
    'en': 'Password updated.',
  },
};

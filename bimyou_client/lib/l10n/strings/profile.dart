/// profile strings. Keys are `profile.screen.name`; every key has ar, fr and en.
const Map<String, Map<String, String>> profileStrings = {
  'profile.group.account': {'ar': 'الحساب', 'fr': 'Compte', 'en': 'Account'},
  'profile.group.help': {
    'ar': 'المساعدة والمعلومات القانونية',
    'fr': 'Aide et mentions légales',
    'en': 'Help and legal',
  },
  'profile.menu.address': {
    'ar': 'تعديل العنوان',
    'fr': "Modifier l'adresse",
    'en': 'Edit address',
  },
  'profile.menu.address.empty': {
    'ar': 'أضف العنوان الذي تحجز منه غالبًا',
    'fr':
        "Ajoutez l'adresse que vous utilisez le plus souvent pour vos réservations",
    'en': 'Add the address you book most often',
  },
  'profile.menu.password': {
    'ar': 'تغيير كلمة المرور',
    'fr': 'Changer le mot de passe',
    'en': 'Change password',
  },
  'profile.menu.terms': {
    'ar': 'شروط الاستخدام',
    'fr': "Conditions d'utilisation",
    'en': 'Terms of service',
  },
  'profile.menu.privacy': {
    'ar': 'سياسة الخصوصية',
    'fr': 'Politique de confidentialité',
    'en': 'Privacy policy',
  },
  'profile.menu.support': {
    'ar': 'الاتصال بالدعم',
    'fr': 'Contacter le support',
    'en': 'Contact support',
  },
  'profile.menu.sign_out': {
    'ar': 'تسجيل الخروج',
    'fr': 'Se déconnecter',
    'en': 'Sign out',
  },
  'profile.menu.delete': {
    'ar': 'حذف الحساب',
    'fr': 'Supprimer le compte',
    'en': 'Delete account',
  },
  'profile.signout.title': {
    'ar': 'تسجيل الخروج',
    'fr': 'Déconnexion',
    'en': 'Sign out',
  },
  'profile.signout.message': {
    'ar': 'هل تريد فعلًا تسجيل الخروج؟',
    'fr': 'Voulez-vous vraiment vous déconnecter ?',
    'en': 'Are you sure you want to sign out?',
  },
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
  'profile.password.new': {
    'ar': 'كلمة المرور الجديدة',
    'fr': 'Nouveau mot de passe',
    'en': 'New password',
  },
  'profile.password.confirm': {
    'ar': 'تأكيد كلمة المرور الجديدة',
    'fr': 'Confirmer le nouveau mot de passe',
    'en': 'Confirm new password',
  },
  'profile.password.current_required': {
    'ar': 'أدخل كلمة مرورك الحالية.',
    'fr': 'Saisissez votre mot de passe actuel.',
    'en': 'Enter your current password.',
  },
  'profile.password.helper': {
    'ar': 'ما لا يقل عن {n} أحرف.',
    'fr': 'Au moins {n} caractères.',
    'en': 'At least {n} characters.',
  },
  'profile.password.same': {
    'ar': 'اختر كلمة مرور مختلفة عن كلمة مرورك الحالية.',
    'fr': "Choisissez un mot de passe différent de l'actuel.",
    'en': 'Choose a password different from your current one.',
  },
  'profile.password.submit': {
    'ar': 'تحديث كلمة المرور',
    'fr': 'Mettre à jour le mot de passe',
    'en': 'Update password',
  },
  'profile.password.success': {
    'ar': 'تم تحديث كلمة المرور.',
    'fr': 'Mot de passe mis à jour.',
    'en': 'Password updated.',
  },
  'profile.address.title': {
    'ar': 'العنوان الافتراضي',
    'fr': 'Adresse par défaut',
    'en': 'Default address',
  },
  'profile.address.intro': {
    'ar': 'نستخدمه لتعبئة عنوانك تلقائيًا عند طلب حجز.',
    'fr':
        "Nous l'utilisons pour pré-remplir votre adresse lors d'une demande de réservation.",
    'en': 'We use this to fill in your address when you request a booking.',
  },
  'profile.address.label': {'ar': 'العنوان', 'fr': 'Adresse', 'en': 'Address'},
  'profile.address.required': {
    'ar': 'أدخل عنوانك.',
    'fr': 'Saisissez votre adresse.',
    'en': 'Enter your address.',
  },
  'profile.address.success': {
    'ar': 'تم حفظ العنوان.',
    'fr': 'Adresse enregistrée.',
    'en': 'Address saved.',
  },
  'profile.delete.title': {
    'ar': 'حذف الحساب؟',
    'fr': 'Supprimer le compte ?',
    'en': 'Delete account?',
  },
  'profile.delete.warning': {
    'ar':
        'سيؤدي هذا إلى حذف بياناتك الشخصية نهائيًا وتسجيل خروجك من جميع الأجهزة. لا يمكن التراجع عن ذلك. يجب إنهاء الحجوزات المفتوحة أو إلغاؤها أولًا.',
    'fr':
        "Cette action supprime définitivement vos données personnelles et vous déconnecte de tous vos appareils. Elle est irréversible. Les réservations en cours doivent d'abord être terminées ou annulées.",
    'en':
        'This permanently removes your personal data and signs you out everywhere. It cannot be undone. Bookings that are still open must be finished or cancelled first.',
  },
  'profile.delete.password': {
    'ar': 'كلمة المرور',
    'fr': 'Mot de passe',
    'en': 'Password',
  },
  'profile.delete.password_required': {
    'ar': 'أدخل كلمة مرورك للتأكيد.',
    'fr': 'Saisissez votre mot de passe pour confirmer.',
    'en': 'Enter your password to confirm.',
  },
  'profile.delete.failed': {
    'ar': 'تعذّر حذف حسابك.',
    'fr': 'Impossible de supprimer votre compte.',
    'en': 'Could not delete your account.',
  },
  'profile.delete.deleting': {
    'ar': 'جارٍ الحذف',
    'fr': 'Suppression en cours',
    'en': 'Deleting',
  },
  'profile.guest.title': {
    'ar': 'مرحبًا بك في BIMYON',
    'fr': 'Bienvenue sur BIMYON',
    'en': 'Welcome to BIMYON',
  },
  'profile.guest.subtitle': {
    'ar':
        'تصفّح بحرّية. سجّل الدخول لحجز الحرفيين والتواصل معهم ومتابعة طلباتك.',
    'fr':
        'Parcourez librement. Connectez-vous pour réserver, discuter et suivre vos demandes.',
    'en': 'Browse freely. Sign in to book pros, chat and follow your requests.',
  },
  'profile.group.preferences': {
    'ar': 'التفضيلات',
    'fr': 'Préférences',
    'en': 'Preferences',
  },
};

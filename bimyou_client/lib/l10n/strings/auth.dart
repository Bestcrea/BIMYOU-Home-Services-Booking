/// Auth screens strings. Plain map literal, one key per line; append new auth.* keys at the end.
///
/// Keys are `area.screen.name`; every key has ar, fr and en.
const Map<String, Map<String, String>> authStrings = {
  'auth.login.title': {
    'ar': 'مرحبًا بعودتك',
    'fr': 'Bon retour parmi nous',
    'en': 'Welcome back',
  },
  'auth.login.subtitle': {
    'ar': 'سجّل الدخول لحجز محترفين موثوقين بالقرب منك.',
    'fr':
        'Connectez-vous pour réserver des professionnels de confiance près de chez vous.',
    'en': 'Sign in to book trusted pros near you.',
  },
  'auth.login.identifier': {
    'ar': 'البريد الإلكتروني أو الهاتف',
    'fr': 'E-mail ou téléphone',
    'en': 'Email or phone',
  },
  'auth.login.password': {
    'ar': 'كلمة المرور',
    'fr': 'Mot de passe',
    'en': 'Password',
  },
  'auth.login.forgot': {
    'ar': 'نسيت كلمة المرور؟',
    'fr': 'Mot de passe oublié ?',
    'en': 'Forgot password?',
  },
  'auth.login.submit': {
    'ar': 'تسجيل الدخول',
    'fr': 'Se connecter',
    'en': 'Sign in',
  },
  'auth.login.new_to': {
    'ar': 'جديد على BIMYON؟',
    'fr': 'Nouveau sur BIMYON ?',
    'en': 'New to BIMYON?',
  },
  'auth.login.create_account': {
    'ar': 'إنشاء حساب',
    'fr': 'Créer un compte',
    'en': 'Create an account',
  },
  'auth.register.title': {
    'ar': 'أنشئ حسابك',
    'fr': 'Créez votre compte',
    'en': 'Create your account',
  },
  'auth.register.subtitle': {
    'ar': 'انضم إلى BIMYON واحجز محترفين موثوقين بكل سهولة.',
    'fr':
        'Rejoignez BIMYON et réservez facilement des professionnels de confiance.',
    'en': 'Join BIMYON and book trusted pros with ease.',
  },
  'auth.register.name': {
    'ar': 'الاسم الكامل',
    'fr': 'Nom complet',
    'en': 'Full name',
  },
  'auth.register.name_required': {
    'ar': 'أدخل اسمك الكامل.',
    'fr': 'Saisissez votre nom complet.',
    'en': 'Enter your full name.',
  },
  'auth.register.identifier': {
    'ar': 'البريد الإلكتروني أو الهاتف',
    'fr': 'E-mail ou téléphone',
    'en': 'Email or phone',
  },
  'auth.register.identifier_helper': {
    'ar': 'سنرسل إليك رمزًا لتأكيده.',
    'fr': 'Nous vous enverrons un code pour le confirmer.',
    'en': 'We\'ll send you a code to confirm it.',
  },
  'auth.register.password': {
    'ar': 'كلمة المرور',
    'fr': 'Mot de passe',
    'en': 'Password',
  },
  'auth.register.password_helper': {
    'ar': '{n} أحرف على الأقل.',
    'fr': 'Au moins {n} caractères.',
    'en': 'At least {n} characters.',
  },
  'auth.register.submit': {
    'ar': 'إنشاء الحساب',
    'fr': 'Créer mon compte',
    'en': 'Create account',
  },
  'auth.register.terms_prefix': {
    'ar': 'بإنشاء حساب فإنك توافق على',
    'fr': 'En créant un compte, vous acceptez',
    'en': 'By creating an account you agree to our',
  },
  'auth.register.terms': {
    'ar': 'شروط الاستخدام',
    'fr': 'les conditions d\'utilisation',
    'en': 'Terms of service',
  },
  'auth.register.and': {'ar': 'و', 'fr': 'et', 'en': 'and'},
  'auth.register.privacy': {
    'ar': 'سياسة الخصوصية',
    'fr': 'la politique de confidentialité',
    'en': 'Privacy policy',
  },
  'auth.register.have_account': {
    'ar': 'لديك حساب بالفعل؟',
    'fr': 'Vous avez déjà un compte ?',
    'en': 'Already have an account?',
  },
  'auth.register.sign_in': {
    'ar': 'تسجيل الدخول',
    'fr': 'Se connecter',
    'en': 'Sign in',
  },
  'auth.otp.title': {
    'ar': 'تأكيد حسابك',
    'fr': 'Vérifiez votre compte',
    'en': 'Verify your account',
  },
  'auth.otp.subtitle': {
    'ar': 'أدخل الرمز المكوّن من 6 أرقام الذي أرسلناه إليك.',
    'fr': 'Saisissez le code à 6 chiffres que nous vous avons envoyé.',
    'en': 'Enter the 6-digit code we sent you.',
  },
  'auth.otp.subtitle_to': {
    'ar': 'أدخل الرمز المكوّن من 6 أرقام المرسل إلى {identifier}.',
    'fr': 'Saisissez le code à 6 chiffres envoyé à {identifier}.',
    'en': 'Enter the 6-digit code sent to {identifier}.',
  },
  'auth.otp.code_invalid': {
    'ar': 'أدخل الرمز المكوّن من 6 أرقام.',
    'fr': 'Saisissez le code à 6 chiffres.',
    'en': 'Enter the 6-digit code.',
  },
  'auth.otp.submit': {'ar': 'تأكيد', 'fr': 'Vérifier', 'en': 'Verify'},
  'auth.otp.resent': {
    'ar': 'تم إرسال رمز جديد.',
    'fr': 'Un nouveau code a été envoyé.',
    'en': 'A new code has been sent.',
  },
  'auth.otp.resend': {
    'ar': 'إعادة إرسال الرمز',
    'fr': 'Renvoyer le code',
    'en': 'Resend code',
  },
  'auth.otp.resend_in': {
    'ar': 'إعادة إرسال الرمز بعد {n} ثانية',
    'fr': 'Renvoyer le code dans {n} s',
    'en': 'Resend code in {n}s',
  },
  'auth.forgot.title': {
    'ar': 'إعادة تعيين كلمة المرور',
    'fr': 'Réinitialiser le mot de passe',
    'en': 'Reset password',
  },
  'auth.forgot.subtitle': {
    'ar': 'أدخل بريدك الإلكتروني أو رقم هاتفك وسنرسل إليك رمز إعادة التعيين.',
    'fr':
        'Saisissez votre e-mail ou votre numéro de téléphone et nous vous enverrons un code de réinitialisation.',
    'en': 'Enter your email or phone number and we\'ll send you a reset code.',
  },
  'auth.forgot.identifier': {
    'ar': 'البريد الإلكتروني أو الهاتف',
    'fr': 'E-mail ou téléphone',
    'en': 'Email or phone',
  },
  'auth.forgot.send': {
    'ar': 'إرسال رمز إعادة التعيين',
    'fr': 'Envoyer le code',
    'en': 'Send reset code',
  },
  'auth.forgot.send_again': {
    'ar': 'إرسال رمز جديد',
    'fr': 'Envoyer un nouveau code',
    'en': 'Send a new code',
  },
  'auth.forgot.sent': {
    'ar':
        'إذا كان هناك حساب مرتبط بهذا البريد الإلكتروني أو رقم الهاتف، فقد أرسلنا إليه رمز إعادة التعيين.',
    'fr':
        'Si un compte existe pour cet e-mail ou ce numéro de téléphone, nous y avons envoyé un code de réinitialisation.',
    'en':
        'If an account exists for that email or phone number, we\'ve sent a reset code.',
  },
  'auth.forgot.have_code': {
    'ar': 'لدي الرمز',
    'fr': 'J\'ai mon code',
    'en': 'I have my code',
  },
  'auth.reset.title': {
    'ar': 'كلمة مرور جديدة',
    'fr': 'Nouveau mot de passe',
    'en': 'New password',
  },
  'auth.reset.subtitle': {
    'ar': 'أدخل رمز إعادة التعيين الذي أرسلناه إليك واختر كلمة مرور جديدة.',
    'fr':
        'Saisissez le code de réinitialisation que nous vous avons envoyé et choisissez un nouveau mot de passe.',
    'en': 'Enter the reset code we sent you and choose a new password.',
  },
  'auth.reset.code': {
    'ar': 'رمز إعادة التعيين',
    'fr': 'Code de réinitialisation',
    'en': 'Reset code',
  },
  'auth.reset.code_required': {
    'ar': 'أدخل رمز إعادة التعيين.',
    'fr': 'Saisissez le code de réinitialisation.',
    'en': 'Enter the reset code.',
  },
  'auth.reset.password': {
    'ar': 'كلمة المرور الجديدة',
    'fr': 'Nouveau mot de passe',
    'en': 'New password',
  },
  'auth.reset.password_helper': {
    'ar': '{n} أحرف على الأقل.',
    'fr': 'Au moins {n} caractères.',
    'en': 'At least {n} characters.',
  },
  'auth.reset.confirm': {
    'ar': 'تأكيد كلمة المرور الجديدة',
    'fr': 'Confirmer le nouveau mot de passe',
    'en': 'Confirm new password',
  },
  'auth.reset.submit': {
    'ar': 'تحديث كلمة المرور',
    'fr': 'Mettre à jour le mot de passe',
    'en': 'Update password',
  },
  'auth.reset.success': {
    'ar': 'تم تحديث كلمة المرور. يرجى تسجيل الدخول.',
    'fr': 'Mot de passe mis à jour. Veuillez vous connecter.',
    'en': 'Password updated. Please sign in.',
  },
  'auth.gate.book': {
    'ar': 'سجّل الدخول أو أنشئ حسابًا لحجز هذا الحرفي.',
    'fr': 'Connectez-vous ou créez un compte pour réserver ce professionnel.',
    'en': 'Sign in or create an account to book this pro.',
  },
  'auth.gate.notifications': {
    'ar': 'سجّل الدخول للاطلاع على إشعاراتك.',
    'fr': 'Connectez-vous pour consulter vos notifications.',
    'en': 'Sign in to see your notifications.',
  },
  'auth.gate.bookings': {
    'ar': 'سجّل الدخول لعرض حجوزاتك ومتابعتها.',
    'fr': 'Connectez-vous pour consulter et suivre vos réservations.',
    'en': 'Sign in to view and follow your bookings.',
  },
  'auth.gate.messages': {
    'ar': 'سجّل الدخول لمراسلة الحرفيين الذين حجزت معهم.',
    'fr':
        'Connectez-vous pour écrire aux professionnels que vous avez réservés.',
    'en': 'Sign in to message the pros you have booked.',
  },
  'auth.gate.account': {
    'ar': 'سجّل الدخول أو أنشئ حسابًا للبدء.',
    'fr': 'Connectez-vous ou créez un compte pour commencer.',
    'en': 'Sign in or create an account to get started.',
  },
  'auth.guest.cta': {
    'ar': 'تسجيل الدخول / إنشاء حساب',
    'fr': 'Se connecter / Créer un compte',
    'en': 'Sign in / Create account',
  },
  'app.role.title': {
    'ar': 'مرحبًا بك في BIMYON',
    'fr': 'Bienvenue sur BIMYON',
    'en': 'Welcome to BIMYON',
  },
  'app.role.subtitle': {
    'ar': 'للبدء، أخبرنا من أنت.',
    'fr': 'Pour commencer, dites-nous qui vous êtes.',
    'en': 'To get started, tell us who you are.',
  },
  'app.role.client.title': {
    'ar': 'أنا عميل',
    'fr': 'Je suis client',
    'en': 'I’m a client',
  },
  'app.role.client.desc': {
    'ar': 'أبحث عن محترف موثوق أو عن عقار.',
    'fr': 'Je cherche un professionnel de confiance ou un bien immobilier.',
    'en': 'I’m looking for a trusted pro or a property.',
  },
  'app.role.pro.title': {
    'ar': 'أنا محترف',
    'fr': 'Je suis professionnel',
    'en': 'I’m a professional',
  },
  'app.role.pro.desc': {
    'ar': 'أعرض خدماتي وأتلقى طلبات العملاء.',
    'fr': 'Je propose mes services et je reçois des demandes de clients.',
    'en': 'I offer my services and receive client requests.',
  },
  'app.role.areYouPro': {
    'ar': 'هل أنت محترف؟',
    'fr': 'Vous êtes professionnel ?',
    'en': 'Are you a professional?',
  },
  'app.role.openPro': {
    'ar': 'فتح فضاء المحترفين',
    'fr': 'Ouvrir l’espace professionnel',
    'en': 'Open the professional space',
  },
  'app.role.areYouClient': {
    'ar': 'هل أنت عميل؟',
    'fr': 'Vous êtes client ?',
    'en': 'Are you a client?',
  },
  'app.role.openClient': {
    'ar': 'فتح فضاء العملاء',
    'fr': 'Ouvrir l’espace client',
    'en': 'Open the client space',
  },
  'phone.label': {
    'ar': 'رقم الهاتف',
    'fr': 'Numéro de téléphone',
    'en': 'Phone number',
  },
  'phone.search': {
    'ar': 'ابحث عن بلد أو رمز',
    'fr': 'Rechercher un pays ou un indicatif',
    'en': 'Search a country or dial code',
  },
  'phone.required': {
    'ar': 'أدخل رقم هاتفك.',
    'fr': 'Saisissez votre numéro de téléphone.',
    'en': 'Enter your phone number.',
  },
  'phone.invalid': {
    'ar': 'رقم الهاتف غير صالح لهذا البلد.',
    'fr': 'Numéro de téléphone invalide pour ce pays.',
    'en': 'This phone number is not valid for this country.',
  },
  'auth.register.fullname': {
    'ar': 'الاسم واللقب',
    'fr': 'Nom et prénom',
    'en': 'Last and first name',
  },
  'auth.register.email': {
    'ar': 'البريد الإلكتروني',
    'fr': 'Adresse e-mail',
    'en': 'Email address',
  },
  'auth.register.email_required': {
    'ar': 'أدخل بريدك الإلكتروني.',
    'fr': 'Saisissez votre adresse e-mail.',
    'en': 'Enter your email address.',
  },
  'auth.register.address': {
    'ar': 'العنوان',
    'fr': 'Adresse',
    'en': 'Address',
  },
  'auth.register.address_required': {
    'ar': 'أدخل عنوانك.',
    'fr': 'Saisissez votre adresse.',
    'en': 'Enter your address.',
  },
  'auth.register.city': {
    'ar': 'المدينة',
    'fr': 'Ville',
    'en': 'City',
  },
  'auth.register.city_required': {
    'ar': 'أدخل مدينتك.',
    'fr': 'Saisissez votre ville.',
    'en': 'Enter your city.',
  },
  'auth.register.confirm_password': {
    'ar': 'تأكيد كلمة المرور',
    'fr': 'Confirmer le mot de passe',
    'en': 'Confirm password',
  },
  'auth.register.confirm_mismatch': {
    'ar': 'كلمتا المرور غير متطابقتين.',
    'fr': 'Les mots de passe ne correspondent pas.',
    'en': 'The passwords do not match.',
  },
  'auth.register.confirm_required': {
    'ar': 'أكّد كلمة المرور.',
    'fr': 'Confirmez le mot de passe.',
    'en': 'Confirm your password.',
  },
  'auth.register.consent': {
    'ar': 'أوافق على معالجة بياناتي الشخصية وفقًا لـ{privacy} و{terms}.',
    'fr':
        'J\'accepte le traitement de mes données personnelles conformément à la {privacy} et aux {terms}.',
    'en':
        'I agree to the processing of my personal data in accordance with the {privacy} and the {terms}.',
  },
  'auth.register.consent_privacy_link': {
    'ar': 'سياسة الخصوصية',
    'fr': 'politique de confidentialité',
    'en': 'privacy policy',
  },
  'auth.register.consent_terms_link': {
    'ar': 'شروط الاستخدام',
    'fr': 'conditions d\'utilisation',
    'en': 'terms of service',
  },
  'auth.register.consent_required': {
    'ar': 'يجب الموافقة على معالجة بياناتك الشخصية للمتابعة.',
    'fr':
        'Vous devez accepter le traitement de vos données personnelles pour continuer.',
    'en': 'You must accept the processing of your personal data to continue.',
  },
  'auth.register.step1.label': {'ar': 'أنت', 'fr': 'Vous', 'en': 'You'},
  'auth.register.step2.label': {'ar': 'العنوان', 'fr': 'Adresse', 'en': 'Address'},
  'auth.register.step3.label': {
    'ar': 'الأمان',
    'fr': 'Sécurité',
    'en': 'Security',
  },
  'auth.register.step1.subtitle': {
    'ar': 'لنبدأ بالتعرف عليك: الاسم والهاتف والبريد الإلكتروني.',
    'fr': 'Commençons par vous connaître : nom, téléphone et e-mail.',
    'en': 'Let’s start with you: name, phone and e-mail.',
  },
  'auth.register.step2.subtitle': {
    'ar': 'أين تريد أن يتدخل المحترفون؟',
    'fr': 'Où souhaitez-vous que les professionnels interviennent ?',
    'en': 'Where should the pros come to?',
  },
  'auth.register.step3.subtitle': {
    'ar': 'آخر خطوة: اختر كلمة مرور لحماية حسابك.',
    'fr': 'Dernière étape : choisissez un mot de passe pour protéger votre compte.',
    'en': 'Last step: choose a password to protect your account.',
  },
  'auth.register.step_progress': {
    'ar': 'الخطوة {n} من {total}',
    'fr': 'Étape {n} sur {total}',
    'en': 'Step {n} of {total}',
  },
};

/// Sign-in, registration and password-recovery screens.
/// One key per entry, so new keys can be appended at the end of the map.
const Map<String, Map<String, String>> authStrings = {
  'auth.login.title': {
    'ar': 'مرحبًا بعودتك',
    'fr': 'Bon retour',
    'en': 'Welcome back',
  },
  'auth.login.subtitle': {
    'ar': 'سجّل الدخول إلى مساحتك المهنية.',
    'fr': 'Connectez-vous à votre espace professionnel.',
    'en': 'Sign in to your professional space.',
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
  'auth.login.passwordRequired': {
    'ar': 'أدخل كلمة المرور.',
    'fr': 'Saisissez votre mot de passe.',
    'en': 'Enter your password.',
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
  'auth.login.newHere': {
    'ar': 'جديد على BIMYON؟',
    'fr': 'Nouveau sur BIMYON ?',
    'en': 'New to BIMYON?',
  },
  'auth.login.create': {
    'ar': 'إنشاء حساب',
    'fr': 'Créer un compte',
    'en': 'Create an account',
  },
  'auth.register.title': {
    'ar': 'انضم إلى BIMYON',
    'fr': 'Rejoignez BIMYON',
    'en': 'Join BIMYON',
  },
  'auth.register.subtitle.step1': {
    'ar': 'أخبرنا من أنت.',
    'fr': 'Dites-nous qui vous êtes.',
    'en': 'Tell us who you are.',
  },
  'auth.register.subtitle.step2': {
    'ar': 'مهنتك وسنوات خبرتك.',
    'fr': 'Votre métier et votre expérience.',
    'en': 'Your trade and your experience.',
  },
  'auth.register.step': {
    'ar': 'الخطوة {n} من 2',
    'fr': 'Étape {n} sur 2',
    'en': 'Step {n} of 2',
  },
  'auth.register.name': {
    'ar': 'الاسم الكامل',
    'fr': 'Nom complet',
    'en': 'Full name',
  },
  'auth.register.nameRequired': {
    'ar': 'أدخل اسمك الكامل.',
    'fr': 'Saisissez votre nom complet.',
    'en': 'Enter your full name.',
  },
  'auth.register.identifier': {
    'ar': 'البريد الإلكتروني أو الهاتف',
    'fr': 'E-mail ou téléphone',
    'en': 'Email or phone',
  },
  'auth.register.password': {
    'ar': 'كلمة المرور',
    'fr': 'Mot de passe',
    'en': 'Password',
  },
  'auth.register.passwordHint': {
    'ar': '8 أحرف على الأقل.',
    'fr': '8 caractères minimum.',
    'en': 'At least 8 characters.',
  },
  'auth.register.continue': {
    'ar': 'متابعة',
    'fr': 'Continuer',
    'en': 'Continue',
  },
  'auth.register.back': {'ar': 'رجوع', 'fr': 'Retour', 'en': 'Back'},
  'auth.register.submit': {
    'ar': 'إنشاء حساب',
    'fr': 'Créer un compte',
    'en': 'Create account',
  },
  'auth.register.trade': {
    'ar': 'مهنتك',
    'fr': 'Votre métier',
    'en': 'Your trade',
  },
  'auth.register.tradeRequired': {
    'ar': 'اختر مهنتك.',
    'fr': 'Choisissez votre métier.',
    'en': 'Choose your trade.',
  },
  'auth.register.tradesEmpty': {
    'ar': 'لا توجد مهن متاحة حاليًا.',
    'fr': 'Aucun métier n’est disponible pour le moment.',
    'en': 'No trades are available right now.',
  },
  'auth.register.years': {
    'ar': 'سنوات الخبرة',
    'fr': 'Années d’expérience',
    'en': 'Years of experience',
  },
  'auth.register.yearsRequired': {
    'ar': 'أدخل عدد سنوات خبرتك.',
    'fr': 'Saisissez vos années d’expérience.',
    'en': 'Enter your years of experience.',
  },
  'auth.register.yearsRange': {
    'ar': 'أدخل رقمًا بين 0 و70.',
    'fr': 'Saisissez un nombre entre 0 et 70.',
    'en': 'Enter a number between 0 and 70.',
  },
  'auth.register.legal.prefix': {
    'ar': 'بإنشاء حساب فإنك توافق على',
    'fr': 'En créant un compte, vous acceptez nos',
    'en': 'By creating an account you agree to our',
  },
  'auth.register.legal.terms': {
    'ar': 'شروط الاستخدام',
    'fr': 'conditions d’utilisation',
    'en': 'Terms of service',
  },
  'auth.register.legal.and': {'ar': 'و', 'fr': 'et', 'en': 'and'},
  'auth.register.legal.privacy': {
    'ar': 'سياسة الخصوصية',
    'fr': 'politique de confidentialité',
    'en': 'Privacy policy',
  },
  'auth.register.haveAccount': {
    'ar': 'لديك حساب بالفعل؟',
    'fr': 'Vous avez déjà un compte ?',
    'en': 'Already have an account?',
  },
  'auth.otp.title': {
    'ar': 'تأكيد حسابك',
    'fr': 'Vérifiez votre compte',
    'en': 'Verify your account',
  },
  'auth.otp.subtitle.generic': {
    'ar': 'أدخل الرمز المكوّن من 6 أرقام الذي أرسلناه إليك.',
    'fr': 'Saisissez le code à 6 chiffres que nous vous avons envoyé.',
    'en': 'Enter the 6-digit code we sent you.',
  },
  'auth.otp.subtitle.to': {
    'ar': 'أدخل الرمز المكوّن من 6 أرقام الذي أرسلناه إلى {identifier}.',
    'fr': 'Saisissez le code à 6 chiffres envoyé à {identifier}.',
    'en': 'Enter the 6-digit code we sent to {identifier}.',
  },
  'auth.otp.verify': {'ar': 'تأكيد', 'fr': 'Vérifier', 'en': 'Verify'},
  'auth.otp.resend': {
    'ar': 'إعادة إرسال الرمز',
    'fr': 'Renvoyer le code',
    'en': 'Resend code',
  },
  'auth.otp.resendIn': {
    'ar': 'إعادة الإرسال بعد {n} ث',
    'fr': 'Renvoyer le code dans {n} s',
    'en': 'Resend code in {n}s',
  },
  'auth.otp.resent': {
    'ar': 'تم إرسال رمز جديد.',
    'fr': 'Un nouveau code a été envoyé.',
    'en': 'A new code has been sent.',
  },
  'auth.forgot.title': {
    'ar': 'إعادة تعيين كلمة المرور',
    'fr': 'Réinitialiser le mot de passe',
    'en': 'Reset password',
  },
  'auth.forgot.subtitle': {
    'ar':
        'أدخل بريدك الإلكتروني أو رقم هاتفك وسنرسل إليك رمزًا لإعادة تعيين كلمة المرور.',
    'fr':
        'Saisissez votre e-mail ou votre numéro de téléphone et nous vous enverrons un code pour réinitialiser votre mot de passe.',
    'en':
        'Enter your email or phone number and we will send you a code to reset your password.',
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
  'auth.forgot.sendAgain': {
    'ar': 'إعادة إرسال الرمز',
    'fr': 'Renvoyer le code',
    'en': 'Send the code again',
  },
  'auth.forgot.sentNotice': {
    'ar':
        'إذا كان هناك حساب مرتبط بهذا البريد الإلكتروني أو رقم الهاتف، فقد أرسلنا إليه رمز إعادة التعيين.',
    'fr':
        'Si un compte existe pour cet e-mail ou ce numéro de téléphone, nous vous avons envoyé un code de réinitialisation.',
    'en':
        'If an account exists for that email or phone number, we have sent you a reset code.',
  },
  'auth.forgot.haveCode': {
    'ar': 'لديّ الرمز',
    'fr': 'J’ai mon code',
    'en': 'I have my code',
  },
  'auth.reset.title': {
    'ar': 'كلمة مرور جديدة',
    'fr': 'Nouveau mot de passe',
    'en': 'New password',
  },
  'auth.reset.subtitle': {
    'ar': 'أدخل الرمز الذي أرسلناه إليك واختر كلمة مرور جديدة.',
    'fr':
        'Saisissez le code que nous vous avons envoyé et choisissez un nouveau mot de passe.',
    'en': 'Enter the code we sent you and choose a new password.',
  },
  'auth.reset.code': {
    'ar': 'رمز إعادة التعيين',
    'fr': 'Code de réinitialisation',
    'en': 'Reset code',
  },
  'auth.reset.codeRequired': {
    'ar': 'أدخل الرمز الذي أرسلناه إليك.',
    'fr': 'Saisissez le code que nous vous avons envoyé.',
    'en': 'Enter the code we sent you.',
  },
  'auth.reset.password': {
    'ar': 'كلمة المرور الجديدة',
    'fr': 'Nouveau mot de passe',
    'en': 'New password',
  },
  'auth.reset.passwordHint': {
    'ar': '8 أحرف على الأقل.',
    'fr': '8 caractères minimum.',
    'en': 'At least 8 characters.',
  },
  'auth.reset.submit': {
    'ar': 'تحديث كلمة المرور',
    'fr': 'Mettre à jour le mot de passe',
    'en': 'Update password',
  },
  'auth.reset.success': {
    'ar': 'تم تحديث كلمة المرور. سجّل الدخول من فضلك.',
    'fr': 'Mot de passe mis à jour. Veuillez vous connecter.',
    'en': 'Password updated. Please sign in.',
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
  'auth.register.address': {
    'ar': 'العنوان',
    'fr': 'Adresse',
    'en': 'Address',
  },
  'auth.register.addressRequired': {
    'ar': 'أدخل عنوانك.',
    'fr': 'Saisissez votre adresse.',
    'en': 'Enter your address.',
  },
  'auth.register.city': {
    'ar': 'المدينة',
    'fr': 'Ville',
    'en': 'City',
  },
  'auth.register.cityRequired': {
    'ar': 'أدخل مدينتك.',
    'fr': 'Saisissez votre ville.',
    'en': 'Enter your city.',
  },
  'auth.register.confirmPassword': {
    'ar': 'تأكيد كلمة المرور',
    'fr': 'Confirmer le mot de passe',
    'en': 'Confirm password',
  },
  'auth.register.subtitle.step3': {
    'ar': 'اختر بيانات الدخول إلى حسابك.',
    'fr': 'Choisissez vos identifiants de connexion.',
    'en': 'Choose your sign-in details.',
  },
  'auth.register.stepOf3': {
    'ar': 'الخطوة {n} من 3',
    'fr': 'Étape {n} sur 3',
    'en': 'Step {n} of 3',
  },
  'auth.register.bio': {
    'ar': 'تقديم عن نفسك (اختياري)',
    'fr': 'Présentation (facultatif)',
    'en': 'About you (optional)',
  },
  'auth.register.servicesTitle': {
    'ar': 'خدماتك',
    'fr': 'Vos services',
    'en': 'Your services',
  },
  'auth.register.serviceN': {
    'ar': 'الخدمة {n}',
    'fr': 'Service {n}',
    'en': 'Service {n}',
  },
  'auth.register.addService': {
    'ar': 'إضافة خدمة أخرى',
    'fr': 'Ajouter un autre service',
    'en': 'Add another service',
  },
  'auth.register.removeService': {
    'ar': 'حذف هذه الخدمة',
    'fr': 'Supprimer ce service',
    'en': 'Remove this service',
  },
  'auth.register.serviceDescription': {
    'ar': 'وصف الخدمة',
    'fr': 'Description du service',
    'en': 'Service description',
  },
  'auth.register.serviceDescriptionRequired': {
    'ar': 'صف هذه الخدمة.',
    'fr': 'Décrivez ce service.',
    'en': 'Describe this service.',
  },
  'auth.register.serviceAddress': {
    'ar': 'عنوان تقديم الخدمة',
    'fr': 'Adresse du service',
    'en': 'Service address',
  },
  'auth.register.serviceCity': {
    'ar': 'مدينة الخدمة',
    'fr': 'Ville du service',
    'en': 'Service city',
  },
  'auth.register.servicePrice': {
    'ar': 'السعر',
    'fr': 'Tarif',
    'en': 'Price',
  },
  'auth.register.serviceCategoryDuplicate': {
    'ar': 'لا يمكن إضافة الفئة نفسها مرتين.',
    'fr': 'Une même catégorie ne peut être ajoutée qu’une fois.',
    'en': 'The same category can only be added once.',
  },
  'auth.register.useMyAddress': {
    'ar': 'استخدام عنواني ومدينتي',
    'fr': 'Utiliser mon adresse et ma ville',
    'en': 'Use my address and city',
  },
};

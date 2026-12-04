/// Form validator messages (utils/components/form_validators.dart).
///
/// Keys are `area.screen.name`; every key has ar, fr and en.
const Map<String, Map<String, String>> validatorsStrings = {
  'validators.required': {
    'ar': 'هذا الحقل مطلوب.',
    'fr': 'Ce champ est obligatoire.',
    'en': 'This field is required.',
  },
  'validators.name_required': {
    'ar': 'أدخل اسمك.',
    'fr': 'Saisissez votre nom.',
    'en': 'Enter your name.',
  },
  'validators.email_required': {
    'ar': 'أدخل بريدك الإلكتروني.',
    'fr': 'Saisissez votre adresse e-mail.',
    'en': 'Enter your email address.',
  },
  'validators.email_invalid': {
    'ar': 'أدخل عنوان بريد إلكتروني صالحًا.',
    'fr': 'Saisissez une adresse e-mail valide.',
    'en': 'Enter a valid email address.',
  },
  'validators.phone_required': {
    'ar': 'أدخل رقم هاتفك.',
    'fr': 'Saisissez votre numéro de téléphone.',
    'en': 'Enter your phone number.',
  },
  'validators.phone_invalid': {
    'ar': 'أدخل رقم هاتف صالحًا.',
    'fr': 'Saisissez un numéro de téléphone valide.',
    'en': 'Enter a valid phone number.',
  },
  'validators.identifier_required': {
    'ar': 'أدخل بريدك الإلكتروني أو رقم هاتفك.',
    'fr': 'Saisissez votre e-mail ou votre numéro de téléphone.',
    'en': 'Enter your email or phone number.',
  },
  'validators.identifier_invalid': {
    'ar': 'أدخل بريدًا إلكترونيًا أو رقم هاتف صالحًا.',
    'fr': 'Saisissez une adresse e-mail ou un numéro de téléphone valide.',
    'en': 'Enter a valid email address or phone number.',
  },
  'validators.password_required': {
    'ar': 'أدخل كلمة المرور.',
    'fr': 'Saisissez votre mot de passe.',
    'en': 'Enter your password.',
  },
  'validators.password_min': {
    'ar': 'استخدم {n} أحرف على الأقل.',
    'fr': 'Utilisez au moins {n} caractères.',
    'en': 'Use at least {n} characters.',
  },
  'validators.password_mismatch': {
    'ar': 'كلمتا المرور غير متطابقتين.',
    'fr': 'Les mots de passe ne correspondent pas.',
    'en': 'Passwords do not match.',
  },
};

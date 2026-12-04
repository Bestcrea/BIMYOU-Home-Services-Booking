import 'package:flutter/widgets.dart';

import 'shared_api.dart';

/// Translations of the screens shared by every space (messages, spaces,
/// settings). Same rule as the rest of the app: every key defines `ar`, `fr`
/// and `en`; `{name}` placeholders come from the `args` map.
String st(BuildContext context, String key, [Map<String, Object?> args = const {}]) =>
    stFor(Localizations.localeOf(context).languageCode, key, args);

String stFor(String language, String key, [Map<String, Object?> args = const {}]) {
  final entry = sharedStrings[key];
  var text = entry?[language] ?? entry?['en'] ?? key;
  args.forEach((name, value) {
    text = text.replaceAll('{$name}', value?.toString() ?? '');
  });
  return text;
}

/// Readable text for a [SharedApiException] message: the two transport errors
/// are translated, anything else is what the server said (already localised).
String stError(BuildContext context, Object error) {
  if (error is! SharedApiException) return st(context, 'shared.error.generic');
  final text = error.message;
  if (text == 'offline') return st(context, 'shared.error.offline');
  if (text == 'timeout') return st(context, 'shared.error.timeout');
  if (text == 'error') return st(context, 'shared.error.generic');
  return text;
}

const Map<String, Map<String, String>> sharedStrings = {
  'shared.error.offline': {
    'ar': 'لا يوجد اتصال بالإنترنت. حاول مرة أخرى.',
    'fr': 'Pas de connexion internet. Réessayez.',
    'en': 'No internet connection. Try again.',
  },
  'shared.error.timeout': {
    'ar': 'استغرق الطلب وقتاً طويلاً. حاول مرة أخرى.',
    'fr': 'La requête a pris trop de temps. Réessayez.',
    'en': 'The request took too long. Try again.',
  },
  'shared.error.generic': {
    'ar': 'حدث خطأ. حاول مرة أخرى.',
    'fr': 'Une erreur est survenue. Réessayez.',
    'en': 'Something went wrong. Try again.',
  },
  'shared.retry': {'ar': 'إعادة المحاولة', 'fr': 'Réessayer', 'en': 'Retry'},
  'shared.cancel': {'ar': 'إلغاء', 'fr': 'Annuler', 'en': 'Cancel'},
  'shared.save': {'ar': 'حفظ', 'fr': 'Enregistrer', 'en': 'Save'},
  'shared.back': {'ar': 'رجوع', 'fr': 'Retour', 'en': 'Back'},


  // --- Periods ---
  'period.today': {'ar': 'اليوم', 'fr': "Aujourd'hui", 'en': 'Today'},
  'period.month': {'ar': 'هذا الشهر', 'fr': 'Ce mois', 'en': 'This month'},
  'period.year': {'ar': 'هذه السنة', 'fr': 'Cette année', 'en': 'This year'},
  'period.custom': {'ar': 'فترة مخصصة', 'fr': 'Personnalisé', 'en': 'Custom'},

  // --- Agent dashboard ---
  'agent.dash.title': {'ar': 'لوحة الوكيل', 'fr': 'Tableau de bord agent', 'en': 'Agent dashboard'},
  'agent.dash.listings': {'ar': 'إعلاناتي', 'fr': 'Mes annonces', 'en': 'My listings'},
  'agent.dash.total': {'ar': 'الإجمالي', 'fr': 'Total', 'en': 'Total'},
  'agent.dash.active': {'ar': 'نشطة', 'fr': 'Actives', 'en': 'Active'},
  'agent.dash.pending': {'ar': 'قيد المراجعة', 'fr': 'En attente', 'en': 'Pending'},
  'agent.dash.sold': {'ar': 'مباعة', 'fr': 'Vendues', 'en': 'Sold'},
  'agent.dash.rented': {'ar': 'مكتراة', 'fr': 'Louées', 'en': 'Rented'},
  'agent.dash.activity': {'ar': 'النشاط', 'fr': 'Activité', 'en': 'Activity'},
  'agent.dash.contacts': {'ar': 'طلبات الاتصال', 'fr': 'Demandes de contact', 'en': 'Contact requests'},
  'agent.dash.interested': {'ar': 'عملاء مهتمون', 'fr': 'Clients intéressés', 'en': 'Interested clients'},
  'agent.dash.favorites': {'ar': 'المفضلات المستلمة', 'fr': 'Favoris reçus', 'en': 'Favorites received'},
  'agent.dash.views': {'ar': 'المشاهدات', 'fr': 'Vues des annonces', 'en': 'Listing views'},
  'agent.dash.visits': {'ar': 'طلبات الزيارة', 'fr': 'Demandes de visite', 'en': 'Visit requests'},
  'agent.dash.visits.pending': {'ar': 'في الانتظار', 'fr': 'À traiter', 'en': 'To answer'},
  'agent.dash.visits.accepted': {'ar': 'مقبولة', 'fr': 'Acceptées', 'en': 'Accepted'},
  'agent.dash.visits.declined': {'ar': 'مرفوضة', 'fr': 'Refusées', 'en': 'Declined'},
  'agent.dash.reviews': {'ar': 'التقييمات', 'fr': 'Avis', 'en': 'Reviews'},
  'agent.dash.chart': {'ar': 'الطلبات خلال الفترة', 'fr': 'Demandes sur la période', 'en': 'Requests over the period'},
  'agent.dash.profileHint': {
    'ar': 'أكمل ملفك (العنوان، الهاتف، واتساب) ليتواصل معك العملاء.',
    'fr': 'Complétez votre profil (adresse, téléphone, WhatsApp) pour que les clients vous contactent.',
    'en': 'Complete your profile (address, phone, WhatsApp) so clients can reach you.',
  },
  'agent.nav.dashboard': {'ar': 'الرئيسية', 'fr': 'Tableau de bord', 'en': 'Dashboard'},
  'agent.nav.listings': {'ar': 'إعلاناتي', 'fr': 'Annonces', 'en': 'Listings'},
  'agent.nav.visits': {'ar': 'الزيارات', 'fr': 'Visites', 'en': 'Visits'},
  'agent.nav.messages': {'ar': 'الرسائل', 'fr': 'Messages', 'en': 'Messages'},
  'agent.nav.menu': {'ar': 'القائمة', 'fr': 'Menu', 'en': 'Menu'},

  // --- Agent profile ---
  'agent.profile.title': {'ar': 'ملفي المهني', 'fr': 'Mon profil agent', 'en': 'My agent profile'},
  'agent.profile.agency': {'ar': 'اسم الوكالة', 'fr': "Nom de l'agence", 'en': 'Agency name'},
  'agent.profile.whatsapp': {'ar': 'واتساب', 'fr': 'WhatsApp', 'en': 'WhatsApp'},
  'agent.profile.license': {'ar': 'رقم الرخصة', 'fr': 'Numéro de licence', 'en': 'Licence number'},
  'agent.profile.years': {'ar': 'سنوات الخبرة', 'fr': "Années d'expérience", 'en': 'Years of experience'},
  'agent.profile.bio': {'ar': 'تقديم', 'fr': 'Présentation', 'en': 'About you'},
  'agent.profile.noLocation': {'ar': 'لم يتم تحديد الموقع بعد.', 'fr': 'Position GPS non renseignée.', 'en': 'GPS position not set yet.'},
  'agent.profile.useLocation': {'ar': 'استخدام موقعي', 'fr': 'Utiliser ma position', 'en': 'Use my location'},
  'agent.profile.locationDenied': {
    'ar': 'لم يتم السماح بالوصول إلى الموقع.',
    'fr': "L'accès à la position a été refusé.",
    'en': 'Location access was denied.',
  },
  'agent.profile.locationFailed': {
    'ar': 'تعذر تحديد موقعك.',
    'fr': 'Impossible de déterminer votre position.',
    'en': 'Could not determine your position.',
  },
  'agent.profile.saved': {'ar': 'تم حفظ الملف.', 'fr': 'Profil enregistré.', 'en': 'Profile saved.'},
  'agent.profile.verification.approved': {'ar': 'حساب موثّق', 'fr': 'Compte vérifié', 'en': 'Verified account'},
  'agent.profile.verification.pending': {'ar': 'قيد التحقق', 'fr': 'Vérification en cours', 'en': 'Verification pending'},
  'agent.profile.verification.rejected': {'ar': 'تم رفض التحقق', 'fr': 'Vérification refusée', 'en': 'Verification rejected'},
  'agent.profile.verification.unverified': {'ar': 'غير موثّق', 'fr': 'Non vérifié', 'en': 'Not verified'},

  // --- Favorites hub ---
  'fav.hub.title': {'ar': 'مفضلتي', 'fr': 'Mes favoris', 'en': 'My favorites'},
  'fav.hub.services': {'ar': 'الخدمات', 'fr': 'Services', 'en': 'Services'},
  'fav.hub.professionals': {'ar': 'المحترفون', 'fr': 'Professionnels', 'en': 'Professionals'},
  'fav.hub.properties': {'ar': 'العقارات', 'fr': 'Annonces', 'en': 'Listings'},
  'fav.hub.agents': {'ar': 'الوكلاء', 'fr': 'Agents', 'en': 'Agents'},
  'fav.hub.empty': {
    'ar': 'لا شيء هنا بعد. اضغط على القلب لحفظ ما يعجبك.',
    'fr': 'Rien ici pour le moment. Touchez le cœur pour enregistrer ce qui vous plaît.',
    'en': 'Nothing here yet. Tap the heart to save what you like.',
  },
  'fav.hub.remove': {'ar': 'المفضلة', 'fr': 'Favori', 'en': 'Favorite'},

  // --- Agents (client side) ---
  'agents.title': {'ar': 'الوكلاء العقاريون', 'fr': 'Agents immobiliers', 'en': 'Real estate agents'},
  'agents.search': {'ar': 'ابحث عن وكيل أو وكالة…', 'fr': 'Rechercher un agent ou une agence…', 'en': 'Search an agent or agency…'},
  'agents.listings': {'ar': 'إعلانات', 'fr': 'annonces', 'en': 'listings'},
  'agents.listingsTitle': {'ar': 'إعلانات', 'fr': 'Annonces', 'en': 'Listings'},
  'agents.noListings': {'ar': 'لا توجد إعلانات منشورة.', 'fr': 'Aucune annonce publiée.', 'en': 'No published listings.'},
  'agents.reviews': {'ar': 'التقييمات', 'fr': 'Avis', 'en': 'Reviews'},
  'agents.noReviews': {'ar': 'لا توجد تقييمات بعد.', 'fr': "Pas encore d'avis.", 'en': 'No reviews yet.'},
  'agents.call': {'ar': 'اتصال', 'fr': 'Appeler', 'en': 'Call'},
  'agents.signIn': {
    'ar': 'سجّل الدخول لمتابعة هذا الإجراء.',
    'fr': 'Connectez-vous pour continuer.',
    'en': 'Sign in to continue.',
  },
  'agents.review.write': {'ar': 'اكتب تقييمًا', 'fr': 'Donner mon avis', 'en': 'Write a review'},
  'agents.review.comment': {'ar': 'تعليقك (اختياري)', 'fr': 'Votre commentaire (facultatif)', 'en': 'Your comment (optional)'},
  'agents.review.send': {'ar': 'إرسال', 'fr': 'Envoyer', 'en': 'Send'},
  'agents.review.thanks': {'ar': 'شكرًا على تقييمك!', 'fr': 'Merci pour votre avis !', 'en': 'Thanks for your review!'},
  'reviews.verifiedMission': {'ar': 'تقييم موثّق (مهمة منجزة)', 'fr': 'Avis vérifié (mission terminée)', 'en': 'Verified review (completed job)'},
  'agents.review.verified': {'ar': 'تقييم موثّق (زيارة مقبولة)', 'fr': 'Avis vérifié (visite acceptée)', 'en': 'Verified review (accepted visit)'},

  // --- Professional dashboard ---
  'pro.dash.revenue': {'ar': 'الإيرادات', 'fr': 'Revenus', 'en': 'Revenue'},
  'pro.dash.revenue.period': {'ar': 'الفترة المختارة', 'fr': 'Période choisie', 'en': 'Selected period'},
  'pro.dash.revenue.total': {'ar': 'الإجمالي', 'fr': 'Total', 'en': 'All time'},
  'pro.dash.bookings': {'ar': 'الحجوزات', 'fr': 'Réservations', 'en': 'Bookings'},
  'pro.dash.bookings.total': {'ar': 'المجموع', 'fr': 'Total', 'en': 'Total'},
  'pro.dash.bookings.pending': {'ar': 'قيد الانتظار', 'fr': 'En attente', 'en': 'Pending'},
  'pro.dash.bookings.confirmed': {'ar': 'مؤكدة / جارية', 'fr': 'Confirmées / en cours', 'en': 'Confirmed / in progress'},
  'pro.dash.bookings.completed': {'ar': 'منجزة', 'fr': 'Terminées', 'en': 'Completed'},
  'pro.dash.bookings.cancelled': {'ar': 'ملغاة', 'fr': 'Annulées', 'en': 'Cancelled'},
  'pro.dash.rating': {'ar': 'التقييم', 'fr': 'Note', 'en': 'Rating'},

  // --- Service form (professional) ---
  'svc.youReceive': {'ar': 'ما تتقاضاه', 'fr': 'Vous recevez', 'en': 'You receive'},
  'svc.commission': {'ar': 'عمولة BIMYON ({pct}%)', 'fr': 'Commission BIMYON ({pct} %)', 'en': 'BIMYON commission ({pct}%)'},
  'svc.clientSees': {'ar': 'سعر العميل', 'fr': 'Prix affiché au client', 'en': 'Price shown to the client'},
  'svc.perHour': {'ar': '/ساعة', 'fr': '/ h', 'en': '/ h'},
  'svc.contact': {'ar': 'التواصل والتوفر', 'fr': 'Contact et disponibilité', 'en': 'Contact and availability'},
  'svc.phone': {'ar': 'الهاتف', 'fr': 'Téléphone', 'en': 'Phone'},
  'svc.whatsapp': {'ar': 'واتساب', 'fr': 'WhatsApp', 'en': 'WhatsApp'},
  'svc.availability': {'ar': 'أوقات التوفر (مثلاً: الإثنين–السبت 9:00–18:00)', 'fr': 'Disponibilité (ex. lundi–samedi 9h–18h)', 'en': 'Availability (e.g. Mon–Sat 9am–6pm)'},
  'svc.photos': {'ar': 'صور الخدمة', 'fr': 'Photos du service', 'en': 'Service photos'},

  'fee.info': {
    'ar': 'عمولة BIMYON: {realEstate}٪ على العقارات، و{services}٪ على الخدمات المنزلية. نشر الإعلانات مجاني.',
    'fr': 'Commission BIMYON : {realEstate} % sur l\'immobilier et {services} % sur les services à domicile. La publication d\'annonces est gratuite.',
    'en': 'BIMYON commission: {realEstate}% on real estate and {services}% on home services. Publishing listings is free.',
  },

  'fee.example': {
    'ar': 'مثال: خدمة بسعر {price} + عمولة {pct}٪ = يدفع العميل {total}، وتستلم {price}.',
    'fr': 'Exemple : un service à {price} + {pct} % de commission = {total} payés par le client, {price} reçus par le professionnel.',
    'en': 'Example: a {price} service + {pct}% commission = the client pays {total}, the professional receives {price}.',
  },

  // --- Messages ---
  'chat.message': {'ar': 'مراسلة', 'fr': 'Écrire', 'en': 'Message'},
  'chat.whatsapp': {'ar': 'واتساب', 'fr': 'WhatsApp', 'en': 'WhatsApp'},
  'prop.viewAgent': {'ar': 'عرض صفحة الوكيل', 'fr': "Voir la page de l'agent", 'en': "View the agent's page"},
  'chat.title': {'ar': 'الرسائل', 'fr': 'Messages', 'en': 'Messages'},
  'chat.search': {
    'ar': 'ابحث عن محادثة أو شخص…',
    'fr': 'Rechercher une conversation ou une personne…',
    'en': 'Search a conversation or a person…',
  },
  'chat.empty': {
    'ar': 'لا توجد محادثات بعد. ابحث عن شخص لبدء محادثة.',
    'fr': 'Aucune conversation. Recherchez une personne pour en démarrer une.',
    'en': 'No conversation yet. Search for a person to start one.',
  },
  'chat.noResult': {'ar': 'لا توجد نتائج.', 'fr': 'Aucun résultat.', 'en': 'No result.'},
  'chat.people': {'ar': 'الأشخاص', 'fr': 'Personnes', 'en': 'People'},
  'chat.new': {'ar': 'محادثة جديدة', 'fr': 'Nouvelle conversation', 'en': 'New conversation'},
  'chat.new.search': {
    'ar': 'ابحث بالاسم…',
    'fr': 'Rechercher par nom…',
    'en': 'Search by name…',
  },
  'chat.new.hint': {
    'ar': 'اكتب اسم مهني أو وكيل عقاري لبدء محادثة معه.',
    'fr': "Saisissez le nom d'un professionnel ou d'un agent pour démarrer une conversation.",
    'en': 'Type the name of a professional or an agent to start a conversation.',
  },
  'chat.direct': {'ar': 'الرسائل المباشرة', 'fr': 'Messages directs', 'en': 'Direct messages'},
  'chat.new.recent': {'ar': 'محادثات سابقة', 'fr': 'Conversations récentes', 'en': 'Recent conversations'},
  'chat.you': {'ar': 'أنت', 'fr': 'Vous', 'en': 'You'},
  'chat.attachment': {'ar': 'مرفق', 'fr': 'Pièce jointe', 'en': 'Attachment'},
  'chat.write': {'ar': 'اكتب رسالة…', 'fr': 'Écrire un message…', 'en': 'Write a message…'},
  'chat.send': {'ar': 'إرسال', 'fr': 'Envoyer', 'en': 'Send'},
  'chat.seen': {'ar': 'تمت المشاهدة', 'fr': 'Vu', 'en': 'Seen'},
  'chat.sendFailed': {
    'ar': 'تعذر إرسال الرسالة.',
    'fr': "Le message n'a pas pu être envoyé.",
    'en': 'The message could not be sent.',
  },
  'chat.openFailed': {
    'ar': 'لا يمكن التواصل مع هذا الشخص.',
    'fr': 'Cette personne ne peut pas être contactée.',
    'en': 'This person cannot be contacted.',
  },
  'chat.kind.agent': {'ar': 'وكيل عقاري', 'fr': 'Agent immobilier', 'en': 'Real estate agent'},
  'chat.kind.professional': {'ar': 'محترف', 'fr': 'Professionnel', 'en': 'Professional'},
  'chat.kind.client': {'ar': 'عميل', 'fr': 'Client', 'en': 'Client'},
  'chat.fileSaved': {
    'ar': 'تم استلام الملف.',
    'fr': 'Fichier reçu.',
    'en': 'File received.',
  },
  'chat.write.contact': {
    'ar': 'إرسال رسالة',
    'fr': 'Envoyer un message',
    'en': 'Send a message',
  },

  // --- Spaces (switch account) ---
  'spaces.title': {'ar': 'مساحاتي', 'fr': 'Mes espaces', 'en': 'My spaces'},
  'spaces.intro': {
    'ar': 'حساب واحد وعدة مساحات: بدّل متى شئت دون إنشاء حساب ثانٍ.',
    'fr': 'Un seul compte, plusieurs espaces : changez quand vous voulez, sans créer de second compte.',
    'en': 'One account, several spaces: switch whenever you want, without creating a second account.',
  },
  'spaces.client': {'ar': 'مساحة العميل', 'fr': 'Espace client', 'en': 'Client space'},
  'spaces.client.desc': {
    'ar': 'اعثر على حرفيين موثوقين واحجز خدماتهم وابحث عن عقار.',
    'fr': 'Trouvez et réservez des professionnels de confiance et cherchez un bien.',
    'en': 'Find and book trusted tradespeople and look for a property.',
  },
  'spaces.tradesperson': {'ar': 'مساحة المحترف', 'fr': 'Espace professionnel', 'en': 'Professional space'},
  'spaces.tradesperson.desc': {
    'ar': 'اعرض خدماتك واكسب عملاء جدداً.',
    'fr': 'Proposez vos services et gagnez de nouveaux clients.',
    'en': 'Offer your services and win new clients.',
  },
  'spaces.agent': {'ar': 'مساحة الوكيل العقاري', 'fr': 'Espace agent immobilier', 'en': 'Real estate agent space'},
  'spaces.agent.desc': {
    'ar': 'انشر الشقق والمنازل والأراضي واستقبل طلبات الزيارة.',
    'fr': 'Publiez appartements, maisons et terrains et recevez des demandes de visite.',
    'en': 'Publish apartments, houses and land and receive visit requests.',
  },
  'spaces.current': {'ar': 'المساحة الحالية', 'fr': 'Espace actuel', 'en': 'Current space'},
  'spaces.switch': {'ar': 'الانتقال إلى هذه المساحة', 'fr': 'Passer à cet espace', 'en': 'Switch to this space'},
  'spaces.add': {'ar': 'إضافة هذه المساحة', 'fr': 'Ajouter cet espace', 'en': 'Add this space'},
  'spaces.create': {'ar': 'إنشاء هذه المساحة', 'fr': 'Créer cet espace', 'en': 'Create this space'},
  'spaces.field.address': {'ar': 'العنوان', 'fr': 'Adresse', 'en': 'Address'},
  'spaces.field.city': {'ar': 'المدينة', 'fr': 'Ville', 'en': 'City'},
  'spaces.field.agency': {'ar': 'اسم الوكالة (اختياري)', 'fr': "Nom de l'agence (facultatif)", 'en': 'Agency name (optional)'},
  'spaces.field.category': {'ar': 'المهنة الرئيسية', 'fr': 'Métier principal', 'en': 'Primary trade'},
  'spaces.field.years': {'ar': 'سنوات الخبرة', 'fr': "Années d'expérience", 'en': 'Years of experience'},
  'spaces.required': {'ar': 'هذا الحقل مطلوب', 'fr': 'Ce champ est obligatoire', 'en': 'This field is required'},

  // --- Settings / menu ---
  'menu.switchSpace': {'ar': 'تبديل المساحة', 'fr': "Changer d'espace", 'en': 'Switch space'},
  'menu.push': {'ar': 'الإشعارات الفورية', 'fr': 'Notifications push', 'en': 'Push notifications'},
  'menu.push.desc': {
    'ar': 'تلقي التنبيهات على هاتفك.',
    'fr': 'Recevoir les alertes sur votre téléphone.',
    'en': 'Receive alerts on your phone.',
  },
  'menu.help': {'ar': 'المساعدة والأسئلة الشائعة', 'fr': 'Aide et FAQ', 'en': 'Help and FAQ'},
  'menu.whatsapp': {'ar': 'الدعم عبر واتساب', 'fr': 'Support WhatsApp', 'en': 'WhatsApp support'},
  'menu.about': {'ar': 'عن BIMYON', 'fr': 'À propos de BIMYON', 'en': 'About BIMYON'},
  'menu.privacy': {'ar': 'سياسة الخصوصية', 'fr': 'Politique de confidentialité', 'en': 'Privacy policy'},
  'menu.terms': {'ar': 'شروط الاستخدام', 'fr': "Conditions d'utilisation", 'en': 'Terms of use'},
  'menu.notifications': {'ar': 'الإشعارات', 'fr': 'Notifications', 'en': 'Notifications'},
  'menu.messages': {'ar': 'الرسائل', 'fr': 'Messages', 'en': 'Messages'},
  'menu.openFailed': {
    'ar': 'تعذر فتح الرابط.',
    'fr': "Impossible d'ouvrir le lien.",
    'en': 'The link could not be opened.',
  },
  'role.note': {
    'ar': 'يمكنك تغيير الفضاء في أي وقت من القائمة.',
    'fr': "Vous pourrez changer d'espace à tout moment depuis le menu.",
    'en': 'You can switch space at any time from the menu.',
  },

  'role.tab.title': {'ar': 'أنا…', 'fr': 'Je suis…', 'en': 'I am a…'},
  'role.tab.client': {'ar': 'عميل', 'fr': 'Client', 'en': 'Client'},
  'role.tab.pro': {'ar': 'حرفي', 'fr': 'Professionnel', 'en': 'Professional'},
  'role.tab.agent': {'ar': 'وكيل عقاري', 'fr': 'Agent immo', 'en': 'Agent'},
  'auth.step.of': {
    'ar': 'الخطوة {n} من {total}',
    'fr': 'Étape {n} sur {total}',
    'en': 'Step {n} of {total}',
  },

  // --- Onboarding (new design) ---
  'ob.1.title': {
    'ar': 'الحرفي المناسب في الوقت المناسب',
    'fr': 'Le bon pro, au bon moment',
    'en': 'The right pro, right when you need them',
  },
  'ob.1.text': {
    'ar': 'كهربائي، سبّاك، دهّان… اعثر على حرفي بالقرب منك في ثوانٍ.',
    'fr': 'Électricien, plombier, peintre… trouvez un professionnel près de chez vous en quelques secondes.',
    'en': 'Electrician, plumber, painter… find a professional near you in seconds.',
  },
  'ob.2.title': {
    'ar': 'احجز بثقة وبسعر واضح',
    'fr': 'Réservez en toute confiance',
    'en': 'Book with confidence',
  },
  'ob.2.text': {
    'ar': 'قارن الأسعار، تحدّث مع الحرفي وتابع حجزك خطوة بخطوة. سعر واضح بدون مفاجآت.',
    'fr': 'Comparez les prix, discutez avec le professionnel et suivez votre réservation pas à pas. Un prix clair, sans surprise.',
    'en': 'Compare prices, chat with the professional and follow your booking step by step. Clear pricing, no surprises.',
  },
  'ob.3.title': {
    'ar': 'كل بيميون في جيبك',
    'fr': 'Tout BIMYON dans votre poche',
    'en': 'All of BIMYON in your pocket',
  },
  'ob.3.text': {
    'ar': 'خدمات منزلية، عقارات، رسائل ومفضّلة: تطبيق واحد للعملاء والحرفيين والوكلاء العقاريين.',
    'fr': 'Services à domicile, immobilier, messagerie et favoris : une seule application pour les clients, les professionnels et les agents.',
    'en': 'Home services, real estate, messaging and favourites: one app for clients, professionals and agents.',
  },
  'ob.badge.near': {'ar': 'بالقرب منك', 'fr': 'Près de chez vous', 'en': 'Near you'},
  'ob.phone.search': {'ar': 'عمّ تبحث؟', 'fr': 'Que cherchez-vous ?', 'en': 'What do you need?'},
  'ob.phone.book': {'ar': 'احجز', 'fr': 'Réserver', 'en': 'Book'},
  'ob.float.booked': {'ar': 'تم تأكيد الحجز', 'fr': 'Réservation confirmée', 'en': 'Booking confirmed'},
  'ob.float.chat': {'ar': 'محادثة مباشرة', 'fr': 'Messagerie intégrée', 'en': 'Built-in chat'},

  'agent.profile.sec.agency': {'ar': 'الوكالة', 'fr': "L'agence", 'en': 'Agency'},
  'agent.profile.sec.contact': {'ar': 'التواصل والعنوان', 'fr': 'Contact et adresse', 'en': 'Contact and address'},
  'agent.profile.sec.location': {'ar': 'الموقع على الخريطة', 'fr': 'Position sur la carte', 'en': 'Map position'},

  'pro.stat.jobs': {'ar': 'مهمة منجزة', 'fr': 'Missions', 'en': 'Jobs done'},
  'pro.stat.rating': {'ar': 'التقييم', 'fr': 'Note', 'en': 'Rating'},
  'pro.stat.years': {'ar': 'سنوات الخبرة', 'fr': "Ans d'expérience", 'en': 'Years of experience'},

  // --- Reviews of a professional / agent ---
  'reviews.title': {'ar': 'التقييمات', 'fr': 'Mes avis', 'en': 'My reviews'},
  'reviews.empty': {'ar': 'لم تتلقَّ أي تقييم بعد. ستظهر هنا تقييمات عملائك.', 'fr': "Vous n'avez pas encore reçu d'avis. Ceux de vos clients apparaîtront ici.", 'en': 'No reviews yet. Your clients’ reviews will appear here.'},
  'reviews.count': {'ar': '{n} تقييم', 'fr': '{n} avis', 'en': '{n} reviews'},
  'reviews.more': {'ar': 'عرض المزيد', 'fr': 'Voir plus', 'en': 'Show more'},

  // --- Service categories (names match the website) ---
  'cat.plumbing': {'ar': 'السباكة', 'fr': 'Plomberie', 'en': 'Plumbing'},
  'cat.electricity': {'ar': 'الكهرباء', 'fr': 'Électricité', 'en': 'Electricity'},
  'cat.painting': {'ar': 'الصباغة', 'fr': 'Peinture', 'en': 'Painting'},
  'cat.cleaning': {'ar': 'التنظيف', 'fr': 'Nettoyage', 'en': 'Cleaning'},
  'cat.garden': {'ar': 'البستنة', 'fr': 'Jardinage', 'en': 'Gardening'},
  'cat.realestate': {'ar': 'العقارات', 'fr': 'Immobilier', 'en': 'Real estate'},
};

/// Country list used by the phone-number field (flag, dial code, name in the
/// three app languages). No dependency: the flag is built from the ISO code
/// with Unicode regional-indicator symbols.
class Country {
  const Country(this.iso, this.dialCode, this.fr, this.en, this.ar);

  /// ISO 3166-1 alpha-2 code, upper case.
  final String iso;

  /// International dial code with the leading plus, e.g. `+212`.
  final String dialCode;

  final String fr;
  final String en;
  final String ar;

  /// Flag emoji built from [iso].
  String get flag => String.fromCharCodes(
    iso.toUpperCase().codeUnits.map((c) => 0x1F1E6 + (c - 0x41)),
  );

  String name(String languageCode) => switch (languageCode) {
    'ar' => ar,
    'fr' => fr,
    _ => en,
  };

  bool matches(String query) {
    final q = query.trim().toLowerCase();
    if (q.isEmpty) return true;
    final digits = q.startsWith('+') ? q : '+$q';
    return fr.toLowerCase().contains(q) ||
        en.toLowerCase().contains(q) ||
        ar.contains(q) ||
        iso.toLowerCase() == q ||
        dialCode.startsWith(digits);
  }
}

/// Morocco is first and the default; the rest is alphabetical by French name.
class Countries {
  Countries._();

  static const Country morocco = Country(
    'MA',
    '+212',
    'Maroc',
    'Morocco',
    'المغرب',
  );

  static const List<Country> all = [
    morocco,
    Country('ZA', '+27', 'Afrique du Sud', 'South Africa', 'جنوب أفريقيا'),
    Country('DE', '+49', 'Allemagne', 'Germany', 'ألمانيا'),
    Country('DZ', '+213', 'Algérie', 'Algeria', 'الجزائر'),
    Country('AO', '+244', 'Angola', 'Angola', 'أنغولا'),
    Country('SA', '+966', 'Arabie saoudite', 'Saudi Arabia', 'السعودية'),
    Country('AR', '+54', 'Argentine', 'Argentina', 'الأرجنتين'),
    Country('AU', '+61', 'Australie', 'Australia', 'أستراليا'),
    Country('AT', '+43', 'Autriche', 'Austria', 'النمسا'),
    Country('BH', '+973', 'Bahreïn', 'Bahrain', 'البحرين'),
    Country('BE', '+32', 'Belgique', 'Belgium', 'بلجيكا'),
    Country('BJ', '+229', 'Bénin', 'Benin', 'بنين'),
    Country('BR', '+55', 'Brésil', 'Brazil', 'البرازيل'),
    Country('BF', '+226', 'Burkina Faso', 'Burkina Faso', 'بوركينا فاسو'),
    Country('CM', '+237', 'Cameroun', 'Cameroon', 'الكاميرون'),
    Country('CA', '+1', 'Canada', 'Canada', 'كندا'),
    Country('CL', '+56', 'Chili', 'Chile', 'تشيلي'),
    Country('CN', '+86', 'Chine', 'China', 'الصين'),
    Country('CY', '+357', 'Chypre', 'Cyprus', 'قبرص'),
    Country('CO', '+57', 'Colombie', 'Colombia', 'كولومبيا'),
    Country('KM', '+269', 'Comores', 'Comoros', 'جزر القمر'),
    Country('CG', '+242', 'Congo', 'Congo', 'الكونغو'),
    Country('CD', '+243', 'RD Congo', 'DR Congo', 'الكونغو الديمقراطية'),
    Country('KR', '+82', 'Corée du Sud', 'South Korea', 'كوريا الجنوبية'),
    Country('CI', '+225', 'Côte d’Ivoire', 'Côte d’Ivoire', 'كوت ديفوار'),
    Country('DK', '+45', 'Danemark', 'Denmark', 'الدنمارك'),
    Country('DJ', '+253', 'Djibouti', 'Djibouti', 'جيبوتي'),
    Country('EG', '+20', 'Égypte', 'Egypt', 'مصر'),
    Country('AE', '+971', 'Émirats arabes unis', 'United Arab Emirates', 'الإمارات'),
    Country('ES', '+34', 'Espagne', 'Spain', 'إسبانيا'),
    Country('US', '+1', 'États-Unis', 'United States', 'الولايات المتحدة'),
    Country('FI', '+358', 'Finlande', 'Finland', 'فنلندا'),
    Country('FR', '+33', 'France', 'France', 'فرنسا'),
    Country('GA', '+241', 'Gabon', 'Gabon', 'الغابون'),
    Country('GH', '+233', 'Ghana', 'Ghana', 'غانا'),
    Country('GR', '+30', 'Grèce', 'Greece', 'اليونان'),
    Country('GN', '+224', 'Guinée', 'Guinea', 'غينيا'),
    Country('IN', '+91', 'Inde', 'India', 'الهند'),
    Country('ID', '+62', 'Indonésie', 'Indonesia', 'إندونيسيا'),
    Country('IQ', '+964', 'Irak', 'Iraq', 'العراق'),
    Country('IE', '+353', 'Irlande', 'Ireland', 'أيرلندا'),
    Country('IT', '+39', 'Italie', 'Italy', 'إيطاليا'),
    Country('JP', '+81', 'Japon', 'Japan', 'اليابان'),
    Country('JO', '+962', 'Jordanie', 'Jordan', 'الأردن'),
    Country('KE', '+254', 'Kenya', 'Kenya', 'كينيا'),
    Country('KW', '+965', 'Koweït', 'Kuwait', 'الكويت'),
    Country('LB', '+961', 'Liban', 'Lebanon', 'لبنان'),
    Country('LY', '+218', 'Libye', 'Libya', 'ليبيا'),
    Country('LU', '+352', 'Luxembourg', 'Luxembourg', 'لوكسمبورغ'),
    Country('MG', '+261', 'Madagascar', 'Madagascar', 'مدغشقر'),
    Country('ML', '+223', 'Mali', 'Mali', 'مالي'),
    Country('MR', '+222', 'Mauritanie', 'Mauritania', 'موريتانيا'),
    Country('MX', '+52', 'Mexique', 'Mexico', 'المكسيك'),
    Country('NE', '+227', 'Niger', 'Niger', 'النيجر'),
    Country('NG', '+234', 'Nigéria', 'Nigeria', 'نيجيريا'),
    Country('NO', '+47', 'Norvège', 'Norway', 'النرويج'),
    Country('OM', '+968', 'Oman', 'Oman', 'عُمان'),
    Country('PK', '+92', 'Pakistan', 'Pakistan', 'باكستان'),
    Country('PS', '+970', 'Palestine', 'Palestine', 'فلسطين'),
    Country('NL', '+31', 'Pays-Bas', 'Netherlands', 'هولندا'),
    Country('PL', '+48', 'Pologne', 'Poland', 'بولندا'),
    Country('PT', '+351', 'Portugal', 'Portugal', 'البرتغال'),
    Country('QA', '+974', 'Qatar', 'Qatar', 'قطر'),
    Country('RO', '+40', 'Roumanie', 'Romania', 'رومانيا'),
    Country('GB', '+44', 'Royaume-Uni', 'United Kingdom', 'المملكة المتحدة'),
    Country('RU', '+7', 'Russie', 'Russia', 'روسيا'),
    Country('SN', '+221', 'Sénégal', 'Senegal', 'السنغال'),
    Country('SE', '+46', 'Suède', 'Sweden', 'السويد'),
    Country('CH', '+41', 'Suisse', 'Switzerland', 'سويسرا'),
    Country('SY', '+963', 'Syrie', 'Syria', 'سوريا'),
    Country('TD', '+235', 'Tchad', 'Chad', 'تشاد'),
    Country('TG', '+228', 'Togo', 'Togo', 'توغو'),
    Country('TN', '+216', 'Tunisie', 'Tunisia', 'تونس'),
    Country('TR', '+90', 'Turquie', 'Türkiye', 'تركيا'),
    Country('UA', '+380', 'Ukraine', 'Ukraine', 'أوكرانيا'),
    Country('YE', '+967', 'Yémen', 'Yemen', 'اليمن'),
  ];

  /// Longest dial code first, so `+212` is tried before `+21`.
  static List<Country> get _byDialLength {
    final list = List<Country>.of(all);
    list.sort((a, b) => b.dialCode.length.compareTo(a.dialCode.length));
    return list;
  }

  /// Finds the country of an international number (`+212612345678`); null when
  /// no dial code matches.
  static Country? fromInternational(String number) {
    for (final country in _byDialLength) {
      if (number.startsWith(country.dialCode)) return country;
    }
    return null;
  }
}

/// Phone-number helpers shared by the sign-up forms.
class PhoneNumbers {
  PhoneNumbers._();

  /// Builds the number sent to the API (`+212612345678`) from the country and
  /// what the user typed: spaces, dashes and a leading national `0` are dropped.
  static String compose(Country country, String typed) {
    var digits = typed.replaceAll(RegExp(r'\D'), '');
    if (digits.startsWith('00')) digits = digits.substring(2);
    // The user typed the full international number: keep it.
    final plusDigits = country.dialCode.substring(1);
    if (typed.trim().startsWith('+') || typed.trim().startsWith('00')) {
      if (digits.startsWith(plusDigits)) digits = digits.substring(plusDigits.length);
    }
    digits = digits.replaceFirst(RegExp(r'^0+'), '');
    return '${country.dialCode}$digits';
  }

  /// Null when the typed number is acceptable, otherwise the problem:
  /// `empty` or `invalid`.
  static String? check(Country country, String typed) {
    if (typed.trim().isEmpty) return 'empty';
    final full = compose(country, typed);
    final national = full.substring(country.dialCode.length);
    if (country.iso == 'MA') {
      return RegExp(r'^[567]\d{8}$').hasMatch(national) ? null : 'invalid';
    }
    return RegExp(r'^\d{6,12}$').hasMatch(national) &&
            full.length <= 16
        ? null
        : 'invalid';
  }
}

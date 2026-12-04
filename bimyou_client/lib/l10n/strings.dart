// All translations, merged from the per-area files in `strings/`.
//
// Add keys to the area file that owns the screen (never to this file).

import 'strings/common.dart';
import 'strings/auth.dart';
import 'strings/home.dart';
import 'strings/home_banners.dart';
import 'strings/discovery.dart';
import 'strings/booking.dart';
import 'strings/bookings.dart';
import 'strings/chat.dart';
import 'strings/notifications.dart';
import 'strings/profile.dart';
import 'strings/onboarding.dart';
import 'strings/properties.dart';
import 'strings/errors.dart';
import 'strings/validators.dart';
import 'strings/services_section.dart';
import 'strings/status.dart';

final Map<String, Map<String, String>> strings = {
  ...commonStrings,
  ...authStrings,
  ...homeStrings,
  ...homeBannerStrings,
  ...discoveryStrings,
  ...bookingStrings,
  ...bookingsStrings,
  ...chatStrings,
  ...notificationsStrings,
  ...profileStrings,
  ...onboardingStrings,
  ...propertiesStrings,
  ...errorsStrings,
  ...validatorsStrings,
  ...statusStrings,
  ...servicesSectionStrings,
};

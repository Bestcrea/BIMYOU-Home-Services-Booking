import 'package:flutter/foundation.dart';
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:intl/date_symbol_data_local.dart';

import 'data/network/api_urls.dart';
import 'app/bimyou_root.dart';
import 'utils/components/config_error_app.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();

  // Date/number symbols for every UI language (ar uses the fr patterns so digits
  // stay Latin); DateFormat throws without this when the locale is not preloaded.
  await initializeDateFormatting();

  // debugPrint is not silenced by release mode on its own; make sure nothing
  // (tokens, request details) reaches the device log in production builds.
  if (kReleaseMode) {
    debugPrint = (String? message, {int? wrapWidth}) {};
  }

  // With the Figtree and Tajawal files in assets/google_fonts (see its README) and
  // --dart-define=BUNDLED_FONTS=true the app never contacts Google for fonts.
  if (const bool.fromEnvironment('BUNDLED_FONTS')) {
    GoogleFonts.config.allowRuntimeFetching = false;
  }

  final configErrorKey = ApiUrls.configErrorKey;
  if (configErrorKey != null) {
    runApp(ConfigErrorApp(messageKey: configErrorKey));
    return;
  }

  runApp(const BimyouRoot());
}

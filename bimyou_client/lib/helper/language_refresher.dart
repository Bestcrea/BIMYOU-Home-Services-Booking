import 'package:flutter/widgets.dart';
import 'package:provider/provider.dart';

import '../l10n/locale_controller.dart';
import '../services/auth_service.dart';
import '../services/category_service.dart';
import '../services/marketing_service.dart';
import '../services/notification_service.dart';

/// Server texts (category names, notification titles...) arrive already
/// translated to the language of the request (`Accept-Language`). When the
/// user switches language, the lists loaded before would stay in the old
/// language, so this widget reloads them once the new language is applied.
///
/// Place it below the providers and the [LocaleController].
class LanguageRefresher extends StatefulWidget {
  const LanguageRefresher({super.key, required this.child});

  final Widget child;

  @override
  State<LanguageRefresher> createState() => _LanguageRefresherState();
}

class _LanguageRefresherState extends State<LanguageRefresher> {
  String? _code;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final code = Provider.of<LocaleController>(context).code;
    final previous = _code;
    _code = code;
    if (previous != null && previous != code) {
      WidgetsBinding.instance.addPostFrameCallback((_) => _reload());
    }
  }

  void _reload() {
    if (!mounted) return;
    context.read<CategoryService>().load();
    context.read<MarketingService>().load();
    if (context.read<AuthService>().isLoggedIn) {
      context.read<AppNotificationService>().load();
    }
  }

  @override
  Widget build(BuildContext context) => widget.child;
}

import 'package:flutter/foundation.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

/// Which side of the single BIMYON app is open: the client one (browse and
/// book professionals, real estate), the professional one (requests,
/// services, earnings, verification) or the real-estate agent one (listings,
/// visit requests, statistics). The professional and agent sides share the same
/// code (`lib/pro`) and differ by the space they work in.
enum AppMode { client, pro, agent }

/// Remembers the side the user picked at launch and lets either side hand the
/// user over to the other one (for example when the account that just signed in
/// belongs to the other side).
///
/// A plain singleton: both sides are separate widget trees that cannot reach
/// each other's providers, and this is the only state they share.
class AppModeController extends ChangeNotifier {
  AppModeController._();

  static final AppModeController instance = AppModeController._();

  static const String storageKey = 'app_mode';

  /// Role value the API returns for professionals.
  static const String proRole = 'tradesperson';

  /// Role value the API returns for real-estate agents.
  static const String agentRole = 'agent';

  final FlutterSecureStorage _storage = const FlutterSecureStorage();

  AppMode? _mode;
  bool _loaded = false;

  /// Null until the user has chosen a side.
  AppMode? get mode => _mode;

  /// False until [load] has finished.
  bool get isLoaded => _loaded;

  /// The side an account with [role] belongs to.
  static AppMode modeForRole(String role) => switch (role) {
    proRole => AppMode.pro,
    agentRole => AppMode.agent,
    _ => AppMode.client,
  };

  /// True while the professional/agent code runs in the agent space.
  bool get isAgent => _mode == AppMode.agent;

  /// Reads the saved choice. Never throws.
  Future<void> load() async {
    try {
      final saved = await _storage.read(key: storageKey);
      _mode = switch (saved) {
        'client' => AppMode.client,
        'pro' => AppMode.pro,
        'agent' => AppMode.agent,
        _ => null,
      };
    } catch (_) {
      _mode = null;
    }
    _loaded = true;
    notifyListeners();
  }

  bool _openRegister = false;

  /// True once, right after [choose] was called with `openRegister: true`:
  /// the side that just opened shows its sign-up screen instead of its start
  /// screen (used by the account-type tabs of the sign-up pages).
  bool takeRegisterIntent() {
    final value = _openRegister;
    _openRegister = false;
    return value;
  }

  /// Opens [mode] and remembers it. With [openRegister] the new side starts on
  /// its sign-up screen. Never throws.
  Future<void> choose(AppMode mode, {bool openRegister = false}) async {
    if (_mode == mode) return;
    _openRegister = openRegister;
    _mode = mode;
    notifyListeners();
    try {
      await _storage.write(key: storageKey, value: mode.name);
    } catch (_) {
      // Not remembered across launches; the current session still switched.
    }
  }

  /// Back to the "client, professional or agent?" screen.
  Future<void> forget() async {
    _mode = null;
    notifyListeners();
    try {
      await _storage.delete(key: storageKey);
    } catch (_) {}
  }
}

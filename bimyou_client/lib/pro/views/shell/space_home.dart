import 'package:flutter/widgets.dart';

import '../../../app/app_mode.dart';
import '../agent/agent_landing_view.dart';
import 'landing_view.dart';

/// First screen of the signed-in space: the agent shell when the app was opened
/// as a real-estate agent, the professional shell otherwise.
Widget spaceHome() => AppModeController.instance.isAgent
    ? const AgentLandingView()
    : const LandingView();

import 'strings/agent.dart';
import 'strings/auth.dart';
import 'strings/auth_flow.dart';
import 'strings/chat.dart';
import 'strings/common.dart';
import 'strings/dashboard.dart';
import 'strings/earnings.dart';
import 'strings/errors.dart';
import 'strings/missions.dart';
import 'strings/notifications.dart';
import 'strings/profile.dart';
import 'strings/properties.dart';
import 'strings/requests.dart';
import 'strings/services.dart';
import 'strings/status.dart';
import 'strings/validators.dart';
import 'strings/verification.dart';

/// Every translation of the app, merged from the per-area files in
/// `strings/`. Keys look like `area.screen.name`; every key defines `ar`,
/// `fr` and `en`.
final Map<String, Map<String, String>> strings = {
  ...commonStrings,
  ...agentStrings,
  ...authStrings,
  ...authFlowStrings,
  ...dashboardStrings,
  ...requestsStrings,
  ...earningsStrings,
  ...servicesStrings,
  ...missionsStrings,
  ...verificationStrings,
  ...profileStrings,
  ...propertiesStrings,
  ...notificationsStrings,
  ...chatStrings,
  ...errorsStrings,
  ...validatorsStrings,
  ...statusStrings,
};

import 'package:flutter/material.dart';

import '../helper/providers.dart';
import '../pro/helper/providers.dart' as pro;
import 'app_mode.dart';
import 'role_choice_view.dart';

/// Root of the single BIMYON app. Shows the onboarding and the "client, professional or agent?" screen
/// until a side is chosen, then the matching side. Each side is a complete app
/// of its own (own providers, theme and navigation); [AppModeController] swaps
/// them.
class BimyouRoot extends StatefulWidget {
  const BimyouRoot({super.key});

  @override
  State<BimyouRoot> createState() => _BimyouRootState();
}

class _BimyouRootState extends State<BimyouRoot> {
  final AppModeController _controller = AppModeController.instance;

  @override
  void initState() {
    super.initState();
    if (!_controller.isLoaded) _controller.load();
  }

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: _controller,
      builder: (context, _) {
        if (!_controller.isLoaded) {
          return const ColoredBox(color: Colors.white);
        }
        return switch (_controller.mode) {
          null => const RoleChoiceApp(key: ValueKey<String>('role')),
          AppMode.client => const BimyouClientApp(
            key: ValueKey<String>('client'),
          ),
          AppMode.pro => const pro.BimyouProApp(key: ValueKey<String>('pro')),
          // Same code as the professional side, working in the agent space.
          AppMode.agent => const pro.BimyouProApp(
            key: ValueKey<String>('agent'),
          ),
        };
      },
    );
  }
}

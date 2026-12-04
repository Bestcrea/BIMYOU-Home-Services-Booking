import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../../shared/reviews/reviews_view.dart';
import '../../../shared/shared_menu.dart';
import '../../../shared/shared_strings.dart';
import '../../../shared/ui/ui_kit.dart';
import '../../../shared/widgets/fee_info_card.dart';
import '../../data/network/session_events.dart';
import '../../l10n/l10n.dart';
import '../../services/auth_service.dart';
import '../../themes/agent_colors.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../../utils/components/language_switcher.dart';
import '../notifications/notifications_view.dart';
import '../profile/change_password_view.dart';
import '../profile/delete_account_dialog.dart';
import '../profile/sign_out.dart';
import 'agent_profile_view.dart';

/// Menu of the agent space: profile, security, language, notifications, then
/// the part shared by every space (switch space, push ON/OFF, help, WhatsApp
/// support, about, privacy, terms), sign-out and account deletion.
class AgentMenuView extends StatefulWidget {
  const AgentMenuView({super.key});

  @override
  State<AgentMenuView> createState() => _AgentMenuViewState();
}

class _AgentMenuViewState extends State<AgentMenuView> {
  bool _signingOut = false;

  void _push(Widget page) {
    Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => page));
  }

  Future<void> _signOut() {
    return confirmAndSignOut(
      context,
      onConfirmed: () {
        if (mounted) setState(() => _signingOut = true);
      },
    );
  }

  Future<void> _deleteAccount() async {
    final deleted = await showDialog<bool>(
      context: context,
      barrierDismissible: false,
      builder: (_) => const DeleteAccountDialog(),
    );
    if (deleted == true) SessionEvents.instance.notifyAccountDeleted();
  }

  @override
  Widget build(BuildContext context) {
    final user = context.watch<AuthService>().currentUser;
    final name = user?.name ?? '';
    final email = user?.email ?? user?.phone ?? '';

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(title: Text(st(context, 'agent.nav.menu'))),
      body: SafeArea(
        bottom: false,
        child: ListView(
          padding: EdgeInsets.only(
            bottom: 96 + MediaQuery.paddingOf(context).bottom,
          ),
          children: [
            Container(
              margin: const EdgeInsets.all(AppSpacing.page),
              padding: const EdgeInsets.all(AppSpacing.lg),
              decoration: BoxDecoration(
                gradient: AgentColors.gradient,
                borderRadius: BorderRadius.circular(AppRadius.card),
              ),
              child: Row(
                children: [
                  CircleAvatar(
                    radius: 28,
                    backgroundColor: Colors.white24,
                    backgroundImage: (user?.avatarUrl != null &&
                            user!.avatarUrl!.isNotEmpty)
                        ? NetworkImage(user.avatarUrl!)
                        : null,
                    child: (user?.avatarUrl == null || user!.avatarUrl!.isEmpty)
                        ? Text(
                            name.isEmpty ? '?' : name.substring(0, 1).toUpperCase(),
                            style: AppTheme.textStyle(
                              context,
                              color: Colors.white,
                              fontSize: 22,
                              fontWeight: FontWeight.w800,
                            ),
                          )
                        : null,
                  ),
                  const SizedBox(width: AppSpacing.md),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          name,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: AppTheme.textStyle(
                            context,
                            color: Colors.white,
                            fontSize: 18,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                        if (email.isNotEmpty)
                          Text(
                            email,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(color: Colors.white70),
                          ),
                        const SizedBox(height: 4),
                        Text(
                          st(context, 'spaces.agent'),
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 12,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            const Padding(
              padding: EdgeInsets.symmetric(horizontal: AppSpacing.page),
              child: FeeInfoCard(margin: EdgeInsets.zero),
            ),
            const SizedBox(height: AppSpacing.lg),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: AppSpacing.page),
              child: UiMenuGroup(
                children: [
                  UiMenuTile(
                    icon: Icons.manage_accounts_outlined,
                    label: st(context, 'agent.profile.title'),
                    onTap: () => _push(const AgentProfileView()),
                  ),
                  UiMenuTile(
                    icon: Icons.star_outline_rounded,
                    label: st(context, 'reviews.title'),
                    onTap: user == null
                        ? null
                        : () => _push(
                            ReviewsView(
                              userId: user.id,
                              agent: true,
                              accent: AgentColors.primary,
                              accentSoft: AgentColors.soft,
                            ),
                          ),
                  ),
                  UiMenuTile(
                    icon: Icons.notifications_none_rounded,
                    label: st(context, 'menu.notifications'),
                    onTap: () => _push(const NotificationsView()),
                  ),
                  UiMenuTile(
                    icon: Icons.lock_outline,
                    label: context.tr('profile.menu.changePassword'),
                    onTap: () => _push(const ChangePasswordView()),
                  ),
                  const LanguageSwitcher(compact: false),
                ],
              ),
            ),
            const SizedBox(height: AppSpacing.lg),
            const Padding(
              padding: EdgeInsets.symmetric(horizontal: AppSpacing.page),
              child: UiMenuGroup(
                children: [SharedMenuSection(showMessages: false)],
              ),
            ),
            const SizedBox(height: AppSpacing.lg),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: AppSpacing.page),
              child: UiMenuGroup(
                children: [
                  UiMenuTile(
                    icon: Icons.logout,
                    label: context.tr('profile.menu.signOut'),
                    color: AppColors.danger,
                    busy: _signingOut,
                    onTap: _signingOut ? null : _signOut,
                  ),
                  UiMenuTile(
                    icon: Icons.delete_forever_outlined,
                    label: context.tr('profile.menu.deleteAccount'),
                    color: AppColors.danger,
                    onTap: _signingOut ? null : _deleteAccount,
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

import 'dart:async';
import 'dart:io';

import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:provider/provider.dart';

import '../../data/network/session_events.dart';
import '../../helper/app_config.dart';
import '../../helper/auth_gate.dart';
import '../../helper/extension/context_extension.dart';
import '../../helper/external_links.dart';
import '../../l10n/l10n.dart';
import '../../services/auth_service.dart';
import '../../services/profile_service.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../../utils/components/language_switcher.dart';
import '../../utils/components/primary_button.dart';
import '../../utils/components/section_card.dart';
import '../../utils/components/user_avatar.dart';
import '../../helper/client_nav.dart';
import '../../shared/agents/agents_view.dart';
import '../../shared/shared_menu.dart';
import '../../shared/shared_strings.dart';
import '../../shared/widgets/build_stamp.dart';
import '../account/overview_view.dart';
import '../favorites/favorites_view.dart';
import 'change_password_view.dart';
import 'delete_account_dialog.dart';
import 'edit_address_view.dart';
import '../../shared/ui/ui_kit.dart';

class ProfileView extends StatefulWidget {
  const ProfileView({super.key});

  @override
  State<ProfileView> createState() => _ProfileViewState();
}

class _ProfileViewState extends State<ProfileView> {
  bool _signingOut = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      // A guest has no profile; the shell loads it when the user signs in.
      if (!context.read<AuthService>().isLoggedIn) return;
      final profile = context.read<ProfileService>();
      if (profile.profile == null) profile.load();
    });
  }

  void _snack(String message) {
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(message)));
  }

  /// Picks a photo from the gallery and uploads it as the profile picture.
  Future<void> _changePhoto() async {
    final auth = context.read<AuthService>();
    XFile? picked;
    try {
      picked = await ImagePicker().pickImage(
        source: ImageSource.gallery,
        imageQuality: 85,
        maxWidth: 1000,
      );
    } catch (_) {
      if (mounted) _snack(context.tr('profile.photo.pickerFailed'));
      return;
    }
    if (picked == null || !mounted) return;
    final ok = await auth.uploadAvatar(File(picked.path));
    if (!mounted) return;
    _snack(
      ok
          ? context.tr('profile.photo.saved')
          : (auth.avatarError ?? context.tr('profile.photo.failed')),
    );
  }

  Future<void> _removePhoto() async {
    final auth = context.read<AuthService>();
    final ok = await auth.removeAvatar();
    if (!mounted) return;
    _snack(
      ok
          ? context.tr('profile.photo.removed')
          : (auth.avatarError ?? context.tr('profile.photo.failed')),
    );
  }

  /// Opens the sign-in gate (or, with [register], the create-account screen).
  void _openGate({bool register = false}) {
    unawaited(
      AuthGate.require(
        context,
        reasonKey: 'auth.gate.account',
        startOnRegister: register,
      ),
    );
  }

  Future<void> _signOut() async {
    if (_signingOut) return;

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(dialogContext.tr('profile.signout.title')),
        content: Text(dialogContext.tr('profile.signout.message')),
        actions: [
          TextButton(
            onPressed: () => dialogContext.popOnce(false),
            child: Text(dialogContext.tr('common.cancel')),
          ),
          TextButton(
            onPressed: () => dialogContext.popOnce(true),
            child: Text(dialogContext.tr('profile.menu.sign_out')),
          ),
        ],
      ),
    );

    if (confirmed != true || !mounted) return;

    setState(() => _signingOut = true);
    try {
      await context.read<AuthService>().logout();
    } finally {
      // The app root rebuilds from scratch (no leftover data from this user)
      // and the splash opens Home as a guest. Always fire it, so a
      // failure while clearing local state can never leave the user stuck on
      // a half signed-out menu.
      SessionEvents.instance.notifySignedOut();
    }
  }

  Future<void> _deleteAccount() async {
    final deleted = await showDialog<bool>(
      context: context,
      barrierDismissible: false,
      builder: (_) => const DeleteAccountDialog(),
    );
    if (deleted == true) SessionEvents.instance.notifyAccountDeleted();
  }

  /// Privacy / terms / support rows (only the ones that are configured), with
  /// the spacing above them; empty when none is configured. Shared by the
  /// signed-in and the guest menu.
  List<Widget> _helpGroup(BuildContext context) {
    final termsUri = AppConfig.termsUri;
    final privacyUri = AppConfig.privacyPolicyUri;
    final supportUri = AppConfig.supportUri;
    if (termsUri == null && privacyUri == null && supportUri == null) {
      return const <Widget>[];
    }
    return [
      const SizedBox(height: AppSpacing.xl),
      _GroupLabel(context.tr('profile.group.help')),
      _MenuCard(
        children: [
          if (privacyUri != null)
            _MenuTile(
              icon: Icons.privacy_tip_outlined,
              label: context.tr('profile.menu.privacy'),
              onTap: () => openExternal(context, privacyUri),
            ),
          if (termsUri != null)
            _MenuTile(
              icon: Icons.description_outlined,
              label: context.tr('profile.menu.terms'),
              onTap: () => openExternal(context, termsUri),
            ),
          if (supportUri != null)
            _MenuTile(
              icon: Icons.support_agent_outlined,
              label: context.tr('profile.menu.support'),
              onTap: () => openExternal(context, supportUri),
            ),
        ],
      ),
    ];
  }

  /// Menu for a visitor without an account: sign in / create account, the
  /// language switcher and the help and legal links. No account rows (address,
  /// password, sign out, delete account) and no authenticated request.
  Widget _buildGuest(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.all(AppSpacing.page),
          children: [
            SectionCard(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Row(
                    children: [
                      Container(
                        height: 56,
                        width: 56,
                        decoration: const BoxDecoration(
                          color: AppColors.goldSoft,
                          shape: BoxShape.circle,
                        ),
                        child: const Icon(
                          Icons.person_outline,
                          size: 30,
                          color: AppColors.gold,
                        ),
                      ),
                      const SizedBox(width: AppSpacing.lg),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              context.tr('profile.guest.title'),
                              maxLines: 2,
                              overflow: TextOverflow.ellipsis,
                              style: AppTheme.textStyle(
                                context,
                                fontSize: 18,
                                fontWeight: FontWeight.w700,
                                color: AppColors.navy,
                              ),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              context.tr('profile.guest.subtitle'),
                              style: AppTheme.textStyle(
                                context,
                                fontSize: 14,
                                color: AppColors.textSecondary,
                                height: 1.35,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: AppSpacing.lg),
                  PrimaryButton(
                    label: context.tr('auth.login.submit'),
                    onPressed: _openGate,
                  ),
                  const SizedBox(height: AppSpacing.md),
                  PrimaryButton(
                    label: context.tr('auth.login.create_account'),
                    outlined: true,
                    onPressed: () => _openGate(register: true),
                  ),
                ],
              ),
            ),
            const SizedBox(height: AppSpacing.xl),
            _GroupLabel(context.tr('profile.group.preferences')),
            _MenuCard(
              children: [
                _MenuTile(
                  icon: Icons.language,
                  label: context.tr('common.language'),
                  subtitle: L10n.nativeName(context.languageCode),
                  onTap: () => showLanguageSheet(context),
                ),
              ],
            ),
            ..._helpGroup(context),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final auth = context.watch<AuthService>();
    if (!auth.isLoggedIn) return _buildGuest(context);

    final user = auth.currentUser;
    final defaultAddress = context
        .watch<ProfileService>()
        .profile
        ?.defaultAddress;
    final contact = user?.email ?? user?.phone ?? '';

    return Scaffold(
      backgroundColor: AppColors.background,
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.all(AppSpacing.page),
          children: [
            SectionCard(
              child: Row(
                children: [
                  GestureDetector(
                    onTap: auth.isSavingAvatar ? null : _changePhoto,
                    onLongPress:
                        (user?.avatarUrl ?? '').isEmpty || auth.isSavingAvatar
                        ? null
                        : _removePhoto,
                    child: Stack(
                      clipBehavior: Clip.none,
                      children: [
                        UserAvatar(
                          name: user?.name,
                          radius: 32,
                          imageUrl: user?.avatarUrl,
                        ),
                        PositionedDirectional(
                          bottom: -2,
                          end: -2,
                          child: Container(
                            padding: const EdgeInsets.all(5),
                            decoration: const BoxDecoration(
                              color: AppColors.primary,
                              shape: BoxShape.circle,
                            ),
                            child: auth.isSavingAvatar
                                ? const SizedBox(
                                    height: 12,
                                    width: 12,
                                    child: CircularProgressIndicator(
                                      strokeWidth: 2,
                                      color: AppColors.white,
                                    ),
                                  )
                                : const Icon(
                                    Icons.photo_camera_outlined,
                                    size: 12,
                                    color: AppColors.white,
                                  ),
                          ),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(width: AppSpacing.lg),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          user?.name ?? '',
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: AppTheme.textStyle(
                            context,
                            fontSize: 18,
                            fontWeight: FontWeight.w700,
                            color: AppColors.navy,
                          ),
                        ),
                        if (contact.isNotEmpty)
                          Padding(
                            padding: const EdgeInsets.only(top: 2),
                            child: Text(
                              contact,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              textDirection: TextDirection.ltr,
                              textAlign: TextAlign.start,
                              style: AppTheme.textStyle(
                                context,
                                fontSize: 14,
                                color: AppColors.textSecondary,
                              ),
                            ),
                          ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: AppSpacing.xl),
            _GroupLabel(context.tr('profile.group.account')),
            _MenuCard(
              children: [
                _MenuTile(
                  icon: Icons.dashboard_outlined,
                  label: context.tr('acct.title'),
                  onTap: () =>
                      context.toPage<void>(const AccountOverviewView()),
                ),
                _MenuTile(
                  icon: Icons.favorite_border,
                  label: context.tr('fav.title'),
                  onTap: () => context.toPage<void>(const FavoritesView()),
                ),
                _MenuTile(
                  icon: Icons.apartment_outlined,
                  label: st(context, 'agents.title'),
                  onTap: () => context.toPage<void>(AgentsView(nav: clientNav)),
                ),
                _MenuTile(
                  icon: Icons.location_on_outlined,
                  label: context.tr('profile.menu.address'),
                  subtitle:
                      (defaultAddress == null || defaultAddress.trim().isEmpty)
                      ? context.tr('profile.menu.address.empty')
                      : defaultAddress.trim(),
                  onTap: () => context.toPage<void>(const EditAddressView()),
                ),
                _MenuTile(
                  icon: Icons.lock_outline,
                  label: context.tr('profile.menu.password'),
                  onTap: () => context.toPage<void>(const ChangePasswordView()),
                ),
                _MenuTile(
                  icon: Icons.language,
                  label: context.tr('common.language'),
                  subtitle: L10n.nativeName(context.languageCode),
                  onTap: () => showLanguageSheet(context),
                ),
              ],
            ),
            const SizedBox(height: AppSpacing.xl),
            _GroupLabel(context.tr('profile.group.help')),
            const _MenuCard(children: [SharedMenuSection()]),
            const SizedBox(height: AppSpacing.xl),
            _MenuCard(
              children: [
                _MenuTile(
                  icon: Icons.logout,
                  label: context.tr('profile.menu.sign_out'),
                  onTap: _signingOut ? null : _signOut,
                ),
                _MenuTile(
                  icon: Icons.delete_forever_outlined,
                  label: context.tr('profile.menu.delete'),
                  color: AppColors.danger,
                  onTap: _deleteAccount,
                ),
              ],
            ),
            const BuildStamp(),
          ],
        ),
      ),
    );
  }
}

/// Small caption above a group of menu rows.
class _GroupLabel extends StatelessWidget {
  const _GroupLabel(this.text);

  final String text;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsetsDirectional.only(
        start: AppSpacing.xs,
        bottom: AppSpacing.sm,
      ),
      child: Text(
        text,
        style: AppTheme.textStyle(
          context,
          fontSize: 13,
          fontWeight: FontWeight.w700,
          color: AppColors.textSecondary,
        ),
      ),
    );
  }
}

/// Groups menu rows in one [SectionCard] with hairline dividers between them.
class _MenuCard extends StatelessWidget {
  const _MenuCard({required this.children});

  final List<Widget> children;

  @override
  Widget build(BuildContext context) {
    return SectionCard(
      padding: EdgeInsets.zero,
      child: Column(
        children: [
          for (var i = 0; i < children.length; i++) ...[
            if (i > 0)
              const Divider(
                indent: AppSpacing.lg + 40 + AppSpacing.md,
                endIndent: AppSpacing.lg,
              ),
            children[i],
          ],
        ],
      ),
    );
  }
}

class _MenuTile extends StatelessWidget {
  const _MenuTile({
    required this.icon,
    required this.label,
    required this.onTap,
    this.subtitle,
    this.color,
  });

  final IconData icon;
  final String label;
  final String? subtitle;
  final VoidCallback? onTap;

  /// Overrides the icon and label colour (danger for "Delete account").
  final Color? color;

  @override
  Widget build(BuildContext context) => UiMenuTile(
        icon: icon,
        label: label,
        subtitle: subtitle,
        onTap: onTap,
        color: color,
      );
}

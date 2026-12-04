import 'dart:io';

import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:provider/provider.dart';

import '../../data/network/session_events.dart';
import '../../../shared/reviews/reviews_view.dart';
import '../../../shared/shared_menu.dart';
import '../../../shared/shared_strings.dart';
import '../../../shared/widgets/build_stamp.dart';
import '../../l10n/l10n.dart';
import '../../services/auth_service.dart';
import '../../services/profile_service.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../utils/components/app_snack.dart';
import '../../utils/components/initials_avatar.dart';
import '../../utils/components/language_switcher.dart';
import '../../utils/components/section_card.dart';
import '../../utils/components/section_title.dart';
import '../portfolio/portfolio_view.dart';
import '../properties/my_properties_view.dart';
import '../properties/property_inquiries_view.dart';
import '../services/my_services_view.dart';
import 'change_password_view.dart';
import 'delete_account_dialog.dart';
import 'edit_profile_view.dart';
import 'sign_out.dart';
import '../../../shared/ui/ui_kit.dart';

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
      final profile = context.read<ProfileService>();
      if (profile.profile == null) profile.load();
    });
  }

  Future<void> _signOut() {
    return confirmAndSignOut(
      context,
      onConfirmed: () {
        if (mounted) setState(() => _signingOut = true);
      },
    );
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
      if (!mounted) return;
      showAppSnackBar(context, context.tr('profile.photo.pickerFailed'));
      return;
    }
    if (picked == null || !mounted) return;
    final ok = await auth.uploadAvatar(File(picked.path));
    if (!mounted) return;
    showAppSnackBar(
      context,
      ok
          ? context.tr('profile.photo.saved')
          : (auth.avatarError ?? context.tr('profile.photo.failed')),
    );
  }

  Future<void> _removePhoto() async {
    final auth = context.read<AuthService>();
    final ok = await auth.removeAvatar();
    if (!mounted) return;
    showAppSnackBar(
      context,
      ok
          ? context.tr('profile.photo.removed')
          : (auth.avatarError ?? context.tr('profile.photo.failed')),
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
    final auth = context.watch<AuthService>();
    final user = auth.currentUser;
    // The freshest copy of the profile (rating, jobs) when it has been loaded.
    final profile =
        context.watch<ProfileService>().profile ?? user?.tradespersonProfile;
    final name = user?.name ?? '';

    final String ratingText;
    if (profile == null) {
      ratingText = '';
    } else if (profile.jobsCompleted == 0 && profile.ratingAvg == 0) {
      ratingText = context.tr('profile.rating.none');
    } else {
      ratingText = context.tr('profile.rating.summary', {
        'rating': profile.ratingAvg.toStringAsFixed(1),
        'n': profile.jobsCompleted,
      });
    }

    return ListView(
      padding: const EdgeInsets.all(AppSpacing.page),
      children: [
        SectionCard(
          child: Row(
            children: [
              GestureDetector(
                onTap: auth.isSavingAvatar ? null : _changePhoto,
                onLongPress: (user?.avatarUrl ?? '').isEmpty || auth.isSavingAvatar
                    ? null
                    : _removePhoto,
                child: Stack(
                  clipBehavior: Clip.none,
                  children: [
                    InitialsAvatar(
                      name: name,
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
                      name,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 18,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    if ((user?.email ?? user?.phone ?? '').isNotEmpty)
                      Align(
                        alignment: AlignmentDirectional.centerStart,
                        child: Text(
                          user?.email ?? user?.phone ?? '',
                          // Email and phone numbers always read left-to-right.
                          textDirection: TextDirection.ltr,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                            color: AppColors.textSecondary,
                          ),
                        ),
                      ),
                    if (ratingText.isNotEmpty) ...[
                      const SizedBox(height: AppSpacing.sm),
                      Row(
                        children: [
                          const Icon(
                            Icons.star_rounded,
                            size: 16,
                            color: AppColors.gold,
                          ),
                          const SizedBox(width: AppSpacing.xs),
                          Flexible(
                            child: Text(
                              ratingText,
                              maxLines: 2,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                fontSize: 12,
                                color: AppColors.textSecondary,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ],
                  ],
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: AppSpacing.xl),
        _GroupTitle(context.tr('profile.group.account')),
        _MenuGroup(
          children: [
            _MenuTile(
              icon: Icons.person_outline,
              label: context.tr('profile.menu.editProfile'),
              onTap: () => Navigator.of(context).push(
                MaterialPageRoute<void>(
                  builder: (_) => const EditProfileView(),
                ),
              ),
            ),
            _MenuTile(
              icon: Icons.build_outlined,
              label: context.tr('profile.menu.services'),
              onTap: () => Navigator.of(context).push(
                MaterialPageRoute<void>(builder: (_) => const MyServicesView()),
              ),
            ),
            _MenuTile(
              icon: Icons.photo_library_outlined,
              label: context.tr('profile.menu.portfolio'),
              onTap: () => Navigator.of(context).push(
                MaterialPageRoute<void>(builder: (_) => const PortfolioView()),
              ),
            ),
            _MenuTile(
              icon: Icons.star_outline_rounded,
              label: st(context, 'reviews.title'),
              onTap: () {
                final id = context.read<AuthService>().currentUser?.id;
                if (id == null) return;
                Navigator.of(context).push(
                  MaterialPageRoute<void>(
                    builder: (_) => ReviewsView(userId: id, agent: false),
                  ),
                );
              },
            ),
            _MenuTile(
              icon: Icons.real_estate_agent_outlined,
              label: context.tr('properties.menu.listings'),
              onTap: () => Navigator.of(context).push(
                MaterialPageRoute<void>(
                  builder: (_) => const MyPropertiesView(),
                ),
              ),
            ),
            _MenuTile(
              icon: Icons.mark_email_unread_outlined,
              label: context.tr('properties.menu.inquiries'),
              onTap: () => Navigator.of(context).push(
                MaterialPageRoute<void>(
                  builder: (_) => const PropertyInquiriesView(),
                ),
              ),
            ),
            const LanguageSwitcher(compact: false),
            _MenuTile(
              icon: Icons.lock_outline,
              label: context.tr('profile.menu.changePassword'),
              onTap: () => Navigator.of(context).push(
                MaterialPageRoute<void>(
                  builder: (_) => const ChangePasswordView(),
                ),
              ),
            ),
          ],
        ),
        const SizedBox(height: AppSpacing.lg),
        _GroupTitle(context.tr('profile.group.help')),
        const _MenuGroup(children: [SharedMenuSection()]),
        const SizedBox(height: AppSpacing.lg),
        _MenuGroup(
          children: [
            _MenuTile(
              icon: Icons.logout,
              label: context.tr('profile.menu.signOut'),
              color: AppColors.danger,
              busy: _signingOut,
              onTap: _signingOut ? null : _signOut,
            ),
            _MenuTile(
              icon: Icons.delete_forever_outlined,
              label: context.tr('profile.menu.deleteAccount'),
              color: AppColors.danger,
              onTap: _signingOut ? null : _deleteAccount,
            ),
          ],
        ),
        const BuildStamp(),
      ],
    );
  }
}

/// Small heading above a group of menu rows.
class _GroupTitle extends StatelessWidget {
  const _GroupTitle(this.text);

  final String text;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsetsDirectional.only(
        start: AppSpacing.xs,
        bottom: AppSpacing.sm,
      ),
      child: SectionTitle(text),
    );
  }
}

/// A rounded card holding menu rows separated by hairlines.
class _MenuGroup extends StatelessWidget {
  const _MenuGroup({required this.children});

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
                height: 1,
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
    this.color,
    this.busy = false,
  });

  final IconData icon;
  final String label;
  final VoidCallback? onTap;
  final Color? color;
  final bool busy;

  @override
  Widget build(BuildContext context) => UiMenuTile(
        icon: icon,
        label: label,
        onTap: onTap,
        color: color,
        busy: busy,
      );
}

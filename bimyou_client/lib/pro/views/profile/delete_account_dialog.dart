import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../l10n/l10n.dart';
import '../../services/auth_service.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../utils/components/app_text_field.dart';

/// Confirms with the account password, then deletes the account on the server.
/// Pops `true` once the account is gone.
class DeleteAccountDialog extends StatefulWidget {
  const DeleteAccountDialog({super.key});

  @override
  State<DeleteAccountDialog> createState() => _DeleteAccountDialogState();
}

class _DeleteAccountDialogState extends State<DeleteAccountDialog> {
  final _password = TextEditingController();
  bool _busy = false;
  String? _error;

  @override
  void dispose() {
    _password.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_busy) return;
    if (_password.text.isEmpty) {
      setState(() => _error = context.tr('profile.delete.passwordRequired'));
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });

    final auth = context.read<AuthService>();
    final ok = await auth.deleteAccount(_password.text);
    if (!mounted) return;

    if (ok) {
      Navigator.of(context).pop(true);
    } else {
      setState(() {
        _busy = false;
        _error = auth.error ?? context.tr('profile.delete.failed');
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    // The request cannot be cancelled once sent: closing the dialog now would
    // leave a deleted account that the app still thinks is signed in.
    return PopScope(
      canPop: !_busy,
      child: AlertDialog(
        backgroundColor: AppColors.white,
        surfaceTintColor: Colors.transparent,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(AppRadius.card),
        ),
        icon: Container(
          width: 64,
          height: 64,
          decoration: const BoxDecoration(
            color: AppColors.dangerSoft,
            shape: BoxShape.circle,
          ),
          child: const Icon(
            Icons.warning_amber_rounded,
            color: AppColors.danger,
            size: 34,
          ),
        ),
        title: Text(
          context.tr('profile.delete.title'),
          textAlign: TextAlign.center,
        ),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(context.tr('profile.delete.message')),
              const SizedBox(height: AppSpacing.lg),
              AppTextField(
                label: context.tr('profile.delete.password'),
                controller: _password,
                obscureText: true,
                enabled: !_busy,
                autofillHints: const [AutofillHints.password],
                textInputAction: TextInputAction.done,
                onFieldSubmitted: (_) => _submit(),
              ),
              if (_error != null) ...[
                const SizedBox(height: AppSpacing.sm),
                Text(_error!, style: const TextStyle(color: AppColors.danger)),
              ],
            ],
          ),
        ),
        actions: [
          TextButton(
            onPressed: _busy ? null : () => Navigator.of(context).pop(false),
            child: Text(context.tr('common.cancel')),
          ),
          FilledButton(
            style: FilledButton.styleFrom(
              backgroundColor: AppColors.danger,
              foregroundColor: AppColors.white,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(AppRadius.pill),
              ),
            ),
            onPressed: _busy ? null : _submit,
            child: _busy
                ? const SizedBox(
                    height: 18,
                    width: 18,
                    child: CircularProgressIndicator(
                      strokeWidth: 2,
                      color: AppColors.white,
                    ),
                  )
                : Text(context.tr('profile.menu.deleteAccount')),
          ),
        ],
      ),
    );
  }
}

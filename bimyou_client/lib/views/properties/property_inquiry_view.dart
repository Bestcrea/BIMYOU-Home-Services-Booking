import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../l10n/l10n.dart';
import '../../services/auth_token_service.dart';
import '../../services/property_service.dart';
import '../../shared/ui/ui_kit.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../../utils/components/app_text_field.dart';
import '../../utils/components/primary_button.dart';

/// Message or visit request to the advertiser of a listing. No account is
/// needed: a guest leaves a name and an email or phone number; for a signed-in
/// user empty fields are filled in by the backend from the account.
class PropertyInquiryView extends StatefulWidget {
  const PropertyInquiryView({
    super.key,
    required this.propertyId,
    required this.propertyTitle,
    this.initialType = 'message',
  });

  final int propertyId;
  final String propertyTitle;

  /// `message` or `visit`.
  final String initialType;

  @override
  State<PropertyInquiryView> createState() => _PropertyInquiryViewState();
}

class _PropertyInquiryViewState extends State<PropertyInquiryView> {
  static final RegExp _email = RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$');
  static final RegExp _phone = RegExp(r'^[0-9+().\-\s]{6,40}$');

  final _formKey = GlobalKey<FormState>();
  final _name = TextEditingController();
  final _emailController = TextEditingController();
  final _phoneController = TextEditingController();
  final _message = TextEditingController();

  late String _type;
  DateTime? _preferredAt;
  late final bool _signedIn;

  bool get _isVisit => _type == 'visit';

  @override
  void initState() {
    super.initState();
    _type = widget.initialType == 'visit' ? 'visit' : 'message';
    _signedIn = context.read<AuthTokenService>().isLoggedIn;
  }

  @override
  void dispose() {
    _name.dispose();
    _emailController.dispose();
    _phoneController.dispose();
    _message.dispose();
    super.dispose();
  }

  void _showMessage(String message) {
    ScaffoldMessenger.of(
      context,
    ).showSnackBar(SnackBar(content: Text(message)));
  }

  Future<void> _pickDate() async {
    final now = DateTime.now();
    final current = _preferredAt ?? now.add(const Duration(days: 1));
    final date = await showDatePicker(
      context: context,
      initialDate: current.isBefore(now) ? now : current,
      firstDate: now,
      lastDate: now.add(const Duration(days: 180)),
    );
    if (date == null || !mounted) return;
    setState(() {
      _preferredAt = DateTime(
        date.year,
        date.month,
        date.day,
        current.hour,
        current.minute,
      );
    });
  }

  Future<void> _pickTime() async {
    final current = _preferredAt ?? DateTime.now().add(const Duration(days: 1));
    final time = await showTimePicker(
      context: context,
      initialTime: TimeOfDay.fromDateTime(current),
    );
    if (time == null || !mounted) return;
    setState(() {
      _preferredAt = DateTime(
        current.year,
        current.month,
        current.day,
        time.hour,
        time.minute,
      );
    });
  }

  Future<void> _submit() async {
    final service = context.read<PropertyService>();
    if (service.isSending) return;
    if (!(_formKey.currentState?.validate() ?? false)) return;

    final email = _emailController.text.trim();
    final phone = _phoneController.text.trim();
    if (!_signedIn && email.isEmpty && phone.isEmpty) {
      _showMessage(context.tr('properties.inquiry.contact_required'));
      return;
    }

    final preferred = _preferredAt;
    if (_isVisit) {
      if (preferred == null) {
        _showMessage(context.tr('properties.inquiry.visit_required'));
        return;
      }
      if (!preferred.isAfter(DateTime.now())) {
        _showMessage(context.tr('properties.inquiry.visit_future'));
        return;
      }
    }

    final messenger = ScaffoldMessenger.of(context);
    final navigator = Navigator.of(context);
    final sentText = context.tr('properties.inquiry.sent');

    final ok = await service.sendInquiry(
      widget.propertyId,
      type: _type,
      message: _message.text.trim(),
      name: _name.text.trim(),
      email: email,
      phone: phone,
      preferredAt: _isVisit ? preferred : null,
    );
    if (!mounted) return;

    if (ok) {
      messenger.showSnackBar(SnackBar(content: Text(sentText)));
      navigator.pop();
    } else if (service.sendError != null) {
      _showMessage(service.sendError!);
    }
  }

  @override
  Widget build(BuildContext context) {
    final sending = context.watch<PropertyService>().isSending;
    final materialL10n = MaterialLocalizations.of(context);
    final preferred = _preferredAt;

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        title: Text(
          context.tr(
            _isVisit
                ? 'properties.inquiry.title_visit'
                : 'properties.inquiry.title_message',
          ),
        ),
      ),
      body: SafeArea(
        child: Form(
          key: _formKey,
          child: ListView(
            keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
            padding: const EdgeInsets.all(AppSpacing.page),
            children: [
              UiCard(
                shadow: true,
                padding: const EdgeInsets.all(AppSpacing.md),
                child: Row(
                  children: [
                    const UiIconBadge(icon: Icons.home_work_outlined, size: 44),
                    const SizedBox(width: AppSpacing.md),
                    Expanded(
                      child: Text(
                        context.tr('properties.inquiry.about', {
                          'title': widget.propertyTitle,
                        }),
                        maxLines: 3,
                        overflow: TextOverflow.ellipsis,
                        style: AppTheme.textStyle(
                          context,
                          fontSize: 15,
                          fontWeight: FontWeight.w700,
                          color: AppColors.navy,
                          height: 1.3,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: AppSpacing.lg),
              UiFormSection(
                number: 1,
                title: context.tr('properties.inquiry.type'),
                child: Wrap(
                  spacing: AppSpacing.sm,
                  runSpacing: AppSpacing.sm,
                  children: [
                    UiChoicePill(
                      label: context.tr('properties.inquiry.type_message'),
                      icon: Icons.chat_bubble_outline,
                      selected: !_isVisit,
                      onTap: sending
                          ? null
                          : () => setState(() => _type = 'message'),
                    ),
                    UiChoicePill(
                      label: context.tr('properties.inquiry.type_visit'),
                      icon: Icons.event_available_outlined,
                      selected: _isVisit,
                      onTap: sending
                          ? null
                          : () => setState(() => _type = 'visit'),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: AppSpacing.lg),
              UiFormSection(
                number: 2,
                title: context.tr('properties.inquiry.contact'),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    AppTextField(
                      label: context.tr('properties.inquiry.name'),
                      controller: _name,
                      prefixIcon: Icons.person_outline,
                      textCapitalization: TextCapitalization.words,
                      textInputAction: TextInputAction.next,
                      autofillHints: const [AutofillHints.name],
                      enabled: !sending,
                      validator: (value) {
                        if (_signedIn) return null;
                        return (value ?? '').trim().isEmpty
                            ? L10n.tr('validators.name_required')
                            : null;
                      },
                    ),
                    const SizedBox(height: AppSpacing.md),
                    AppTextField(
                      label: context.tr('properties.inquiry.email'),
                      controller: _emailController,
                      prefixIcon: Icons.mail_outline,
                      keyboardType: TextInputType.emailAddress,
                      textInputAction: TextInputAction.next,
                      autofillHints: const [AutofillHints.email],
                      forceLtr: true,
                      enabled: !sending,
                      validator: (value) {
                        final text = (value ?? '').trim();
                        if (text.isEmpty) return null;
                        return _email.hasMatch(text)
                            ? null
                            : L10n.tr('validators.email_invalid');
                      },
                    ),
                    const SizedBox(height: AppSpacing.md),
                    AppTextField(
                      label: context.tr('properties.inquiry.phone'),
                      controller: _phoneController,
                      prefixIcon: Icons.phone_outlined,
                      keyboardType: TextInputType.phone,
                      textInputAction: TextInputAction.next,
                      autofillHints: const [AutofillHints.telephoneNumber],
                      forceLtr: true,
                      enabled: !sending,
                      helperText: context.tr(
                        _signedIn
                            ? 'properties.inquiry.signed_in_hint'
                            : 'properties.inquiry.contact_hint',
                      ),
                      validator: (value) {
                        final text = (value ?? '').trim();
                        if (text.isEmpty) return null;
                        return _phone.hasMatch(text)
                            ? null
                            : L10n.tr('validators.phone_invalid');
                      },
                    ),
                  ],
                ),
              ),
              if (_isVisit) ...[
                const SizedBox(height: AppSpacing.lg),
                UiFormSection(
                  number: 3,
                  title: context.tr('properties.inquiry.preferred_at'),
                  child: Row(
                    children: [
                      Expanded(
                        child: PrimaryButton(
                          label: preferred == null
                              ? context.tr('properties.inquiry.pick_date')
                              : materialL10n.formatMediumDate(preferred),
                          icon: Icons.calendar_today_outlined,
                          outlined: true,
                          onPressed: sending ? null : _pickDate,
                        ),
                      ),
                      const SizedBox(width: AppSpacing.md),
                      Expanded(
                        child: PrimaryButton(
                          label: preferred == null
                              ? context.tr('properties.inquiry.pick_time')
                              : materialL10n.formatTimeOfDay(
                                  TimeOfDay.fromDateTime(preferred),
                                ),
                          icon: Icons.schedule,
                          outlined: true,
                          onPressed: sending ? null : _pickTime,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
              const SizedBox(height: AppSpacing.lg),
              UiFormSection(
                number: _isVisit ? 4 : 3,
                title: context.tr('properties.inquiry.message'),
                child: AppTextField(
                  label: context.tr('properties.inquiry.message'),
                  hintText: context.tr('properties.inquiry.message_hint'),
                  controller: _message,
                  minLines: 4,
                  maxLines: 8,
                  keyboardType: TextInputType.multiline,
                  textCapitalization: TextCapitalization.sentences,
                  enabled: !sending,
                  validator: (value) {
                    return (value ?? '').trim().length < 10
                        ? L10n.tr('properties.inquiry.message_short')
                        : null;
                  },
                ),
              ),
              const SizedBox(height: AppSpacing.xl),
              PrimaryButton(
                label: context.tr('properties.inquiry.send'),
                icon: Icons.send_outlined,
                isLoading: sending,
                onPressed: _submit,
              ),
            ],
          ),
        ),
      ),
    );
  }
}

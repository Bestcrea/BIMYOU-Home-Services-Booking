import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:geolocator/geolocator.dart';

import '../../../shared/shared_api.dart';
import '../../../shared/shared_strings.dart';
import '../../../shared/ui/ui_kit.dart';
import '../../themes/agent_colors.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';

/// The agent's own profile: agency, WhatsApp, licence, address, city, years of
/// experience, presentation, and the GPS position shown on the map of their
/// listings. Reads and writes `agent/profile`.
class AgentProfileView extends StatefulWidget {
  const AgentProfileView({super.key});

  @override
  State<AgentProfileView> createState() => _AgentProfileViewState();
}

class _AgentProfileViewState extends State<AgentProfileView> {
  final _formKey = GlobalKey<FormState>();
  final _agency = TextEditingController();
  final _whatsapp = TextEditingController();
  final _license = TextEditingController();
  final _address = TextEditingController();
  final _city = TextEditingController();
  final _years = TextEditingController();
  final _bio = TextEditingController();

  double? _lat;
  double? _lng;
  String _verification = '';
  bool _loading = true;
  bool _saving = false;
  bool _locating = false;
  String? _error;

  String get _lang => Localizations.localeOf(context).languageCode;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  @override
  void dispose() {
    _agency.dispose();
    _whatsapp.dispose();
    _license.dispose();
    _address.dispose();
    _city.dispose();
    _years.dispose();
    _bio.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final body = await SharedApi.get('agent/profile', lang: _lang);
      final data = body['data'];
      if (data is! Map<String, dynamic>) throw SharedApiException('error');
      if (!mounted) return;
      setState(() {
        _agency.text = data['agency_name'] as String? ?? '';
        _whatsapp.text = data['whatsapp'] as String? ?? '';
        _license.text = data['license_number'] as String? ?? '';
        _address.text = data['address'] as String? ?? '';
        _city.text = data['city'] as String? ?? '';
        final years = data['years_experience'];
        _years.text = years is num ? '${years.toInt()}' : '';
        _bio.text = data['bio'] as String? ?? '';
        final lat = data['lat'];
        final lng = data['lng'];
        _lat = lat is num ? lat.toDouble() : null;
        _lng = lng is num ? lng.toDouble() : null;
        _verification = data['verification_status'] as String? ?? '';
        _loading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _error = stError(context, e);
      });
    }
  }

  void _toast(String text) {
    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(text)));
  }

  Future<void> _useCurrentLocation() async {
    if (_locating) return;
    setState(() => _locating = true);
    try {
      var permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        permission = await Geolocator.requestPermission();
      }
      if (permission == LocationPermission.denied ||
          permission == LocationPermission.deniedForever) {
        if (mounted) _toast(st(context, 'agent.profile.locationDenied'));
        return;
      }
      final position = await Geolocator.getCurrentPosition().timeout(
        const Duration(seconds: 20),
      );
      if (!mounted) return;
      setState(() {
        _lat = position.latitude;
        _lng = position.longitude;
      });
    } catch (_) {
      if (mounted) _toast(st(context, 'agent.profile.locationFailed'));
    } finally {
      if (mounted) setState(() => _locating = false);
    }
  }

  Future<void> _save() async {
    if (_saving) return;
    if (!(_formKey.currentState?.validate() ?? false)) return;
    setState(() => _saving = true);
    try {
      await SharedApi.put(
        'agent/profile',
        lang: _lang,
        body: <String, dynamic>{
          'agency_name': _agency.text.trim(),
          'whatsapp': _whatsapp.text.trim(),
          'license_number': _license.text.trim(),
          'address': _address.text.trim(),
          'city': _city.text.trim(),
          'years_experience': int.tryParse(_years.text.trim()),
          'bio': _bio.text.trim(),
          'lat': _lat,
          'lng': _lng,
        },
      );
      if (!mounted) return;
      setState(() => _saving = false);
      _toast(st(context, 'agent.profile.saved'));
      Navigator.of(context).maybePop();
    } catch (e) {
      if (!mounted) return;
      setState(() => _saving = false);
      _toast(stError(context, e));
    }
  }

  String? _required(String? value) =>
      (value ?? '').trim().isEmpty ? st(context, 'spaces.required') : null;

  InputDecoration _decoration(String key, {IconData? icon}) => InputDecoration(
    labelText: st(context, key),
    prefixIcon: icon == null ? null : Icon(icon),
    filled: true,
    fillColor: AppColors.background,
    border: OutlineInputBorder(
      borderRadius: BorderRadius.circular(AppRadius.control),
      borderSide: const BorderSide(color: AppColors.border),
    ),
    enabledBorder: OutlineInputBorder(
      borderRadius: BorderRadius.circular(AppRadius.control),
      borderSide: const BorderSide(color: AppColors.border),
    ),
    focusedBorder: OutlineInputBorder(
      borderRadius: BorderRadius.circular(AppRadius.control),
      borderSide: const BorderSide(color: AgentColors.primary, width: 1.5),
    ),
  );

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(title: Text(st(context, 'agent.profile.title'))),
      body: SafeArea(
        child: _loading
            ? const Center(child: CircularProgressIndicator())
            : _error != null
            ? Center(
                child: Padding(
                  padding: const EdgeInsets.all(AppSpacing.xl),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(_error!, textAlign: TextAlign.center),
                      const SizedBox(height: AppSpacing.md),
                      FilledButton(
                        onPressed: _load,
                        child: Text(st(context, 'shared.retry')),
                      ),
                    ],
                  ),
                ),
              )
            : Form(
                key: _formKey,
                child: ListView(
                  padding: const EdgeInsets.all(AppSpacing.page),
                  children: [
                    if (_verification.isNotEmpty)
                      Padding(
                        padding: const EdgeInsets.only(bottom: AppSpacing.lg),
                        child: Align(
                          alignment: AlignmentDirectional.centerStart,
                          child: Chip(
                            avatar: const Icon(
                              Icons.verified_outlined,
                              size: 18,
                              color: AgentColors.primary,
                            ),
                            label: Text(
                              st(context, 'agent.profile.verification.$_verification'),
                            ),
                            backgroundColor: AgentColors.soft,
                            side: BorderSide.none,
                          ),
                        ),
                      ),
                    UiFormSection(
                      number: 1,
                      title: st(context, 'agent.profile.sec.agency'),
                      child: Column(
                        children: [
                          TextFormField(
                            controller: _agency,
                            decoration: _decoration('agent.profile.agency', icon: Icons.apartment_outlined),
                          ),
                          const SizedBox(height: AppSpacing.lg),
                          TextFormField(
                            controller: _license,
                            decoration: _decoration('agent.profile.license', icon: Icons.badge_outlined),
                          ),
                          const SizedBox(height: AppSpacing.lg),
                          TextFormField(
                            controller: _years,
                            keyboardType: TextInputType.number,
                            inputFormatters: [FilteringTextInputFormatter.digitsOnly],
                            decoration: _decoration('agent.profile.years', icon: Icons.workspace_premium_outlined),
                          ),
                          const SizedBox(height: AppSpacing.lg),
                          TextFormField(
                            controller: _bio,
                            minLines: 3,
                            maxLines: 6,
                            maxLength: 2000,
                            decoration: _decoration('agent.profile.bio', icon: Icons.notes_outlined),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: AppSpacing.lg),
                    UiFormSection(
                      number: 2,
                      title: st(context, 'agent.profile.sec.contact'),
                      child: Column(
                        children: [
                          TextFormField(
                            controller: _whatsapp,
                            keyboardType: TextInputType.phone,
                            textDirection: TextDirection.ltr,
                            decoration: _decoration('agent.profile.whatsapp', icon: Icons.chat_outlined),
                          ),
                          const SizedBox(height: AppSpacing.lg),
                          TextFormField(
                            controller: _address,
                            decoration: _decoration('spaces.field.address', icon: Icons.location_on_outlined),
                            validator: _required,
                          ),
                          const SizedBox(height: AppSpacing.lg),
                          TextFormField(
                            controller: _city,
                            decoration: _decoration('spaces.field.city', icon: Icons.location_city_outlined),
                            validator: _required,
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: AppSpacing.lg),
                    UiFormSection(
                      number: 3,
                      title: st(context, 'agent.profile.sec.location'),
                      child: Container(
                        padding: const EdgeInsets.all(AppSpacing.md),
                        decoration: BoxDecoration(
                          color: AgentColors.soft,
                          borderRadius: BorderRadius.circular(AppRadius.control),
                        ),
                        child: Row(
                          children: [
                            const Icon(Icons.my_location, color: AgentColors.primary),
                            const SizedBox(width: AppSpacing.md),
                            Expanded(
                              child: Text(
                                _lat != null && _lng != null
                                    ? '${_lat!.toStringAsFixed(5)}, ${_lng!.toStringAsFixed(5)}'
                                    : st(context, 'agent.profile.noLocation'),
                                textDirection: _lat != null && _lng != null
                                    ? TextDirection.ltr
                                    : null,
                              ),
                            ),
                            TextButton(
                              onPressed: _locating ? null : _useCurrentLocation,
                              child: _locating
                                  ? const SizedBox(
                                      width: 18,
                                      height: 18,
                                      child: CircularProgressIndicator(strokeWidth: 2),
                                    )
                                  : Text(st(context, 'agent.profile.useLocation')),
                            ),
                          ],
                        ),
                      ),
                    ),
                    const SizedBox(height: AppSpacing.xl),
                    SizedBox(
                      height: AppSpacing.buttonHeight,
                      child: FilledButton(
                        style: FilledButton.styleFrom(
                          backgroundColor: AgentColors.primary,
                        ),
                        onPressed: _saving ? null : _save,
                        child: _saving
                            ? const SizedBox(
                                width: 22,
                                height: 22,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2.4,
                                  color: Colors.white,
                                ),
                              )
                            : Text(st(context, 'shared.save')),
                      ),
                    ),
                  ],
                ),
              ),
      ),
    );
  }
}

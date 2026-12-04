import 'package:flutter/material.dart';

import '../../app/app_mode.dart';
import '../../pro/themes/agent_colors.dart';
import '../../themes/colors.dart';
import '../../themes/theme.dart';
import '../../utils/components/state_views.dart';
import '../shared_api.dart';
import '../shared_strings.dart';
import '../ui/ui_kit.dart';

/// "My spaces": one account, up to three spaces (client, professional, real
/// estate agent). Switching never creates a second account; adding a space
/// only asks for the few details that space needs.
class SpacesView extends StatefulWidget {
  const SpacesView({super.key});

  @override
  State<SpacesView> createState() => _SpacesViewState();
}

class _SpacesViewState extends State<SpacesView> {
  static const List<String> _roles = <String>['client', 'tradesperson', 'agent'];

  bool _loading = true;
  bool _busy = false;
  String? _error;
  String _current = 'client';
  List<String> _available = <String>[];
  List<String> _canAdd = <String>[];

  String get _lang => Localizations.localeOf(context).languageCode;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  List<String> _strings(Object? value) {
    if (value is! List) return <String>[];
    return value.whereType<String>().toList();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final body = await SharedApi.get('account/roles', lang: _lang);
      final data = body['data'];
      if (data is! Map<String, dynamic>) throw SharedApiException('error');
      if (!mounted) return;
      setState(() {
        _current = data['current'] as String? ?? 'client';
        _available = _strings(data['available']);
        _canAdd = _strings(data['can_add']);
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

  /// Switches the server-side active space, then opens that side of the app.
  Future<void> _switchTo(String role) async {
    if (_busy) return;
    setState(() => _busy = true);
    try {
      await SharedApi.post(
        'account/roles/switch',
        body: <String, dynamic>{'role': role},
        lang: _lang,
      );
      await AppModeController.instance.choose(AppModeController.modeForRole(role));
      if (!mounted) return;
      // The other side replaces this whole tree; if the mode did not change
      // (already open) just refresh what we show.
      setState(() {
        _busy = false;
        _current = role;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() => _busy = false);
      _toast(stError(context, e));
    }
  }

  Future<void> _add(String role) async {
    Map<String, dynamic>? fields = <String, dynamic>{};
    if (role != 'client') {
      fields = await showModalBottomSheet<Map<String, dynamic>>(
        context: context,
        isScrollControlled: true,
        showDragHandle: true,
        builder: (_) => _AddSpaceSheet(role: role),
      );
      if (fields == null) return;
    }
    if (!mounted || _busy) return;
    setState(() => _busy = true);
    try {
      await SharedApi.post('account/roles/$role', body: fields, lang: _lang);
      if (!mounted) return;
      setState(() => _busy = false);
      await _switchTo(role);
    } catch (e) {
      if (!mounted) return;
      setState(() => _busy = false);
      _toast(stError(context, e));
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(title: Text(st(context, 'spaces.title'))),
      body: _loading
          ? const LoadingView()
          : _error != null
              ? ErrorRetryView(message: _error!, onRetry: _load)
              : ListView(
                  padding: const EdgeInsets.all(16),
                  children: [
                    Padding(
                      padding: const EdgeInsets.only(bottom: 16),
                      child: Text(
                        st(context, 'spaces.intro'),
                        style: AppTheme.textStyle(
                          context,
                          fontSize: 14.5,
                          color: AppColors.textSecondary,
                          height: 1.5,
                        ),
                      ),
                    ),
                    for (final role in _roles) _card(context, role),
                  ],
                ),
    );
  }

  IconData _icon(String role) => switch (role) {
        'tradesperson' => Icons.handyman_outlined,
        'agent' => Icons.apartment_outlined,
        _ => Icons.person_search_outlined,
      };

  (Color, Color) _tint(String role) => switch (role) {
        'tradesperson' => (AppColors.gold, AppColors.goldSoft),
        'agent' => (AgentColors.primary, AgentColors.soft),
        _ => (AppColors.primary, AppColors.blueTint),
      };

  Widget _card(BuildContext context, String role) {
    final isCurrent = role == _current;
    final owned = _available.contains(role);
    final canAdd = _canAdd.contains(role);
    final (accent, soft) = _tint(role);

    Widget? action;
    if (isCurrent) {
      action = UiStatusPill(label: st(context, 'spaces.current'), color: accent);
    } else if (owned) {
      action = FilledButton(
        style: FilledButton.styleFrom(backgroundColor: accent, minimumSize: const Size(0, 44)),
        onPressed: _busy ? null : () => _switchTo(role),
        child: Text(st(context, 'spaces.switch')),
      );
    } else if (canAdd) {
      action = OutlinedButton(
        style: OutlinedButton.styleFrom(
          foregroundColor: accent,
          side: BorderSide(color: accent),
          minimumSize: const Size(0, 44),
        ),
        onPressed: _busy ? null : () => _add(role),
        child: Text(st(context, 'spaces.add')),
      );
    }

    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: UiCard(
        shadow: true,
        borderColor: isCurrent ? accent : AppColors.border,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                UiIconBadge(icon: _icon(role), color: accent, background: soft, size: 48),
                const SizedBox(width: 12),
                Expanded(
                  child: Text(
                    st(context, 'spaces.$role'),
                    style: AppTheme.textStyle(
                      context,
                      fontSize: 17,
                      fontWeight: FontWeight.w800,
                      color: AppColors.navy,
                    ),
                  ),
                ),
                if (isCurrent && action != null) action,
              ],
            ),
            const SizedBox(height: 10),
            Text(
              st(context, 'spaces.$role.desc'),
              style: AppTheme.textStyle(
                context,
                fontSize: 14,
                color: AppColors.textSecondary,
                height: 1.45,
              ),
            ),
            if (!isCurrent && action != null) ...[
              const SizedBox(height: 12),
              Align(alignment: AlignmentDirectional.centerEnd, child: action),
            ],
          ],
        ),
      ),
    );
  }
}

/// Details needed to add the professional or the agent space.
class _AddSpaceSheet extends StatefulWidget {
  const _AddSpaceSheet({required this.role});

  final String role;

  @override
  State<_AddSpaceSheet> createState() => _AddSpaceSheetState();
}

class _AddSpaceSheetState extends State<_AddSpaceSheet> {
  final GlobalKey<FormState> _form = GlobalKey<FormState>();
  final TextEditingController _address = TextEditingController();
  final TextEditingController _city = TextEditingController();
  final TextEditingController _agency = TextEditingController();
  final TextEditingController _years = TextEditingController(text: '0');

  List<_Category> _categories = <_Category>[];
  int? _categoryId;
  bool _loadingCategories = false;

  bool get _isPro => widget.role == 'tradesperson';

  @override
  void initState() {
    super.initState();
    if (_isPro) {
      WidgetsBinding.instance.addPostFrameCallback((_) => _loadCategories());
    }
  }

  @override
  void dispose() {
    _address.dispose();
    _city.dispose();
    _agency.dispose();
    _years.dispose();
    super.dispose();
  }

  Future<void> _loadCategories() async {
    setState(() => _loadingCategories = true);
    try {
      final lang = Localizations.localeOf(context).languageCode;
      final body = await SharedApi.get('services/categories', lang: lang);
      final data = body['data'];
      final out = <_Category>[];
      if (data is List) {
        for (final item in data) {
          if (item is! Map<String, dynamic>) continue;
          final children = item['children'];
          var added = false;
          if (children is List) {
            for (final child in children) {
              if (child is Map<String, dynamic>) {
                out.add(_Category(
                  (child['id'] as num).toInt(),
                  child['name'] as String? ?? '',
                ));
                added = true;
              }
            }
          }
          if (!added) {
            out.add(_Category(
              (item['id'] as num).toInt(),
              item['name'] as String? ?? '',
            ));
          }
        }
      }
      if (!mounted) return;
      setState(() {
        _categories = out;
        _loadingCategories = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() => _loadingCategories = false);
    }
  }

  void _submit() {
    if (!(_form.currentState?.validate() ?? false)) return;
    final fields = <String, dynamic>{
      'address': _address.text.trim(),
      'city': _city.text.trim(),
    };
    if (_isPro) {
      fields['category_id'] = _categoryId;
      fields['years_experience'] = int.tryParse(_years.text.trim()) ?? 0;
    } else if (_agency.text.trim().isNotEmpty) {
      fields['agency_name'] = _agency.text.trim();
    }
    Navigator.of(context).pop(fields);
  }

  String? _required(String? value) {
    if (value == null || value.trim().isEmpty) {
      return st(context, 'spaces.required');
    }
    return null;
  }

  @override
  Widget build(BuildContext context) {
    final inset = MediaQuery.of(context).viewInsets.bottom;
    return Padding(
      padding: EdgeInsets.fromLTRB(16, 0, 16, 16 + inset),
      child: SingleChildScrollView(
        child: Form(
          key: _form,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Text(
                st(context, 'spaces.${widget.role}'),
                style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700),
              ),
              const SizedBox(height: 12),
              if (_isPro) ...[
                if (_loadingCategories)
                  const Padding(
                    padding: EdgeInsets.all(12),
                    child: Center(child: CircularProgressIndicator()),
                  )
                else
                  DropdownButtonFormField<int>(
                    initialValue: _categoryId,
                    isExpanded: true,
                    decoration: InputDecoration(
                      labelText: st(context, 'spaces.field.category'),
                    ),
                    items: [
                      for (final category in _categories)
                        DropdownMenuItem<int>(
                          value: category.id,
                          child: Text(category.name, overflow: TextOverflow.ellipsis),
                        ),
                    ],
                    onChanged: (value) => setState(() => _categoryId = value),
                    validator: (value) =>
                        value == null ? st(context, 'spaces.required') : null,
                  ),
                const SizedBox(height: 12),
              ] else ...[
                TextFormField(
                  controller: _agency,
                  decoration: InputDecoration(
                    labelText: st(context, 'spaces.field.agency'),
                  ),
                ),
                const SizedBox(height: 12),
              ],
              TextFormField(
                controller: _address,
                decoration: InputDecoration(
                  labelText: st(context, 'spaces.field.address'),
                ),
                validator: _required,
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: _city,
                decoration: InputDecoration(
                  labelText: st(context, 'spaces.field.city'),
                ),
                validator: _required,
              ),
              if (_isPro) ...[
                const SizedBox(height: 12),
                TextFormField(
                  controller: _years,
                  keyboardType: TextInputType.number,
                  decoration: InputDecoration(
                    labelText: st(context, 'spaces.field.years'),
                  ),
                  validator: _required,
                ),
              ],
              const SizedBox(height: 16),
              FilledButton(
                onPressed: _submit,
                child: Text(st(context, 'spaces.create')),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _Category {
  const _Category(this.id, this.name);

  final int id;
  final String name;
}

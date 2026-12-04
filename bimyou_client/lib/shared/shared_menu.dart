import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import 'chat/chat_inbox_view.dart';
import 'shared_api.dart';
import 'shared_strings.dart';
import 'spaces/spaces_view.dart';
import 'ui/ui_kit.dart';

/// Support WhatsApp number (international format, no "+").
const String kSupportWhatsapp = '212719199465';

/// The part of the account menu that is identical in every space: messages,
/// switch space, push notifications ON/OFF, help, WhatsApp support, about,
/// privacy and terms. Each side of the app drops it into its own menu screen.
class SharedMenuSection extends StatefulWidget {
  const SharedMenuSection({super.key, this.showMessages = true});

  final bool showMessages;

  @override
  State<SharedMenuSection> createState() => _SharedMenuSectionState();
}

class _SharedMenuSectionState extends State<SharedMenuSection> {
  bool _pushLoaded = false;
  bool _pushEnabled = true;
  bool _pushBusy = false;

  String get _lang => Localizations.localeOf(context).languageCode;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _loadPush());
  }

  Future<void> _loadPush() async {
    try {
      final body = await SharedApi.get('notifications/preferences', lang: _lang);
      final data = body['data'];
      if (!mounted) return;
      setState(() {
        _pushEnabled = data is Map<String, dynamic> ? data['push_enabled'] != false : true;
        _pushLoaded = true;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() => _pushLoaded = true);
    }
  }

  Future<void> _setPush(bool value) async {
    if (_pushBusy) return;
    final previous = _pushEnabled;
    setState(() {
      _pushEnabled = value;
      _pushBusy = true;
    });
    try {
      final body = await SharedApi.put(
        'notifications/preferences',
        body: <String, dynamic>{'push_enabled': value},
        lang: _lang,
      );
      final data = body['data'];
      if (!mounted) return;
      setState(() {
        if (data is Map<String, dynamic> && data['push_enabled'] is bool) {
          _pushEnabled = data['push_enabled'] as bool;
        }
        _pushBusy = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _pushEnabled = previous;
        _pushBusy = false;
      });
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(stError(context, e))),
      );
    }
  }

  Future<void> _open(Uri uri) async {
    final messenger = ScaffoldMessenger.of(context);
    final failed = st(context, 'menu.openFailed');
    var opened = false;
    try {
      opened = await launchUrl(uri, mode: LaunchMode.externalApplication);
    } catch (_) {
      opened = false;
    }
    if (!opened) messenger.showSnackBar(SnackBar(content: Text(failed)));
  }

  Uri _page(String path) =>
      Uri.parse('${SharedApi.siteUrl}/$path?lang=$_lang');

  void _push(Widget page) {
    Navigator.of(context).push(MaterialPageRoute<void>(builder: (_) => page));
  }

  @override
  Widget build(BuildContext context) {
    final rows = <Widget>[
        if (widget.showMessages)
          _tile(
            Icons.chat_bubble_outline,
            st(context, 'menu.messages'),
            onTap: () => _push(const ChatInboxView()),
          ),
        _tile(
          Icons.swap_horiz,
          st(context, 'menu.switchSpace'),
          onTap: () => _push(const SpacesView()),
        ),
        UiMenuTile(
          icon: Icons.notifications_active_outlined,
          label: st(context, 'menu.push'),
          subtitle: st(context, 'menu.push.desc'),
          trailing: Switch(
            value: _pushEnabled,
            onChanged: (_pushLoaded && !_pushBusy) ? _setPush : null,
          ),
        ),
        _tile(
          Icons.help_outline,
          st(context, 'menu.help'),
          onTap: () => _open(_page('faq')),
        ),
        _tile(
          Icons.support_agent,
          st(context, 'menu.whatsapp'),
          onTap: () => _open(Uri.parse('https://wa.me/$kSupportWhatsapp')),
        ),
        _tile(
          Icons.info_outline,
          st(context, 'menu.about'),
          onTap: () => _open(_page('about')),
        ),
        _tile(
          Icons.privacy_tip_outlined,
          st(context, 'menu.privacy'),
          onTap: () => _open(_page('privacy')),
        ),
        _tile(
          Icons.description_outlined,
          st(context, 'menu.terms'),
          onTap: () => _open(_page('terms')),
        ),
    ];
    return Column(
      children: [
        for (var i = 0; i < rows.length; i++) ...[
          if (i > 0)
            const Divider(
              indent: 16 + 40 + 12,
              endIndent: 16,
              height: 1,
            ),
          rows[i],
        ],
      ],
    );
  }

  Widget _tile(IconData icon, String title, {required VoidCallback onTap}) {
    return UiMenuTile(icon: icon, label: title, onTap: onTap);
  }
}

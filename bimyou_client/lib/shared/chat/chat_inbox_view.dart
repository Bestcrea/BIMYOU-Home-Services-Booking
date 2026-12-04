import 'dart:async';

import 'package:flutter/material.dart';

import '../../themes/colors.dart';
import '../../themes/theme.dart';
import '../../utils/components/state_views.dart';
import '../shared_api.dart';
import '../shared_strings.dart';
import 'chat_models.dart';
import 'chat_thread_view.dart';
import 'chat_widgets.dart';
import '../ui/ui_kit.dart';

/// Opens the conversation with somebody (creating it if needed). Used by the
/// "send a message" buttons on professional, agent and listing pages.
class ChatLauncher {
  ChatLauncher._();

  static Future<void> open(
    BuildContext context, {
    required int userId,
    String? contextType,
    int? contextId,
  }) async {
    final navigator = Navigator.of(context);
    final messenger = ScaffoldMessenger.of(context);
    final language = Localizations.localeOf(context).languageCode;
    try {
      final body = await SharedApi.post(
        'chat/conversations',
        body: <String, dynamic>{
          'user_id': userId,
          'context_type': ?contextType,
          'context_id': ?contextId,
        },
        lang: language,
      );
      final data = body['data'];
      if (data is! Map<String, dynamic>) {
        throw SharedApiException('error');
      }
      final conversation = ChatConversation.fromJson(data);
      await navigator.push(
        MaterialPageRoute<void>(
          builder: (_) => ChatThreadView(
            conversationId: conversation.id,
            person: conversation.person,
          ),
        ),
      );
    } on SharedApiException catch (e) {
      final text = e.status == 403
          ? stFor(language, 'chat.openFailed')
          : (e.message == 'offline'
              ? stFor(language, 'shared.error.offline')
              : (e.message == 'timeout'
                  ? stFor(language, 'shared.error.timeout')
                  : e.message));
      messenger.showSnackBar(SnackBar(content: Text(text)));
    } catch (_) {
      messenger.showSnackBar(
        SnackBar(content: Text(stFor(language, 'shared.error.generic'))),
      );
    }
  }
}

/// Inbox: search a conversation or a person, unread badges, last activity.
/// [embedded] hides the back arrow when the screen is a tab of the shell.
class ChatInboxView extends StatefulWidget {
  const ChatInboxView({super.key, this.embedded = false});

  final bool embedded;

  @override
  State<ChatInboxView> createState() => _ChatInboxViewState();
}

class _ChatInboxViewState extends State<ChatInboxView> {
  final TextEditingController _search = TextEditingController();
  Timer? _debounce;
  Timer? _refresh;
  List<ChatConversation> _conversations = <ChatConversation>[];
  List<ChatPerson> _people = <ChatPerson>[];
  bool _loading = true;
  String? _error;
  String _query = '';
  int _token = 0;

  String get _lang => Localizations.localeOf(context).languageCode;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _load();
      _refresh = Timer.periodic(const Duration(seconds: 20), (_) {
        if (mounted && _query.isEmpty) _load(silent: true);
      });
    });
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _refresh?.cancel();
    _search.dispose();
    super.dispose();
  }

  Future<void> _load({bool silent = false}) async {
    final ticket = ++_token;
    final query = _query;
    if (!silent) {
      setState(() {
        _loading = true;
        _error = null;
      });
    }
    try {
      final conversations = await SharedApi.get(
        'chat/conversations',
        lang: _lang,
        query: query.isEmpty ? null : <String, String>{'q': query},
      );
      var people = <ChatPerson>[];
      if (query.length >= 2) {
        final found = await SharedApi.get(
          'chat/people',
          lang: _lang,
          query: <String, String>{'q': query},
        );
        people = _list(found, ChatPerson.fromJson);
      }
      if (!mounted || ticket != _token) return;
      setState(() {
        _conversations = _list(conversations, ChatConversation.fromJson);
        _people = people;
        _loading = false;
        _error = null;
      });
    } catch (e) {
      if (!mounted || ticket != _token) return;
      if (silent) return;
      setState(() {
        _loading = false;
        _error = stError(context, e);
      });
    }
  }

  List<T> _list<T>(
    Map<String, dynamic> body,
    T Function(Map<String, dynamic>) parse,
  ) {
    final data = body['data'];
    final out = <T>[];
    if (data is List) {
      for (final item in data) {
        if (item is Map<String, dynamic>) out.add(parse(item));
      }
    }
    return out;
  }

  void _onChanged(String value) {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 350), () {
      final next = value.trim();
      if (next == _query) return;
      _query = next;
      _load();
    });
  }

  Future<void> _openConversation(ChatConversation conversation) async {
    await Navigator.of(context).push(
      MaterialPageRoute<void>(
        builder: (_) => ChatThreadView(
          conversationId: conversation.id,
          person: conversation.person,
        ),
      ),
    );
    if (mounted) _load(silent: true);
  }

  Future<void> _openPerson(ChatPerson person) async {
    await ChatLauncher.open(context, userId: person.id);
    if (mounted) _load(silent: true);
  }

  Future<void> _newConversation() async {
    await startNewConversation(
      context,
      recent: <ChatPerson>[
        for (final c in _conversations)
          if (c.person != null) c.person!,
      ],
    );
    if (mounted) _load(silent: true);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        automaticallyImplyLeading: !widget.embedded,
        title: Text(st(context, 'chat.title')),
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _newConversation,
        backgroundColor: AppColors.primary,
        foregroundColor: AppColors.white,
        icon: const Icon(Icons.add_comment_rounded),
        label: Text(st(context, 'chat.new')),
      ),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 4, 16, 8),
            child: TextField(
              controller: _search,
              onChanged: _onChanged,
              textInputAction: TextInputAction.search,
              decoration: InputDecoration(
                hintText: st(context, 'chat.search'),
                prefixIcon: const Icon(Icons.search_rounded),
              ),
            ),
          ),
          Expanded(child: _content(context)),
        ],
      ),
    );
  }

  Widget _content(BuildContext context) {
    if (_loading) return const Center(child: CircularProgressIndicator());
    if (_error != null) {
      return ErrorRetryView(message: _error!, onRetry: _load);
    }
    if (_conversations.isEmpty && _people.isEmpty) {
      return RefreshIndicator(
        onRefresh: () => _load(silent: true),
        child: EmptyStateView(
          icon: Icons.chat_bubble_outline_rounded,
          title: st(context, 'chat.title'),
          message: st(context, _query.isEmpty ? 'chat.empty' : 'chat.noResult'),
        ),
      );
    }
    return RefreshIndicator(
      onRefresh: () => _load(silent: true),
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(16, 4, 16, 96),
        children: [
          for (final conversation in _conversations)
            Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: _tile(context, conversation),
            ),
          if (_people.isNotEmpty) ...[
            Padding(
              padding: const EdgeInsets.fromLTRB(4, 14, 4, 8),
              child: Text(
                st(context, 'chat.people'),
                style: AppTheme.textStyle(
                  context,
                  fontSize: 15,
                  fontWeight: FontWeight.w800,
                  color: AppColors.navy,
                ),
              ),
            ),
            for (final person in _people)
              Padding(
                padding: const EdgeInsets.only(bottom: 10),
                child: _row(
                  context,
                  leading: ChatAvatar(person: person),
                  title: person.name,
                  subtitle: chatKindLabel(context, person),
                  onTap: () => _openPerson(person),
                ),
              ),
          ],
        ],
      ),
    );
  }

  Widget _row(
    BuildContext context, {
    required Widget leading,
    required String title,
    required String subtitle,
    required VoidCallback onTap,
    Widget? trailing,
    bool unread = false,
  }) {
    return Material(
      color: AppColors.white,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(20),
        side: BorderSide(
          color: unread ? AppColors.primary.withValues(alpha: 0.35) : AppColors.border,
        ),
      ),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(12),
          child: Row(
            children: [
              leading,
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      title,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: AppTheme.textStyle(
                        context,
                        fontSize: 15.5,
                        fontWeight: unread ? FontWeight.w800 : FontWeight.w700,
                        color: AppColors.navy,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      subtitle,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: AppTheme.textStyle(
                        context,
                        fontSize: 13.5,
                        fontWeight: unread ? FontWeight.w700 : FontWeight.w400,
                        color: unread ? AppColors.navy : AppColors.textSecondary,
                      ),
                    ),
                  ],
                ),
              ),
              ?trailing,
            ],
          ),
        ),
      ),
    );
  }

  Widget _tile(BuildContext context, ChatConversation conversation) {
    final unread = conversation.unread > 0;
    final preview = conversation.lastHasAttachment &&
            (conversation.lastBody == null || conversation.lastBody!.isEmpty)
        ? st(context, 'chat.attachment')
        : (conversation.lastBody ?? '');
    final prefix = conversation.lastIsMine ? '${st(context, 'chat.you')}: ' : '';
    return _row(
      context,
      unread: unread,
      leading: ChatAvatar(person: conversation.person),
      title: conversation.person?.name ?? '',
      subtitle: '$prefix${uiBidi(preview)}',
      onTap: () => _openConversation(conversation),
      trailing: Padding(
        padding: const EdgeInsetsDirectional.only(start: 8),
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          crossAxisAlignment: CrossAxisAlignment.end,
          children: [
            Text(
              chatLastActivity(conversation.lastAt),
              style: TextStyle(
                fontSize: 12,
                fontWeight: unread ? FontWeight.w700 : FontWeight.w400,
                color: unread ? AppColors.primary : AppColors.textSecondary,
              ),
            ),
            if (unread) ...[
              const SizedBox(height: 5),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                decoration: BoxDecoration(
                  color: AppColors.primary,
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Text(
                  conversation.unread > 99 ? '99+' : '${conversation.unread}',
                  textDirection: TextDirection.ltr,
                  style: const TextStyle(
                    color: AppColors.white,
                    fontSize: 11,
                    fontWeight: FontWeight.w800,
                  ),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}


/// Opens the "new conversation" picker (name search over professionals and
/// agents) and, once somebody is chosen, opens the thread with them (it is
/// created on the server if it does not exist yet).
Future<void> startNewConversation(
  BuildContext context, {
  List<ChatPerson> recent = const <ChatPerson>[],
}) async {
  final lang = Localizations.localeOf(context).languageCode;
  final person = await showModalBottomSheet<ChatPerson>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    backgroundColor: AppColors.white,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
    ),
    builder: (_) => _NewConversationSheet(lang: lang, recent: recent),
  );
  if (person == null || !context.mounted) return;
  await ChatLauncher.open(context, userId: person.id);
}

/// Bottom sheet to start a conversation: recent contacts, then a name search
/// over approved professionals and agents (`chat/people`).
class _NewConversationSheet extends StatefulWidget {
  const _NewConversationSheet({required this.lang, required this.recent});

  final String lang;
  final List<ChatPerson> recent;

  @override
  State<_NewConversationSheet> createState() => _NewConversationSheetState();
}

class _NewConversationSheetState extends State<_NewConversationSheet> {
  final TextEditingController _field = TextEditingController();
  Timer? _debounce;
  List<ChatPerson> _results = <ChatPerson>[];
  bool _loading = false;
  String? _error;
  String _query = '';
  int _token = 0;

  @override
  void dispose() {
    _debounce?.cancel();
    _field.dispose();
    super.dispose();
  }

  void _onChanged(String value) {
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 350), () {
      final next = value.trim();
      if (next == _query) return;
      _query = next;
      _search();
    });
  }

  Future<void> _search() async {
    final ticket = ++_token;
    if (_query.length < 2) {
      setState(() {
        _results = <ChatPerson>[];
        _loading = false;
        _error = null;
      });
      return;
    }
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final body = await SharedApi.get(
        'chat/people',
        lang: widget.lang,
        query: <String, String>{'q': _query},
      );
      final data = body['data'];
      final out = <ChatPerson>[];
      if (data is List) {
        for (final item in data) {
          if (item is Map<String, dynamic>) out.add(ChatPerson.fromJson(item));
        }
      }
      if (!mounted || ticket != _token) return;
      setState(() {
        _results = out;
        _loading = false;
      });
    } catch (e) {
      if (!mounted || ticket != _token) return;
      setState(() {
        _loading = false;
        _error = stError(context, e);
      });
    }
  }

  Widget _personTile(ChatPerson person) {
    return ListTile(
      contentPadding: const EdgeInsets.symmetric(horizontal: 4),
      leading: ChatAvatar(person: person),
      title: Text(
        person.name,
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
        style: AppTheme.textStyle(
          context,
          fontSize: 15.5,
          fontWeight: FontWeight.w700,
          color: AppColors.navy,
        ),
      ),
      subtitle: Text(
        chatKindLabel(context, person),
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
      ),
      trailing: const Icon(Icons.chat_bubble_outline_rounded, size: 20),
      onTap: () => Navigator.of(context).pop(person),
    );
  }

  Widget _body(BuildContext context) {
    if (_loading) {
      return const Center(child: CircularProgressIndicator());
    }
    if (_error != null) {
      return Center(child: Text(_error!, textAlign: TextAlign.center));
    }
    if (_query.length >= 2) {
      if (_results.isEmpty) {
        return Center(child: Text(st(context, 'chat.noResult')));
      }
      return ListView(children: [for (final p in _results) _personTile(p)]);
    }
    if (widget.recent.isEmpty) {
      return Center(
        child: Padding(
          padding: const EdgeInsets.all(24),
          child: Text(
            st(context, 'chat.new.hint'),
            textAlign: TextAlign.center,
            style: AppTheme.textStyle(
              context,
              fontSize: 14,
              color: AppColors.textSecondary,
            ),
          ),
        ),
      );
    }
    return ListView(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(4, 4, 4, 4),
          child: Text(
            st(context, 'chat.new.recent'),
            style: AppTheme.textStyle(
              context,
              fontSize: 14,
              fontWeight: FontWeight.w800,
              color: AppColors.navy,
            ),
          ),
        ),
        for (final p in widget.recent) _personTile(p),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    final bottom = MediaQuery.viewInsetsOf(context).bottom;
    return Padding(
      padding: EdgeInsets.fromLTRB(16, 16, 16, bottom + 8),
      child: SizedBox(
        height: MediaQuery.sizeOf(context).height * 0.7,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              st(context, 'chat.new'),
              style: AppTheme.textStyle(
                context,
                fontSize: 18,
                fontWeight: FontWeight.w800,
                color: AppColors.navy,
              ),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: _field,
              autofocus: true,
              onChanged: _onChanged,
              textInputAction: TextInputAction.search,
              decoration: InputDecoration(
                hintText: st(context, 'chat.new.search'),
                prefixIcon: const Icon(Icons.search_rounded),
              ),
            ),
            const SizedBox(height: 8),
            Expanded(child: _body(context)),
          ],
        ),
      ),
    );
  }
}

import 'dart:async';
import 'dart:io';

import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';

import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../../utils/components/state_views.dart';
import '../shared_api.dart';
import '../shared_strings.dart';
import 'chat_models.dart';
import 'chat_widgets.dart';

/// One conversation: bubbles, emojis, an optional picture, live refresh (the
/// server is polled every few seconds) and the "seen" mark under the last
/// message the other person has read.
class ChatThreadView extends StatefulWidget {
  const ChatThreadView({
    super.key,
    required this.conversationId,
    required this.person,
  });

  final int conversationId;
  final ChatPerson? person;

  @override
  State<ChatThreadView> createState() => _ChatThreadViewState();
}

class _ChatThreadViewState extends State<ChatThreadView> {
  static const List<String> _emojis = <String>[
    '😀', '😂', '😊', '😍', '😉', '😎', '🤝', '🙏',
    '👍', '👌', '👏', '🙌', '💪', '🔥', '❤️', '✅',
    '🏠', '🔑', '🛠️', '📍', '📞', '💬', '⏰', '🎉',
  ];

  final TextEditingController _input = TextEditingController();
  final ScrollController _scroll = ScrollController();
  final List<ChatMsg> _messages = <ChatMsg>[];

  Map<String, String> _imageHeaders = const <String, String>{};
  Timer? _timer;
  bool _loading = true;
  bool _sending = false;
  bool _showEmojis = false;
  bool _polling = false;
  String? _error;
  int? _otherLastReadId;

  String get _lang => Localizations.localeOf(context).languageCode;

  int get _lastId => _messages.isEmpty ? 0 : _messages.last.id;

  @override
  void initState() {
    super.initState();
    SharedApi.authHeaders().then((headers) {
      if (mounted) setState(() => _imageHeaders = headers);
    });
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  @override
  void dispose() {
    _timer?.cancel();
    _input.dispose();
    _scroll.dispose();
    super.dispose();
  }

  String get _path => 'chat/conversations/${widget.conversationId}';

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final body = await SharedApi.get('$_path/messages', lang: _lang);
      _apply(body, replace: true);
      if (!mounted) return;
      setState(() => _loading = false);
      _scrollToEnd();
      _markRead();
      _timer ??= Timer.periodic(const Duration(seconds: 5), (_) => _poll());
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _loading = false;
        _error = stError(context, e);
      });
    }
  }

  /// Merges a `messages` response into the list. Returns true when something
  /// new arrived.
  bool _apply(Map<String, dynamic> body, {bool replace = false}) {
    final data = body['data'];
    final incoming = <ChatMsg>[];
    if (data is List) {
      for (final item in data) {
        if (item is Map<String, dynamic>) incoming.add(ChatMsg.fromJson(item));
      }
    }
    final meta = body['meta'];
    if (meta is Map<String, dynamic>) {
      final read = meta['other_last_read_id'];
      _otherLastReadId = read is num ? read.toInt() : _otherLastReadId;
    }
    if (replace) _messages.clear();
    var added = false;
    for (final message in incoming) {
      if (_messages.any((m) => m.id == message.id)) continue;
      _messages.add(message);
      added = true;
    }
    _messages.sort((a, b) => a.id.compareTo(b.id));
    return added;
  }

  Future<void> _poll() async {
    if (_polling || !mounted || _loading || _error != null) return;
    _polling = true;
    try {
      final body = await SharedApi.get(
        '$_path/messages',
        lang: _lang,
        query: <String, String>{'after': '$_lastId'},
      );
      if (!mounted) return;
      final before = _messages.length;
      final added = _apply(body);
      setState(() {});
      if (added && _messages.length > before) {
        _scrollToEnd();
        _markRead();
      }
    } catch (_) {
      // Next tick will try again; nothing to tell the user for one miss.
    } finally {
      _polling = false;
    }
  }

  Future<void> _markRead() async {
    try {
      await SharedApi.post('$_path/read', lang: _lang);
    } catch (_) {}
  }

  void _scrollToEnd() {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!_scroll.hasClients) return;
      _scroll.jumpTo(_scroll.position.maxScrollExtent);
    });
  }

  Future<void> _send({File? attachment}) async {
    final text = _input.text.trim();
    if (_sending || (text.isEmpty && attachment == null)) return;
    setState(() => _sending = true);
    try {
      final Map<String, dynamic> body;
      if (attachment != null) {
        body = await SharedApi.multipart(
          '$_path/messages',
          fields: <String, String>{if (text.isNotEmpty) 'body': text},
          files: <String, List<File>>{
            'attachment': <File>[attachment],
          },
          lang: _lang,
        );
      } else {
        body = await SharedApi.post(
          '$_path/messages',
          body: <String, dynamic>{'body': text},
          lang: _lang,
        );
      }
      final data = body['data'];
      if (!mounted) return;
      setState(() {
        if (data is Map<String, dynamic>) {
          final message = ChatMsg.fromJson(data);
          if (!_messages.any((m) => m.id == message.id)) {
            _messages.add(message);
          }
        }
        _input.clear();
        _sending = false;
        _showEmojis = false;
      });
      _scrollToEnd();
    } catch (e) {
      if (!mounted) return;
      setState(() => _sending = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(stError(context, e))),
      );
    }
  }

  Future<void> _pickImage() async {
    try {
      final picked = await ImagePicker().pickImage(
        source: ImageSource.gallery,
        imageQuality: 85,
        maxWidth: 1600,
      );
      if (picked == null) return;
      await _send(attachment: File(picked.path));
    } catch (_) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(st(context, 'chat.sendFailed'))),
      );
    }
  }

  void _insertEmoji(String emoji) {
    final value = _input.value;
    final selection = value.selection;
    final start = selection.isValid ? selection.start : value.text.length;
    final end = selection.isValid ? selection.end : value.text.length;
    final text = value.text.replaceRange(start, end, emoji);
    _input.value = TextEditingValue(
      text: text,
      selection: TextSelection.collapsed(offset: start + emoji.length),
    );
  }

  int? get _lastSeenMineId {
    final read = _otherLastReadId;
    if (read == null) return null;
    int? found;
    for (final message in _messages) {
      if (message.isMine && message.id <= read) found = message.id;
    }
    return found;
  }

  @override
  Widget build(BuildContext context) {
    final person = widget.person;
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        titleSpacing: 0,
        title: Row(
          children: [
            ChatAvatar(person: person, radius: 18),
            const SizedBox(width: 10),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    person?.name ?? '',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: AppTheme.textStyle(
                      context,
                      fontSize: 16,
                      fontWeight: FontWeight.w800,
                      color: AppColors.navy,
                    ),
                  ),
                  if (person != null)
                    Text(
                      chatKindLabel(context, person),
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 12,
                        color: AppColors.textSecondary,
                      ),
                    ),
                ],
              ),
            ),
          ],
        ),
      ),
      body: SafeArea(
        child: Column(
          children: [
            Expanded(child: _body(context)),
            if (_showEmojis) _emojiPanel(context),
            _composer(context),
          ],
        ),
      ),
    );
  }

  Widget _body(BuildContext context) {
    if (_loading) {
      return const Center(child: CircularProgressIndicator());
    }
    if (_error != null) {
      return ErrorRetryView(message: _error!, onRetry: _load);
    }
    final seenId = _lastSeenMineId;
    return ListView.builder(
      controller: _scroll,
      padding: const EdgeInsets.fromLTRB(12, 12, 12, 8),
      itemCount: _messages.length,
      itemBuilder: (context, index) {
        final message = _messages[index];
        final previous = index > 0 ? _messages[index - 1] : null;
        final newDay = previous == null ||
            !_sameDay(previous.createdAt, message.createdAt);
        return Column(
          children: [
            if (newDay && message.createdAt != null)
              ChatDayPill(
                text: chatDayLabel(
                  Localizations.localeOf(context).languageCode,
                  message.createdAt!,
                ),
              ),
            ChatBubble(
              message: message,
              imageHeaders: _imageHeaders,
              seen: message.id == seenId,
            ),
          ],
        );
      },
    );
  }

  bool _sameDay(DateTime? a, DateTime? b) {
    if (a == null || b == null) return false;
    return a.year == b.year && a.month == b.month && a.day == b.day;
  }

  Widget _emojiPanel(BuildContext context) {
    return Container(
      height: 150,
      width: double.infinity,
      color: AppColors.blueTint,
      child: SingleChildScrollView(
        padding: const EdgeInsets.all(8),
        child: Wrap(
          spacing: 4,
          runSpacing: 4,
          children: [
            for (final emoji in _emojis)
              InkWell(
                borderRadius: BorderRadius.circular(8),
                onTap: () => _insertEmoji(emoji),
                child: Padding(
                  padding: const EdgeInsets.all(6),
                  child: Text(emoji, style: const TextStyle(fontSize: 26)),
                ),
              ),
          ],
        ),
      ),
    );
  }

  Widget _composer(BuildContext context) {
    return Container(
      padding: const EdgeInsets.fromLTRB(8, 8, 8, 8),
      decoration: const BoxDecoration(
        color: AppColors.white,
        border: Border(top: BorderSide(color: AppColors.border)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.end,
        children: [
          IconButton(
            tooltip: 'Emoji',
            color: AppColors.textSecondary,
            icon: Icon(
              _showEmojis ? Icons.keyboard_outlined : Icons.emoji_emotions_outlined,
            ),
            onPressed: () => setState(() => _showEmojis = !_showEmojis),
          ),
          IconButton(
            tooltip: st(context, 'chat.attachment'),
            color: AppColors.textSecondary,
            icon: const Icon(Icons.image_outlined),
            onPressed: _sending ? null : _pickImage,
          ),
          Expanded(
            child: TextField(
              controller: _input,
              minLines: 1,
              maxLines: 5,
              maxLength: 2000,
              textInputAction: TextInputAction.newline,
              onTap: () {
                if (_showEmojis) setState(() => _showEmojis = false);
              },
              decoration: InputDecoration(
                hintText: st(context, 'chat.write'),
                counterText: '',
                isDense: true,
                filled: true,
                fillColor: AppColors.background,
                contentPadding: const EdgeInsets.symmetric(
                  horizontal: 16,
                  vertical: 12,
                ),
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(AppRadius.pill),
                  borderSide: const BorderSide(color: AppColors.border),
                ),
                enabledBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(AppRadius.pill),
                  borderSide: const BorderSide(color: AppColors.border),
                ),
                focusedBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(AppRadius.pill),
                  borderSide: const BorderSide(color: AppColors.primary),
                ),
              ),
            ),
          ),
          const SizedBox(width: 6),
          IconButton.filled(
            tooltip: st(context, 'chat.send'),
            style: IconButton.styleFrom(
              backgroundColor: AppColors.primary,
              foregroundColor: AppColors.white,
              minimumSize: const Size(48, 48),
            ),
            onPressed: _sending ? null : () => _send(),
            icon: _sending
                ? const SizedBox(
                    width: 18,
                    height: 18,
                    child: CircularProgressIndicator(
                      strokeWidth: 2,
                      color: AppColors.white,
                    ),
                  )
                : const Icon(Icons.send_rounded),
          ),
        ],
      ),
    );
  }
}

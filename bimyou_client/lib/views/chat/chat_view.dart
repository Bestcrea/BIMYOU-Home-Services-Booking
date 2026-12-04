import 'dart:io';

import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:intl/intl.dart' hide TextDirection;
import 'package:provider/provider.dart';

import '../../data/network/api_urls.dart';
import '../../helper/extension/context_extension.dart';
import '../../l10n/l10n.dart';
import '../../models/message.dart';
import '../../services/auth_service.dart';
import '../../services/auth_token_service.dart';
import '../../services/message_service.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../../utils/components/state_views.dart';
import '../../utils/components/user_avatar.dart';
import '../../models/booking.dart';
import '../../shared/ui/ui_kit.dart';

class ChatView extends StatefulWidget {
  const ChatView({
    super.key,
    required this.bookingId,
    required this.counterpartName,
  });

  final int bookingId;
  final String counterpartName;

  @override
  State<ChatView> createState() => _ChatViewState();
}

class _ChatViewState extends State<ChatView> {
  final _bodyController = TextEditingController();
  final _scrollController = ScrollController();

  /// Photo picked but not sent yet (shown as a preview with a remove button).
  File? _attachment;

  // True until the first load finishes, so another booking's thread (the
  // service keeps one list) is never flashed.
  bool _initialising = true;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  @override
  void dispose() {
    _bodyController.dispose();
    _scrollController.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    await context.read<MessageService>().loadMessages(widget.bookingId);
    if (!mounted) return;
    if (_initialising) setState(() => _initialising = false);
    _scrollToLatest();
  }

  /// The list is reversed (newest at offset 0), so "latest" is the start.
  void _scrollToLatest() {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted || !_scrollController.hasClients) return;
      _scrollController.animateTo(
        0,
        duration: const Duration(milliseconds: 250),
        curve: Curves.easeOut,
      );
    });
  }

  void _showMessage(String message) {
    ScaffoldMessenger.of(
      context,
    ).showSnackBar(SnackBar(content: Text(message)));
  }

  bool _picking = false;

  Future<void> _pickPhoto() async {
    // The system picker rejects a second request while one is open.
    if (_picking) return;
    _picking = true;
    try {
      final picked = await ImagePicker().pickImage(
        source: ImageSource.gallery,
        imageQuality: 85,
        maxWidth: 2048,
      );
      if (picked == null || !mounted) return;
      setState(() => _attachment = File(picked.path));
    } catch (_) {
      if (!mounted) return;
      _showMessage(context.tr('chat.error.photos'));
    } finally {
      _picking = false;
    }
  }

  Future<void> _send() async {
    final service = context.read<MessageService>();
    if (service.isSending) return;

    final text = _bodyController.text.trim();
    final attachment = _attachment;
    if (text.isEmpty && attachment == null) return;

    final ok = await service.sendMessage(
      body: text.isEmpty ? null : text,
      attachment: attachment,
    );
    if (!mounted) return;

    if (ok) {
      // Only cleared on success, so a failed send keeps what the user typed.
      _bodyController.clear();
      setState(() => _attachment = null);
      _scrollToLatest();
    } else {
      _showMessage(service.sendError ?? context.tr('chat.error.send'));
    }
  }

  List<BookingMessage> _chronological(MessageService service) {
    if (service.bookingId != widget.bookingId) return const [];
    final epoch = DateTime.fromMillisecondsSinceEpoch(0);
    final sorted = [...service.messages];
    sorted.sort((a, b) {
      final byTime = (a.createdAt ?? epoch).compareTo(b.createdAt ?? epoch);
      return byTime != 0 ? byTime : a.id.compareTo(b.id);
    });
    return sorted;
  }

  @override
  Widget build(BuildContext context) {
    final service = context.watch<MessageService>();
    final myId = context.watch<AuthService>().currentUser?.id;
    final messages = _chronological(service);

    final Widget body;
    if (_initialising || (service.isLoading && messages.isEmpty)) {
      body = const LoadingView();
    } else if (service.error != null && messages.isEmpty) {
      body = ErrorRetryView(message: service.error!, onRetry: _load);
    } else if (messages.isEmpty) {
      body = EmptyStateView(
        message: context.tr('chat.empty'),
        icon: Icons.chat_bubble_outline,
      );
    } else {
      body = ListView.builder(
        controller: _scrollController,
        reverse: true,
        keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
        padding: const EdgeInsets.all(AppSpacing.lg),
        itemCount: messages.length,
        itemBuilder: (context, i) {
          // Reversed list: index 0 is the newest message.
          final index = messages.length - 1 - i;
          final m = messages[index];
          final time = m.createdAt;
          final previousTime = index > 0 ? messages[index - 1].createdAt : null;
          final dayLabelDate =
              (time != null &&
                  (previousTime == null || !_sameDay(previousTime, time)))
              ? time
              : null;
          return Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              if (dayLabelDate != null) _DayLabel(date: dayLabelDate),
              _MessageBubble(message: m, isMine: m.senderId == myId),
            ],
          );
        },
      );
    }

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        titleSpacing: 0,
        title: Row(
          children: [
            UserAvatar(name: widget.counterpartName, radius: 18),
            const SizedBox(width: AppSpacing.sm),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    widget.counterpartName,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: AppTheme.textStyle(
                      context,
                      fontSize: 16,
                      fontWeight: FontWeight.w800,
                      color: AppColors.navy,
                    ),
                  ),
                  Text(
                    bookingRef(widget.bookingId),
                    textDirection: TextDirection.ltr,
                    style: AppTheme.textStyle(
                      context,
                      fontSize: 12,
                      color: AppColors.textSecondary,
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
        actions: [
          IconButton(
            tooltip: context.tr('chat.refresh'),
            icon: const Icon(Icons.refresh),
            onPressed: service.isLoading ? null : _load,
          ),
        ],
      ),
      body: Column(
        children: [
          Expanded(child: SafeArea(top: false, bottom: false, child: body)),
          _Composer(
            controller: _bodyController,
            attachment: _attachment,
            isSending: service.isSending,
            onAttach: _pickPhoto,
            onRemoveAttachment: () => setState(() => _attachment = null),
            onSend: _send,
          ),
        ],
      ),
    );
  }

  static bool _sameDay(DateTime a, DateTime b) =>
      a.year == b.year && a.month == b.month && a.day == b.day;
}

/// Formats [date] with the UI formatting locale. Falls back to the default
/// locale if date symbols for it were not initialised (never throws).
String _formatDate(DateTime date, DateFormat Function(String? locale) make) {
  try {
    return make(L10n.formatLocale).format(date);
  } catch (_) {
    return make(null).format(date);
  }
}

class _DayLabel extends StatelessWidget {
  const _DayLabel({required this.date});

  final DateTime date;

  String _text(BuildContext context) {
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    final day = DateTime(date.year, date.month, date.day);
    final diff = today.difference(day).inDays;
    if (diff == 0) return context.tr('chat.day.today');
    if (diff == 1) return context.tr('chat.day.yesterday');
    return _formatDate(date, (l) => DateFormat.yMMMd(l));
  }

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: AppSpacing.md),
      child: Center(
        child: Container(
          padding: const EdgeInsets.symmetric(
            horizontal: AppSpacing.md,
            vertical: 4,
          ),
          decoration: BoxDecoration(
            color: AppColors.blueTint,
            borderRadius: BorderRadius.circular(AppRadius.pill),
          ),
          child: Text(
            _text(context),
            style: AppTheme.textStyle(
              context,
              fontSize: 12,
              fontWeight: FontWeight.w500,
              color: AppColors.textSecondary,
            ),
          ),
        ),
      ),
    );
  }
}

class _MessageBubble extends StatelessWidget {
  const _MessageBubble({required this.message, required this.isMine});

  final BookingMessage message;
  final bool isMine;

  @override
  Widget build(BuildContext context) {
    final body = message.body;
    final created = message.createdAt;
    final textColor = isMine ? AppColors.white : AppColors.navy;
    final metaColor = isMine
        ? AppColors.white.withValues(alpha: 0.8)
        : AppColors.textSecondary;

    return Align(
      alignment: isMine
          ? AlignmentDirectional.centerEnd
          : AlignmentDirectional.centerStart,
      child: Container(
        margin: const EdgeInsets.symmetric(vertical: AppSpacing.xs),
        padding: const EdgeInsets.symmetric(
          horizontal: 14,
          vertical: AppSpacing.md - 2,
        ),
        constraints: BoxConstraints(
          maxWidth: MediaQuery.sizeOf(context).width * 0.78,
        ),
        decoration: BoxDecoration(
          color: isMine ? AppColors.primary : AppColors.white,
          border: isMine ? null : Border.all(color: AppColors.border),
          borderRadius: BorderRadiusDirectional.only(
            topStart: const Radius.circular(18),
            topEnd: const Radius.circular(18),
            bottomStart: Radius.circular(isMine ? 18 : 4),
            bottomEnd: Radius.circular(isMine ? 4 : 18),
          ),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            if (body != null && body.isNotEmpty)
              Text(
                uiBidi(body),
                style: AppTheme.textStyle(
                  context,
                  fontSize: 15,
                  color: textColor,
                  height: 1.35,
                ),
              ),
            if (message.attachmentPath != null)
              Padding(
                padding: EdgeInsetsDirectional.only(
                  top: (body != null && body.isNotEmpty) ? AppSpacing.xs : 0,
                ),
                child: _AttachmentThumb(
                  message: message,
                  textColor: textColor,
                  iconColor: metaColor,
                ),
              ),
            if (created != null)
              Padding(
                padding: const EdgeInsets.only(top: AppSpacing.xs),
                child: Text(
                  _formatDate(created, (l) => DateFormat.jm(l)),
                  style: AppTheme.textStyle(
                    context,
                    fontSize: 11,
                    color: metaColor,
                  ),
                ),
              ),
          ],
        ),
      ),
    );
  }
}

/// Attachments are private: they are fetched from the API with the user's
/// token, never from a public URL.
class _AttachmentThumb extends StatelessWidget {
  const _AttachmentThumb({
    required this.message,
    required this.textColor,
    required this.iconColor,
  });

  final BookingMessage message;
  final Color textColor;
  final Color iconColor;

  static const double _width = 200;
  static const double _height = 150;

  @override
  Widget build(BuildContext context) {
    final url =
        '${ApiUrls.bookingMessages(message.bookingId)}/${message.id}/attachment';
    final headers = context.read<AuthTokenService>().authHeaders;

    final fallback = Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(Icons.image_outlined, size: 18, color: iconColor),
        const SizedBox(width: AppSpacing.xs),
        Flexible(
          child: Text(
            context.tr('chat.photo.attached'),
            style: TextStyle(color: textColor),
          ),
        ),
      ],
    );

    return Semantics(
      button: true,
      label: context.tr('chat.photo.enlarge'),
      child: GestureDetector(
        onTap: () => showDialog<void>(
          context: context,
          builder: (_) => _PhotoDialog(url: url, headers: headers),
        ),
        child: ClipRRect(
          borderRadius: BorderRadius.circular(AppRadius.md),
          child: CachedNetworkImage(
            imageUrl: url,
            httpHeaders: headers,
            width: _width,
            height: _height,
            fit: BoxFit.cover,
            placeholder: (_, _) => const SizedBox(
              width: _width,
              height: _height,
              child: Center(child: CircularProgressIndicator(strokeWidth: 2.4)),
            ),
            errorWidget: (_, _, _) => fallback,
          ),
        ),
      ),
    );
  }
}

class _PhotoDialog extends StatelessWidget {
  const _PhotoDialog({required this.url, required this.headers});

  final String url;
  final Map<String, String> headers;

  @override
  Widget build(BuildContext context) {
    return Dialog(
      backgroundColor: AppColors.textPrimary,
      insetPadding: const EdgeInsets.all(AppSpacing.md),
      clipBehavior: Clip.antiAlias,
      child: Stack(
        children: [
          Positioned.fill(
            child: InteractiveViewer(
              child: CachedNetworkImage(
                imageUrl: url,
                httpHeaders: headers,
                fit: BoxFit.contain,
                placeholder: (_, _) =>
                    const Center(child: CircularProgressIndicator()),
                errorWidget: (_, _, _) => const Center(
                  child: Icon(
                    Icons.broken_image_outlined,
                    color: AppColors.white,
                    size: 48,
                  ),
                ),
              ),
            ),
          ),
          PositionedDirectional(
            top: 0,
            end: 0,
            child: IconButton(
              tooltip: context.tr('common.close'),
              icon: const Icon(Icons.close, color: AppColors.white),
              onPressed: () => context.popOnce(),
            ),
          ),
        ],
      ),
    );
  }
}

class _Composer extends StatelessWidget {
  const _Composer({
    required this.controller,
    required this.attachment,
    required this.isSending,
    required this.onAttach,
    required this.onRemoveAttachment,
    required this.onSend,
  });

  final TextEditingController controller;
  final File? attachment;
  final bool isSending;
  final VoidCallback onAttach;
  final VoidCallback onRemoveAttachment;
  final VoidCallback onSend;

  @override
  Widget build(BuildContext context) {
    final photo = attachment;

    OutlineInputBorder fieldBorder(Color color, [double width = 1]) =>
        OutlineInputBorder(
          borderRadius: BorderRadius.circular(AppRadius.pill),
          borderSide: BorderSide(color: color, width: width),
        );

    return Container(
      decoration: const BoxDecoration(
        color: AppColors.white,
        border: Border(top: BorderSide(color: AppColors.border)),
      ),
      child: SafeArea(
        top: false,
        minimum: const EdgeInsets.all(AppSpacing.sm),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            if (photo != null)
              Container(
                margin: const EdgeInsets.only(bottom: AppSpacing.sm),
                padding: const EdgeInsets.all(AppSpacing.sm),
                decoration: BoxDecoration(
                  color: AppColors.surfaceSoft,
                  borderRadius: BorderRadius.circular(AppRadius.control),
                  border: Border.all(color: AppColors.border),
                ),
                child: Row(
                  children: [
                    ClipRRect(
                      borderRadius: BorderRadius.circular(AppRadius.md),
                      child: Image.file(
                        photo,
                        width: 56,
                        height: 56,
                        fit: BoxFit.cover,
                        errorBuilder: (context, error, stackTrace) => Container(
                          width: 56,
                          height: 56,
                          color: AppColors.border,
                          child: const Icon(Icons.broken_image_outlined),
                        ),
                      ),
                    ),
                    const SizedBox(width: AppSpacing.md),
                    Expanded(child: Text(context.tr('chat.photo.ready'))),
                    IconButton(
                      tooltip: context.tr('chat.photo.remove'),
                      icon: const Icon(Icons.close),
                      onPressed: isSending ? null : onRemoveAttachment,
                    ),
                  ],
                ),
              ),
            Row(
              crossAxisAlignment: CrossAxisAlignment.end,
              children: [
                IconButton(
                  tooltip: context.tr('chat.photo.attach'),
                  icon: const Icon(
                    Icons.image_outlined,
                    color: AppColors.primary,
                  ),
                  onPressed: isSending ? null : onAttach,
                ),
                Expanded(
                  child: TextField(
                    controller: controller,
                    readOnly: isSending,
                    minLines: 1,
                    maxLines: 4,
                    keyboardType: TextInputType.multiline,
                    textCapitalization: TextCapitalization.sentences,
                    decoration: InputDecoration(
                      hintText: context.tr('chat.input.hint'),
                      filled: true,
                      fillColor: AppColors.background,
                      contentPadding: const EdgeInsets.symmetric(
                        horizontal: AppSpacing.lg,
                        vertical: AppSpacing.md,
                      ),
                      border: fieldBorder(AppColors.border),
                      enabledBorder: fieldBorder(AppColors.border),
                      focusedBorder: fieldBorder(AppColors.primary, 1.5),
                    ),
                  ),
                ),
                const SizedBox(width: AppSpacing.xs),
                ValueListenableBuilder<TextEditingValue>(
                  valueListenable: controller,
                  builder: (context, value, _) {
                    final canSend =
                        !isSending &&
                        (value.text.trim().isNotEmpty || photo != null);
                    return IconButton.filled(
                      tooltip: context.tr('common.send'),
                      onPressed: canSend ? onSend : null,
                      style: IconButton.styleFrom(
                        backgroundColor: AppColors.primary,
                        foregroundColor: AppColors.white,
                        disabledBackgroundColor: AppColors.surfaceSoft,
                        disabledForegroundColor: AppColors.textSecondary,
                        fixedSize: const Size(48, 48),
                      ),
                      icon: isSending
                          ? SizedBox(
                              height: 20,
                              width: 20,
                              child: CircularProgressIndicator(
                                strokeWidth: 2.4,
                                color: AppColors.primary,
                                semanticsLabel: context.tr('chat.sending'),
                              ),
                            )
                          : const Icon(Icons.send, size: 20),
                    );
                  },
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

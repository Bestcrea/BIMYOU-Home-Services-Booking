import 'dart:io';

import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';
import 'package:intl/intl.dart';
import 'package:provider/provider.dart';

import '../../models/message.dart';
import '../../services/auth_service.dart';
import '../../services/message_service.dart';
import '../../l10n/l10n.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../../utils/components/initials_avatar.dart';
import '../../utils/components/confirm_dialog.dart';
import '../../utils/components/state_views.dart';
import '../../../shared/ui/ui_kit.dart';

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
  bool _loaded = false;
  String? _sendError;

  /// True while the photo picker or its confirmation is open, so a second tap
  /// cannot stack another one.
  bool _attaching = false;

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
    final service = context.read<MessageService>();
    await service.loadMessages(widget.bookingId);
    if (!mounted) return;
    setState(() => _loaded = true);
  }

  /// The list is reversed (newest at the bottom, anchored above the keyboard),
  /// so the newest message sits at scroll offset 0.
  void _scrollToNewest() {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!_scrollController.hasClients) return;
      _scrollController.animateTo(
        0,
        duration: const Duration(milliseconds: 250),
        curve: Curves.easeOut,
      );
    });
  }

  Future<void> _send() async {
    final service = context.read<MessageService>();
    final text = _bodyController.text.trim();
    if (text.isEmpty || service.isSending) return;

    setState(() => _sendError = null);
    final ok = await service.sendMessage(body: text);
    if (!mounted) return;

    if (ok) {
      // Only clear the field once the server has the message, so a failed
      // send never loses what was typed.
      _bodyController.clear();
      _scrollToNewest();
    } else {
      setState(
        () => _sendError = service.sendError ?? context.tr('chat.sendFailed'),
      );
    }
  }

  Future<void> _attach() async {
    final service = context.read<MessageService>();
    if (service.isSending || _attaching) return;
    setState(() => _attaching = true);

    XFile? picked;
    try {
      try {
        picked = await ImagePicker().pickImage(
          source: ImageSource.gallery,
          imageQuality: 85,
        );
      } catch (_) {
        if (!mounted) return;
        setState(() => _sendError = context.tr('chat.photo.openFailed'));
        return;
      }
      if (picked == null || !mounted) return;

      final confirmed = await showConfirmDialog(
        context,
        title: context.tr('chat.photo.confirmTitle'),
        message: context.tr('chat.photo.confirmMessage'),
        confirmLabel: context.tr('chat.photo.confirmAction'),
      );
      if (!confirmed || !mounted) return;
    } finally {
      if (mounted) setState(() => _attaching = false);
    }

    // `picked` is non-null here: every null/unmounted path above returns.
    final photo = picked;

    setState(() => _sendError = null);
    final ok = await service.sendMessage(attachment: File(photo.path));
    if (!mounted) return;

    if (ok) {
      _scrollToNewest();
    } else {
      setState(
        () => _sendError =
            service.sendError ?? context.tr('chat.photo.sendFailed'),
      );
    }
  }

  /// Oldest first, whatever order the server returned them in.
  List<BookingMessage> _chronological(List<BookingMessage> messages) {
    final sorted = [...messages];
    sorted.sort((a, b) {
      final ca = a.createdAt;
      final cb = b.createdAt;
      if (ca != null && cb != null) {
        final byTime = ca.compareTo(cb);
        if (byTime != 0) return byTime;
      }
      return a.id.compareTo(b.id);
    });
    return sorted;
  }

  /// Messages interleaved with a [DateTime] marker (midnight) at each new day.
  List<Object> _withDayMarkers(List<BookingMessage> messages) {
    final entries = <Object>[];
    DateTime? lastDay;
    for (final m in messages) {
      final created = m.createdAt;
      if (created != null) {
        final day = DateTime(created.year, created.month, created.day);
        if (lastDay != day) {
          entries.add(day);
          lastDay = day;
        }
      }
      entries.add(m);
    }
    return entries;
  }

  @override
  Widget build(BuildContext context) {
    final service = context.watch<MessageService>();
    final myId = context.watch<AuthService>().currentUser?.id;

    // The service keeps the last conversation it loaded; never show another one.
    final isThisChat = service.bookingId == widget.bookingId;
    final messages = isThisChat
        ? _chronological(service.messages)
        : const <BookingMessage>[];
    final entries = _withDayMarkers(messages);

    final Widget list;
    if ((!_loaded || service.isLoading) && messages.isEmpty) {
      list = const LoadingView();
    } else if (service.error != null && messages.isEmpty) {
      list = ErrorRetryView(
        message: service.error!,
        onRetry: _load,
        refreshable: true,
      );
    } else if (messages.isEmpty) {
      list = EmptyStateView(
        icon: Icons.chat_bubble_outline,
        title: context.tr('chat.empty.title'),
        message: context.tr('chat.empty.message', {
          'name': widget.counterpartName,
        }),
        onRefresh: _load,
      );
    } else {
      list = ListView.builder(
        reverse: true,
        controller: _scrollController,
        keyboardDismissBehavior: ScrollViewKeyboardDismissBehavior.onDrag,
        padding: const EdgeInsets.all(AppSpacing.lg),
        itemCount: entries.length,
        itemBuilder: (context, i) {
          final entry = entries[entries.length - 1 - i];
          if (entry is DateTime) return _DayHeader(day: entry);
          final message = entry as BookingMessage;
          return _MessageBubble(
            message: message,
            isMine: message.senderId == myId,
          );
        },
      );
    }

    final sending = service.isSending;

    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        titleSpacing: 0,
        title: Row(
          children: [
            InitialsAvatar(name: widget.counterpartName, radius: 18),
            const SizedBox(width: AppSpacing.sm),
            Expanded(
              child: Text(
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
          Expanded(child: list),
          if (_sendError != null)
            Semantics(
              liveRegion: true,
              child: Container(
                color: AppColors.danger.withValues(alpha: 0.08),
                padding: const EdgeInsetsDirectional.only(start: AppSpacing.lg),
                child: Row(
                  children: [
                    const Icon(
                      Icons.error_outline,
                      color: AppColors.danger,
                      size: 20,
                    ),
                    const SizedBox(width: AppSpacing.sm),
                    Expanded(
                      child: Padding(
                        padding: const EdgeInsets.symmetric(
                          vertical: AppSpacing.sm,
                        ),
                        child: Text(
                          _sendError!,
                          style: const TextStyle(color: AppColors.danger),
                        ),
                      ),
                    ),
                    IconButton(
                      tooltip: context.tr('common.close'),
                      icon: const Icon(Icons.close, size: 20),
                      onPressed: () => setState(() => _sendError = null),
                    ),
                  ],
                ),
              ),
            ),
          if (sending) const LinearProgressIndicator(minHeight: 2),
          Container(
            decoration: const BoxDecoration(
              color: AppColors.white,
              border: Border(top: BorderSide(color: AppColors.border)),
            ),
            child: SafeArea(
              top: false,
              child: Padding(
                padding: const EdgeInsets.symmetric(
                  horizontal: AppSpacing.sm,
                  vertical: AppSpacing.sm,
                ),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.end,
                  children: [
                    IconButton(
                      tooltip: context.tr('chat.attach'),
                      color: AppColors.primary,
                      icon: const Icon(Icons.attach_file),
                      onPressed: (sending || _attaching || !isThisChat)
                          ? null
                          : _attach,
                    ),
                    Expanded(
                      child: TextField(
                        controller: _bodyController,
                        readOnly: sending,
                        minLines: 1,
                        maxLines: 4,
                        keyboardType: TextInputType.multiline,
                        textCapitalization: TextCapitalization.sentences,
                        textAlign: TextAlign.start,
                        decoration: InputDecoration(
                          hintText: context.tr('chat.input.hint'),
                          filled: true,
                          fillColor: AppColors.background,
                          contentPadding: const EdgeInsets.symmetric(
                            horizontal: AppSpacing.lg,
                            vertical: AppSpacing.md,
                          ),
                          border: _inputBorder(AppColors.border),
                          enabledBorder: _inputBorder(AppColors.border),
                          focusedBorder: _inputBorder(AppColors.primary, 1.5),
                        ),
                      ),
                    ),
                    const SizedBox(width: AppSpacing.xs),
                    ValueListenableBuilder<TextEditingValue>(
                      valueListenable: _bodyController,
                      builder: (context, value, _) {
                        final canSend =
                            value.text.trim().isNotEmpty &&
                            !sending &&
                            isThisChat;
                        return IconButton.filled(
                          tooltip: context.tr('chat.send'),
                          onPressed: canSend ? _send : null,
                          style: IconButton.styleFrom(
                            backgroundColor: AppColors.primary,
                            foregroundColor: AppColors.white,
                            disabledBackgroundColor: AppColors.primary
                                .withValues(alpha: 0.35),
                            disabledForegroundColor: AppColors.white,
                            minimumSize: const Size(48, 48),
                          ),
                          // The paper plane points toward the end of the line:
                          // it mirrors in right-to-left layouts.
                          icon: const Icon(
                            Icons.send_rounded,
                          ),
                        );
                      },
                    ),
                  ],
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  static OutlineInputBorder _inputBorder(Color color, [double width = 1]) =>
      OutlineInputBorder(
        borderRadius: BorderRadius.circular(AppRadius.pill),
        borderSide: BorderSide(color: color, width: width),
      );
}

class _DayHeader extends StatelessWidget {
  const _DayHeader({required this.day});

  final DateTime day;

  String _label(BuildContext context) {
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    final diff = today.difference(day).inDays;
    if (diff == 0) return context.tr('chat.day.today');
    if (diff == 1) return context.tr('chat.day.yesterday');
    return DateFormat.yMMMd(L10n.formatLocale).format(day);
  }

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: AppSpacing.md),
      child: Center(
        child: Container(
          padding: const EdgeInsets.symmetric(
            horizontal: AppSpacing.md,
            vertical: AppSpacing.xs,
          ),
          decoration: BoxDecoration(
            color: AppColors.blueTint,
            borderRadius: BorderRadius.circular(AppRadius.pill),
          ),
          child: Text(
            _label(context),
            style: const TextStyle(
              color: AppColors.textSecondary,
              fontSize: 12,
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
    final textColor = isMine ? AppColors.white : AppColors.navy;
    final mutedColor = isMine
        ? AppColors.white.withValues(alpha: 0.8)
        : AppColors.textSecondary;
    final body = message.body ?? '';
    final hasBody = body.isNotEmpty;
    final hasAttachment = (message.attachmentPath ?? '').isNotEmpty;
    final created = message.createdAt;

    const radius = Radius.circular(AppRadius.card);
    const tail = Radius.circular(6);

    // Own messages sit at the end of the line and the tail points to the end;
    // both flip automatically in right-to-left layouts.
    return Align(
      alignment: isMine
          ? AlignmentDirectional.centerEnd
          : AlignmentDirectional.centerStart,
      child: Container(
        margin: const EdgeInsets.symmetric(vertical: AppSpacing.xs),
        padding: const EdgeInsets.symmetric(
          horizontal: 14,
          vertical: AppSpacing.sm + 2,
        ),
        constraints: BoxConstraints(
          maxWidth: MediaQuery.sizeOf(context).width * 0.78,
        ),
        decoration: BoxDecoration(
          color: isMine ? AppColors.primary : AppColors.white,
          borderRadius: BorderRadiusDirectional.only(
            topStart: radius,
            topEnd: radius,
            bottomStart: isMine ? radius : tail,
            bottomEnd: isMine ? tail : radius,
          ),
          border: isMine ? null : Border.all(color: AppColors.border),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisSize: MainAxisSize.min,
          children: [
            if (hasBody)
              Text(
                uiBidi(body),
                style: AppTheme.textStyle(
                  context,
                  fontSize: 15,
                  color: textColor,
                  height: 1.35,
                ),
              ),
            if (hasAttachment)
              Padding(
                padding: EdgeInsets.only(top: hasBody ? AppSpacing.sm : 0),
                child: Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: AppSpacing.sm + 2,
                    vertical: AppSpacing.sm,
                  ),
                  decoration: BoxDecoration(
                    color: isMine
                        ? AppColors.white.withValues(alpha: 0.14)
                        : AppColors.white,
                    borderRadius: BorderRadius.circular(AppRadius.md),
                    border: Border.all(
                      color: isMine
                          ? AppColors.white.withValues(alpha: 0.3)
                          : AppColors.border,
                    ),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(
                        Icons.image_outlined,
                        size: 18,
                        color: isMine ? AppColors.white : AppColors.gold,
                      ),
                      const SizedBox(width: AppSpacing.sm),
                      Flexible(
                        child: Text(
                          context.tr('chat.attachment'),
                          style: TextStyle(color: textColor, fontSize: 13),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            if (created != null)
              Padding(
                padding: const EdgeInsets.only(top: AppSpacing.xs),
                child: Text(
                  DateFormat.jm(L10n.formatLocale).format(created),
                  style: TextStyle(fontSize: 11, color: mutedColor),
                ),
              ),
          ],
        ),
      ),
    );
  }
}

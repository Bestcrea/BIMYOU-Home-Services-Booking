import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../pro/themes/agent_colors.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import '../shared_strings.dart';
import 'chat_models.dart';
import '../ui/ui_kit.dart';

/// "Agent immobilier", "Professionnel"… for the line under a name.
String chatKindLabel(BuildContext context, ChatPerson person) {
  final key = switch (person.kind) {
    'agent' => 'chat.kind.agent',
    'professional' => 'chat.kind.professional',
    _ => 'chat.kind.client',
  };
  final label = st(context, key);
  final detail = person.detail;
  return detail.isEmpty ? label : '$label · $detail';
}

String _two(int value) => value.toString().padLeft(2, '0');

/// 14:05, never throws even if the locale data is not loaded.
String chatTimeLabel(DateTime date) => '${_two(date.hour)}:${_two(date.minute)}';

/// "12 March 2027" in the user's language; falls back to dd/MM/yyyy.
String chatDayLabel(String locale, DateTime date) {
  try {
    return DateFormat.yMMMMd(locale).format(date);
  } catch (_) {
    return '${_two(date.day)}/${_two(date.month)}/${date.year}';
  }
}

/// Last activity of a conversation: the time today, "dd/MM" this year,
/// "dd/MM/yy" before that.
String chatLastActivity(DateTime? date) {
  if (date == null) return '';
  final now = DateTime.now();
  if (date.year == now.year && date.month == now.month && date.day == now.day) {
    return chatTimeLabel(date);
  }
  if (date.year == now.year) return '${_two(date.day)}/${_two(date.month)}';
  return '${_two(date.day)}/${_two(date.month)}/${_two(date.year % 100)}';
}

/// Round avatar: the photo, or the initial on a soft tint that tells the kind
/// of person apart (client blue, professional gold, agent green).
class ChatAvatar extends StatelessWidget {
  const ChatAvatar({super.key, required this.person, this.radius = 24});

  final ChatPerson? person;
  final double radius;

  (Color, Color) get _tint {
    switch (person?.kind) {
      case 'agent':
        return (AgentColors.primary, AgentColors.soft);
      case 'professional':
        return (AppColors.gold, AppColors.goldSoft);
      default:
        return (AppColors.primary, AppColors.blueTint);
    }
  }

  @override
  Widget build(BuildContext context) {
    final (fg, bg) = _tint;
    final url = person?.avatarUrl;
    final initial = Text(
      person?.initial ?? '?',
      style: AppTheme.textStyle(
        context,
        color: fg,
        fontWeight: FontWeight.w800,
        fontSize: radius * 0.8,
      ),
    );
    return CircleAvatar(
      radius: radius,
      backgroundColor: bg,
      foregroundImage: (url != null && url.isNotEmpty) ? NetworkImage(url) : null,
      onForegroundImageError: (url != null && url.isNotEmpty) ? (_, _) {} : null,
      child: initial,
    );
  }
}

/// Day separator of a thread ("12 mars 2027") as a small grey pill.
class ChatDayPill extends StatelessWidget {
  const ChatDayPill({super.key, required this.text});

  final String text;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 12),
      child: Center(
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
          decoration: BoxDecoration(
            color: AppColors.blueTint,
            borderRadius: BorderRadius.circular(AppRadius.pill),
          ),
          child: Text(
            text,
            style: AppTheme.textStyle(
              context,
              fontSize: 12,
              fontWeight: FontWeight.w600,
              color: AppColors.textSecondary,
            ),
          ),
        ),
      ),
    );
  }
}

/// One message bubble, with its time, the picture if any and the "seen" mark.
class ChatBubble extends StatelessWidget {
  const ChatBubble({
    super.key,
    required this.message,
    required this.imageHeaders,
    required this.seen,
  });

  final ChatMsg message;
  final Map<String, String> imageHeaders;
  final bool seen;

  @override
  Widget build(BuildContext context) {
    final mine = message.isMine;
    final background = mine ? AppColors.primary : AppColors.white;
    final foreground = mine ? AppColors.white : AppColors.navy;
    final body = message.body;
    final attachment = message.attachmentUrl;
    final time = message.createdAt == null ? '' : chatTimeLabel(message.createdAt!);

    return Align(
      alignment: mine ? AlignmentDirectional.centerEnd : AlignmentDirectional.centerStart,
      child: ConstrainedBox(
        constraints: BoxConstraints(
          maxWidth: MediaQuery.of(context).size.width * 0.78,
        ),
        child: Column(
          crossAxisAlignment: mine ? CrossAxisAlignment.end : CrossAxisAlignment.start,
          children: [
            Container(
              margin: const EdgeInsets.symmetric(vertical: 3),
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
              decoration: BoxDecoration(
                color: background,
                border: mine ? null : Border.all(color: AppColors.border),
                borderRadius: BorderRadiusDirectional.only(
                  topStart: const Radius.circular(18),
                  topEnd: const Radius.circular(18),
                  bottomStart: Radius.circular(mine ? 18 : 4),
                  bottomEnd: Radius.circular(mine ? 4 : 18),
                ),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisSize: MainAxisSize.min,
                children: [
                  if (attachment != null)
                    Padding(
                      padding: EdgeInsets.only(
                        bottom: (body != null && body.isNotEmpty) ? 6 : 0,
                      ),
                      child: GestureDetector(
                        onTap: () => _openImage(context, attachment),
                        child: ClipRRect(
                          borderRadius: BorderRadius.circular(10),
                          child: Image.network(
                            attachment,
                            headers: imageHeaders,
                            width: 220,
                            fit: BoxFit.cover,
                            errorBuilder: (_, _, _) => SizedBox(
                              width: 220,
                              height: 80,
                              child: Center(
                                child: Icon(Icons.broken_image_outlined, color: foreground),
                              ),
                            ),
                          ),
                        ),
                      ),
                    ),
                  if (body != null && body.isNotEmpty)
                    Text(
                      uiBidi(body),
                      style: AppTheme.textStyle(
                        context,
                        color: foreground,
                        fontSize: 15,
                        height: 1.35,
                      ),
                    ),
                ],
              ),
            ),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 4),
              child: Text(
                seen && mine ? '$time · ${st(context, 'chat.seen')}' : time,
                style: const TextStyle(
                  fontSize: 11,
                  color: AppColors.textSecondary,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  void _openImage(BuildContext context, String url) {
    showDialog<void>(
      context: context,
      builder: (dialogContext) => Dialog(
        backgroundColor: Colors.black,
        insetPadding: const EdgeInsets.all(12),
        child: Stack(
          children: [
            InteractiveViewer(
              child: Image.network(url, headers: imageHeaders, fit: BoxFit.contain),
            ),
            PositionedDirectional(
              top: 4,
              end: 4,
              child: IconButton(
                icon: const Icon(Icons.close, color: Colors.white),
                onPressed: () => Navigator.of(dialogContext).pop(),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

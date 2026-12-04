/// The other person of a conversation (`ChatPersonResource`). `kind` is
/// `client`, `professional` or `agent`.
class ChatPerson {
  ChatPerson({
    required this.id,
    required this.name,
    this.avatarUrl,
    this.kind = 'client',
    this.subtitle,
    this.city,
  });

  final int id;
  final String name;
  final String? avatarUrl;
  final String kind;
  final String? subtitle;
  final String? city;

  /// "Agency · City", or whichever of the two exists.
  String get detail {
    final parts = <String>[];
    if (subtitle != null && subtitle!.trim().isNotEmpty) parts.add(subtitle!);
    if (city != null && city!.trim().isNotEmpty) parts.add(city!);
    return parts.join(' · ');
  }

  String get initial {
    final trimmed = name.trim();
    return trimmed.isEmpty ? '?' : trimmed.substring(0, 1).toUpperCase();
  }

  factory ChatPerson.fromJson(Map<String, dynamic> json) {
    return ChatPerson(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: json['name'] as String? ?? '',
      avatarUrl: json['avatar_url'] as String?,
      kind: json['kind'] as String? ?? 'client',
      subtitle: json['subtitle'] as String?,
      city: json['city'] as String?,
    );
  }
}

DateTime? _date(Object? value) =>
    value is String ? DateTime.tryParse(value)?.toLocal() : null;

/// One line of the inbox (`ConversationResource`).
class ChatConversation {
  ChatConversation({
    required this.id,
    required this.person,
    this.lastBody,
    this.lastHasAttachment = false,
    this.lastIsMine = false,
    this.lastAt,
    this.unread = 0,
  });

  final int id;
  final ChatPerson? person;
  final String? lastBody;
  final bool lastHasAttachment;
  final bool lastIsMine;
  final DateTime? lastAt;
  final int unread;

  factory ChatConversation.fromJson(Map<String, dynamic> json) {
    final person = json['person'];
    final last = json['last_message'];
    return ChatConversation(
      id: (json['id'] as num?)?.toInt() ?? 0,
      person: person is Map<String, dynamic> ? ChatPerson.fromJson(person) : null,
      lastBody: last is Map<String, dynamic> ? last['body'] as String? : null,
      lastHasAttachment:
          last is Map<String, dynamic> && last['has_attachment'] == true,
      lastIsMine: last is Map<String, dynamic> && last['is_mine'] == true,
      lastAt: _date(json['last_message_at']),
      unread: (json['unread_count'] as num?)?.toInt() ?? 0,
    );
  }
}

/// One message of a conversation (`ChatMessageResource`).
class ChatMsg {
  ChatMsg({
    required this.id,
    required this.isMine,
    this.body,
    this.attachmentUrl,
    this.readAt,
    this.createdAt,
  });

  final int id;
  final bool isMine;
  final String? body;
  final String? attachmentUrl;
  final DateTime? readAt;
  final DateTime? createdAt;

  factory ChatMsg.fromJson(Map<String, dynamic> json) {
    return ChatMsg(
      id: (json['id'] as num?)?.toInt() ?? 0,
      isMine: json['is_mine'] == true,
      body: json['body'] as String?,
      attachmentUrl: json['attachment_url'] as String?,
      readAt: _date(json['read_at']),
      createdAt: _date(json['created_at']),
    );
  }
}

import 'package:bimyou_client/l10n/strings/onboarding.dart';
import 'package:bimyou_client/pro/l10n/strings/agent.dart';
import 'package:bimyou_client/shared/chat/chat_models.dart';
import 'package:bimyou_client/shared/shared_strings.dart';
import 'package:bimyou_client/shared/widgets/mini_bar_chart.dart';
import 'package:bimyou_client/shared/widgets/period_filter.dart';
import 'package:flutter_test/flutter_test.dart';

Set<String> _placeholders(String text) =>
    RegExp(r'\{(\w+)\}').allMatches(text).map((m) => m.group(1)!).toSet();

void _checkParity(String name, Map<String, Map<String, String>> table) {
  expect(table, isNotEmpty, reason: name);
  table.forEach((key, texts) {
    expect(texts.keys.toSet(), {'ar', 'fr', 'en'}, reason: '$name/$key');
    for (final entry in texts.entries) {
      expect(entry.value.trim(), isNotEmpty, reason: '$name/$key/${entry.key}');
    }
    expect(_placeholders(texts['ar']!), _placeholders(texts['en']!), reason: '$name/$key ar');
    expect(_placeholders(texts['fr']!), _placeholders(texts['en']!), reason: '$name/$key fr');
  });
}

void main() {
  group('translations', () {
    test('shared strings have ar, fr and en with the same placeholders', () {
      _checkParity('shared', sharedStrings);
    });

    test('agent strings (pro side) have ar, fr and en', () {
      _checkParity('agent', agentStrings);
    });

    test('onboarding strings (client side) have ar, fr and en', () {
      _checkParity('onboarding', onboardingStrings);
    });

    test('stFor falls back to English, then to the key, and fills placeholders', () {
      expect(stFor('fr', 'chat.title'), 'Messages');
      expect(stFor('xx', 'chat.send'), 'Send');
      expect(stFor('en', 'no.such.key'), 'no.such.key');
    });
  });

  group('chat models', () {
    test('a conversation line is parsed with its unread count', () {
      final conversation = ChatConversation.fromJson({
        'id': 7,
        'person': {
          'id': 3,
          'name': 'Amina Idrissi',
          'kind': 'agent',
          'subtitle': 'Atlas Immo',
          'city': 'Casablanca',
        },
        'last_message': {'body': 'Bonjour', 'is_mine': false, 'has_attachment': false},
        'unread_count': 2,
        'last_message_at': '2027-01-05T10:30:00+00:00',
      });
      expect(conversation.id, 7);
      expect(conversation.unread, 2);
      expect(conversation.person?.initial, 'A');
      expect(conversation.person?.detail, 'Atlas Immo · Casablanca');
      expect(conversation.lastBody, 'Bonjour');
      expect(conversation.lastAt, isNotNull);
    });

    test('a message knows if it is mine and reads its attachment', () {
      final message = ChatMsg.fromJson({
        'id': 12,
        'is_mine': true,
        'body': null,
        'attachment_url': 'https://bimyou.ma/api/v1/chat/conversations/1/messages/12/attachment',
        'read_at': '2027-01-05T10:31:00+00:00',
      });
      expect(message.isMine, isTrue);
      expect(message.attachmentUrl, isNotNull);
      expect(message.readAt, isNotNull);
    });

    test('missing fields never throw', () {
      final conversation = ChatConversation.fromJson(<String, dynamic>{});
      expect(conversation.id, 0);
      expect(conversation.person, isNull);
      expect(conversation.unread, 0);
    });
  });

  group('statistics helpers', () {
    test('period selection builds the API query', () {
      expect(PeriodSelection.month.toQuery(), {'period': 'month'});
      expect(
        PeriodSelection('custom', from: DateTime(2027, 1, 5), to: DateTime(2027, 2, 1)).toQuery(),
        {'period': 'custom', 'from': '2027-01-05', 'to': '2027-02-01'},
      );
    });

    test('chart points are read from the series of the API', () {
      final points = ChartPoint.listFrom([
        {'label': '01/02', 'value': 3},
        {'label': '02/02', 'value': '4'},
        'garbage',
      ]);
      expect(points.length, 2);
      expect(points[1].value, 4);
      expect(ChartPoint.listFrom(null), isEmpty);
    });
  });
}

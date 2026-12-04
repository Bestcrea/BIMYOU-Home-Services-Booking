import 'package:flutter/material.dart';

import '../shared_strings.dart';

String _two(int value) => value.toString().padLeft(2, '0');

String _iso(DateTime date) => '${date.year}-${_two(date.month)}-${_two(date.day)}';

String _short(DateTime date) => '${_two(date.day)}/${_two(date.month)}/${date.year}';

/// Period the statistics are computed for: today, this month, this year or a
/// custom range. Matches the `period`, `from` and `to` parameters of the API.
class PeriodSelection {
  const PeriodSelection(this.key, {this.from, this.to});

  static const PeriodSelection month = PeriodSelection('month');

  /// `today`, `month`, `year` or `custom`.
  final String key;
  final DateTime? from;
  final DateTime? to;

  Map<String, String> toQuery() {
    final query = <String, String>{'period': key};
    if (key == 'custom' && from != null && to != null) {
      query['from'] = _iso(from!);
      query['to'] = _iso(to!);
    }
    return query;
  }
}

/// Row of chips to pick the period; "custom" opens a date-range picker.
class PeriodFilterBar extends StatelessWidget {
  const PeriodFilterBar({
    super.key,
    required this.value,
    required this.onChanged,
  });

  final PeriodSelection value;
  final ValueChanged<PeriodSelection> onChanged;

  static const List<String> _keys = <String>['today', 'month', 'year', 'custom'];

  Future<void> _pickRange(BuildContext context) async {
    final now = DateTime.now();
    final picked = await showDateRangePicker(
      context: context,
      firstDate: DateTime(now.year - 5),
      lastDate: now,
      initialDateRange: (value.from != null && value.to != null)
          ? DateTimeRange(start: value.from!, end: value.to!)
          : DateTimeRange(start: now.subtract(const Duration(days: 29)), end: now),
    );
    if (picked == null) return;
    onChanged(PeriodSelection('custom', from: picked.start, to: picked.end));
  }

  @override
  Widget build(BuildContext context) {
    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      child: Row(
        children: [
          for (final key in _keys)
            Padding(
              padding: const EdgeInsetsDirectional.only(end: 8),
              child: ChoiceChip(
                label: Text(
                  key == 'custom' && value.key == 'custom' && value.from != null && value.to != null
                      ? '${_short(value.from!)} – ${_short(value.to!)}'
                      : st(context, 'period.$key'),
                ),
                selected: value.key == key,
                onSelected: (_) {
                  if (key == 'custom') {
                    _pickRange(context);
                  } else if (value.key != key) {
                    onChanged(PeriodSelection(key));
                  }
                },
              ),
            ),
        ],
      ),
    );
  }
}

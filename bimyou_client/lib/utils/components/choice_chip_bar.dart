import 'package:flutter/material.dart';

import '../../shared/ui/ui_kit.dart';

/// Horizontally scrolling single-select filter pills ("All", categories,
/// statuses...). Same look in every list of the app (see [UiFilterChips]).
class ChoiceChipBar extends StatelessWidget {
  const ChoiceChipBar({
    super.key,
    required this.labels,
    required this.selectedIndex,
    required this.onSelected,
    this.counts,
  });

  final List<String> labels;
  final int selectedIndex;
  final ValueChanged<int> onSelected;
  final List<int>? counts;

  @override
  Widget build(BuildContext context) => UiFilterChips(
    labels: labels,
    selectedIndex: selectedIndex,
    onSelected: onSelected,
    counts: counts,
  );
}

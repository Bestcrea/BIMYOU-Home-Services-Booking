import 'package:flutter/material.dart';

import '../../l10n/l10n.dart';
import '../../models/booking.dart';
import '../../themes/colors.dart';
import '../../shared/ui/ui_kit.dart';

/// Booking status pill. The label is always shown, so status never relies on
/// colour alone. The text is `status.labelKey` translated for the current UI
/// language (`status` strings area).
class StatusBadge extends StatelessWidget {
  const StatusBadge({super.key, required this.status});

  final BookingStatus status;

  Color get _color {
    switch (status) {
      case BookingStatus.pending:
        return AppColors.warning;
      case BookingStatus.accepted:
      case BookingStatus.inProgress:
        return AppColors.primary;
      case BookingStatus.completed:
        return AppColors.success;
      case BookingStatus.cancelled:
      case BookingStatus.disputed:
        return AppColors.danger;
    }
  }

  @override
  Widget build(BuildContext context) =>
      UiStatusPill(label: context.tr(status.labelKey), color: _color);
}

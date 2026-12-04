import 'package:flutter/material.dart';

import '../../l10n/l10n.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';

/// Centered spinner for a full-screen loading state.
class LoadingView extends StatelessWidget {
  const LoadingView({super.key});

  @override
  Widget build(BuildContext context) {
    return Center(
      child: CircularProgressIndicator(
        semanticsLabel: context.tr('common.loading'),
      ),
    );
  }
}

/// Lays out a centered message block. With [onRefresh] it also becomes a
/// scrollable page that supports pull-to-refresh, so an empty or failed list
/// can still be refreshed by pulling down. Without it, it is a plain centered
/// block that is safe to place inside another scroll view.
class _CenteredBody extends StatelessWidget {
  const _CenteredBody({required this.children, this.onRefresh});

  final List<Widget> children;
  final Future<void> Function()? onRefresh;

  @override
  Widget build(BuildContext context) {
    final block = Padding(
      padding: const EdgeInsets.all(AppSpacing.xl),
      child: Column(mainAxisSize: MainAxisSize.min, children: children),
    );

    final refresh = onRefresh;
    if (refresh == null) return Center(child: block);

    return RefreshIndicator(
      onRefresh: refresh,
      child: LayoutBuilder(
        builder: (context, constraints) => SingleChildScrollView(
          physics: const AlwaysScrollableScrollPhysics(),
          child: ConstrainedBox(
            constraints: BoxConstraints(
              minHeight: constraints.hasBoundedHeight
                  ? constraints.maxHeight
                  : 0,
            ),
            child: Center(child: block),
          ),
        ),
      ),
    );
  }
}

/// Large icon on a soft round background, shared by the error and empty states.
class _IconBubble extends StatelessWidget {
  const _IconBubble({
    required this.icon,
    required this.color,
    required this.background,
  });

  final IconData icon;
  final Color color;
  final Color background;

  @override
  Widget build(BuildContext context) {
    return Container(
      height: 100,
      width: 100,
      decoration: BoxDecoration(
        color: background.withValues(alpha: 0.5),
        shape: BoxShape.circle,
      ),
      alignment: Alignment.center,
      child: Container(
        height: 72,
        width: 72,
        decoration: BoxDecoration(color: background, shape: BoxShape.circle),
        child: Icon(icon, color: color, size: 34),
      ),
    );
  }
}

/// Error state with a retry action: every screen that can fail shows one of
/// these instead of a silent blank screen. Set [refreshable] when it fills a
/// whole screen so pull-to-refresh works too.
class ErrorRetryView extends StatelessWidget {
  const ErrorRetryView({
    super.key,
    required this.message,
    required this.onRetry,
    this.refreshable = false,
  });

  final String message;
  final Future<void> Function() onRetry;
  final bool refreshable;

  @override
  Widget build(BuildContext context) {
    return _CenteredBody(
      onRefresh: refreshable ? onRetry : null,
      children: [
        const _IconBubble(
          icon: Icons.error_outline,
          color: AppColors.danger,
          background: Color(0x1AAC271F),
        ),
        const SizedBox(height: AppSpacing.md),
        Text(
          message,
          textAlign: TextAlign.center,
          style: const TextStyle(color: AppColors.textSecondary),
        ),
        const SizedBox(height: AppSpacing.lg),
        ElevatedButton(
          onPressed: onRetry,
          style: ElevatedButton.styleFrom(
            minimumSize: const Size(160, AppSpacing.buttonHeight),
          ),
          child: Text(context.tr('common.retry')),
        ),
      ],
    );
  }
}

/// Empty-but-successful state (e.g. no bookings yet). Pass [onRefresh] when it
/// fills a whole screen so pull-to-refresh keeps working.
class EmptyStateView extends StatelessWidget {
  const EmptyStateView({
    super.key,
    required this.message,
    this.title,
    this.icon = Icons.inbox_outlined,
    this.action,
    this.onRefresh,
  });

  final String message;
  final String? title;
  final IconData icon;
  final Widget? action;
  final Future<void> Function()? onRefresh;

  @override
  Widget build(BuildContext context) {
    return _CenteredBody(
      onRefresh: onRefresh,
      children: [
        _IconBubble(
          icon: icon,
          color: AppColors.primary,
          background: AppColors.blueTint,
        ),
        const SizedBox(height: AppSpacing.md),
        if (title != null) ...[
          Text(
            title!,
            textAlign: TextAlign.center,
            style: Theme.of(context).textTheme.titleMedium?.copyWith(
              fontWeight: FontWeight.w800,
              color: AppColors.navy,
            ),
          ),
          const SizedBox(height: AppSpacing.xs),
        ],
        Text(
          message,
          textAlign: TextAlign.center,
          style: const TextStyle(color: AppColors.textSecondary),
        ),
        if (action != null) ...[const SizedBox(height: AppSpacing.lg), action!],
      ],
    );
  }
}

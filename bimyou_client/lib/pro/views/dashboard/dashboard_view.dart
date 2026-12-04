import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../../shared/widgets/fee_info_card.dart';
import '../../helper/money.dart';
import '../../l10n/l10n.dart';
import '../../models/booking.dart';
import '../../services/auth_service.dart';
import '../../services/booking_service.dart';
import '../../services/dashboard_service.dart';
import 'pro_stats_panel.dart';
import '../../services/earnings_service.dart';
import '../../services/profile_service.dart';
import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../utils/components/section_card.dart';
import '../../utils/components/section_title.dart';
import '../../utils/components/state_views.dart';
import '../../utils/components/status_badge.dart';
import '../portfolio/portfolio_view.dart';
import '../properties/my_properties_view.dart';
import '../properties/property_inquiries_view.dart';
import '../requests/booking_detail_view.dart';
import '../services/my_services_view.dart';

/// Welcome card, KPI cards (requests waiting for an
/// answer, active jobs, this month's earnings) and the latest requests. The
/// first load is started by the shell.
class DashboardView extends StatelessWidget {
  const DashboardView({super.key});

  Future<void> _refresh(BuildContext context) async {
    final bookings = context.read<BookingService>();
    final earnings = context.read<EarningsService>();
    final profile = context.read<ProfileService>();
    final dashboard = context.read<DashboardService>();
    await Future.wait([
      bookings.loadJobs(),
      earnings.load(),
      profile.load(),
      dashboard.load(),
    ]);
  }

  @override
  Widget build(BuildContext context) {
    final bookings = context.watch<BookingService>();
    final earnings = context.watch<EarningsService>();
    final stats = context.watch<DashboardService>();
    final userName = context.watch<AuthService>().currentUser?.name.trim();

    if (bookings.isLoading && bookings.jobs.isEmpty) return const LoadingView();
    if (bookings.error != null && bookings.jobs.isEmpty) {
      return ErrorRetryView(
        message: bookings.error!,
        onRetry: () => _refresh(context),
        refreshable: true,
      );
    }

    final now = DateTime.now();
    final waiting = bookings.jobs
        .where((b) => b.status == BookingStatus.pending)
        .length;
    final activeJobs = bookings.jobs
        .where(
          (b) =>
              b.status == BookingStatus.accepted ||
              b.status == BookingStatus.inProgress,
        )
        .length;
    final monthPayout = earnings.items
        .where(
          (p) =>
              p.paidAt != null &&
              p.paidAt!.year == now.year &&
              p.paidAt!.month == now.month,
        )
        .fold<int>(0, (sum, p) => sum + p.payoutAmount);
    final earningsFailed = earnings.error != null && earnings.items.isEmpty;
    // Never show a made-up 0.00 while the figures are still loading or failed.
    final earningsUnavailable =
        earningsFailed || (earnings.isLoading && earnings.items.isEmpty);

    return RefreshIndicator(
      onRefresh: () => _refresh(context),
      child: ListView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsetsDirectional.fromSTEB(
          AppSpacing.page,
          AppSpacing.sm,
          AppSpacing.page,
          AppSpacing.xl,
        ),
        children: [
          _WelcomeCard(name: userName),
          const SizedBox(height: AppSpacing.lg),
          const ProStatsPanel(),
          const SizedBox(height: AppSpacing.lg),
          const FeeInfoCard(margin: EdgeInsets.zero),
          const SizedBox(height: AppSpacing.lg),
          IntrinsicHeight(
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Expanded(
                  child: _StatCard(
                    icon: Icons.mark_email_unread_outlined,
                    label: context.tr('dashboard.stats.awaiting'),
                    value: '$waiting',
                    color: AppColors.warning,
                  ),
                ),
                const SizedBox(width: AppSpacing.md),
                Expanded(
                  child: _StatCard(
                    icon: Icons.build_circle_outlined,
                    label: context.tr('dashboard.stats.active'),
                    value: '$activeJobs',
                    color: AppColors.primary,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(height: AppSpacing.md),
          _StatCard(
            icon: Icons.payments_outlined,
            label: context.tr('dashboard.stats.monthEarnings'),
            value: earningsUnavailable ? '—' : Money.format(monthPayout),
            color: AppColors.success,
            footnote: earningsFailed
                ? context.tr('dashboard.stats.earningsRetry')
                : null,
          ),
          const SizedBox(height: AppSpacing.lg),
          _ProfileProgress(stats: stats),
          _Shortcuts(stats: stats),
          const SizedBox(height: AppSpacing.xl),
          SectionTitle(context.tr('dashboard.recent.title')),
          const SizedBox(height: AppSpacing.md),
          if (bookings.jobs.isEmpty)
            EmptyStateView(
              icon: Icons.assignment_outlined,
              title: context.tr('dashboard.recent.emptyTitle'),
              message: context.tr('requests.list.emptyAll'),
            )
          else
            for (final b in bookings.jobs.take(5))
              Padding(
                padding: const EdgeInsets.only(bottom: AppSpacing.md),
                child: _RecentRequestCard(booking: b),
              ),
        ],
      ),
    );
  }
}

/// Greeting at the top of the home tab.
class _WelcomeCard extends StatelessWidget {
  const _WelcomeCard({required this.name});

  final String? name;

  @override
  Widget build(BuildContext context) {
    final hasName = name != null && name!.isNotEmpty;
    final greeting = hasName
        ? context.tr('dashboard.welcome.greeting', {'name': name})
        : context.tr('dashboard.welcome.greetingAnonymous');

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          greeting,
          maxLines: 2,
          overflow: TextOverflow.ellipsis,
          style: Theme.of(context).textTheme.headlineSmall?.copyWith(
            color: AppColors.navy,
            fontWeight: FontWeight.w800,
          ),
        ),
        const SizedBox(height: AppSpacing.xs),
        Text(
          context.tr('dashboard.welcome.subtitle'),
          style: const TextStyle(color: AppColors.textSecondary, height: 1.4),
        ),
      ],
    );
  }
}

class _RecentRequestCard extends StatelessWidget {
  const _RecentRequestCard({required this.booking});

  final Booking booking;

  @override
  Widget build(BuildContext context) {
    return SectionCard(
      onTap: () => Navigator.of(context).push(
        MaterialPageRoute<void>(
          builder: (_) => BookingDetailView(bookingId: booking.id),
        ),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  booking.category?.name ??
                      context.tr('requests.booking.number', {'id': booking.id}),
                  maxLines: 2,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontWeight: FontWeight.w700),
                ),
                if (booking.address.isNotEmpty) ...[
                  const SizedBox(height: AppSpacing.xs),
                  Text(
                    booking.address,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(color: AppColors.textSecondary),
                  ),
                ],
              ],
            ),
          ),
          const SizedBox(width: AppSpacing.sm),
          Flexible(child: StatusBadge(status: booking.status)),
        ],
      ),
    );
  }
}

class _StatCard extends StatelessWidget {
  const _StatCard({
    required this.icon,
    required this.label,
    required this.value,
    required this.color,
    this.footnote,
  });

  final IconData icon;
  final String label;
  final String value;
  final Color color;
  final String? footnote;

  @override
  Widget build(BuildContext context) {
    return SectionCard(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            height: 36,
            width: 36,
            decoration: BoxDecoration(
              color: color.withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(AppRadius.control),
            ),
            child: Icon(icon, color: color, size: 20),
          ),
          const SizedBox(height: AppSpacing.md),
          Text(
            label,
            style: const TextStyle(
              color: AppColors.textSecondary,
              fontSize: 13,
            ),
          ),
          const SizedBox(height: AppSpacing.xs + 2),
          FittedBox(
            fit: BoxFit.scaleDown,
            alignment: AlignmentDirectional.centerStart,
            child: Text(
              value,
              style: TextStyle(
                color: color,
                fontSize: 24,
                fontWeight: FontWeight.w700,
              ),
            ),
          ),
          if (footnote != null) ...[
            const SizedBox(height: AppSpacing.xs),
            Text(
              footnote!,
              style: const TextStyle(
                color: AppColors.textSecondary,
                fontSize: 12,
              ),
            ),
          ],
        ],
      ),
    );
  }
}

/// Checklist that helps a new professional complete the profile: photo, bio,
/// city, a first mission and portfolio photos (same steps as the website).
class _ProfileProgress extends StatelessWidget {
  const _ProfileProgress({required this.stats});

  final DashboardService stats;

  @override
  Widget build(BuildContext context) {
    final steps = stats.profileSteps;
    if (steps.isEmpty) return const SizedBox.shrink();
    final done = steps.where((s) => s.value).length;
    if (done == steps.length) return const SizedBox.shrink();

    return Padding(
      padding: const EdgeInsets.only(bottom: AppSpacing.lg),
      child: SectionCard(
        title: context.tr('dashboard.progress.title'),
        trailing: Text(
          '$done/${steps.length}',
          style: const TextStyle(
            color: AppColors.primary,
            fontWeight: FontWeight.w700,
          ),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            ClipRRect(
              borderRadius: BorderRadius.circular(AppRadius.pill),
              child: LinearProgressIndicator(
                value: done / steps.length,
                minHeight: 8,
                backgroundColor: AppColors.surfaceSoft,
                color: AppColors.gold,
              ),
            ),
            const SizedBox(height: AppSpacing.md),
            for (final step in steps)
              Padding(
                padding: const EdgeInsets.symmetric(vertical: 2),
                child: Row(
                  children: [
                    Icon(
                      step.value
                          ? Icons.check_circle
                          : Icons.radio_button_unchecked,
                      size: 18,
                      color: step.value
                          ? AppColors.success
                          : AppColors.textSecondary,
                    ),
                    const SizedBox(width: AppSpacing.sm),
                    Expanded(
                      child: Text(
                        context.tr('dashboard.step.${step.key}'),
                        style: TextStyle(
                          color: step.value
                              ? AppColors.textSecondary
                              : AppColors.textPrimary,
                          decoration: step.value
                              ? TextDecoration.lineThrough
                              : null,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
          ],
        ),
      ),
    );
  }
}

/// Quick access to the missions I offer, the portfolio and the real-estate
/// listings (with the number of new inquiries).
class _Shortcuts extends StatelessWidget {
  const _Shortcuts({required this.stats});

  final DashboardService stats;

  @override
  Widget build(BuildContext context) {
    Widget tile(IconData icon, String label, String? badge, Widget page) {
      return Expanded(
        child: SectionCard(
          padding: const EdgeInsets.all(AppSpacing.md),
          onTap: () => Navigator.of(
            context,
          ).push(MaterialPageRoute<void>(builder: (_) => page)),
          child: Column(
            children: [
              Badge(
                isLabelVisible: badge != null,
                label: Text(badge ?? ''),
                backgroundColor: AppColors.gold,
                textColor: AppColors.navy,
                child: Icon(icon, color: AppColors.primary, size: 26),
              ),
              const SizedBox(height: AppSpacing.sm),
              Text(
                label,
                textAlign: TextAlign.center,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(
                  fontWeight: FontWeight.w600,
                  fontSize: 13,
                ),
              ),
            ],
          ),
        ),
      );
    }

    final inquiries = stats.intOf('property_inquiries');

    return Column(
      children: [
        SectionTitle(context.tr('dashboard.shortcuts.title')),
        const SizedBox(height: AppSpacing.md),
        IntrinsicHeight(
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              tile(
                Icons.build_circle_outlined,
                context.tr('dashboard.shortcuts.missions'),
                null,
                const MyServicesView(),
              ),
              const SizedBox(width: AppSpacing.md),
              tile(
                Icons.photo_library_outlined,
                context.tr('dashboard.shortcuts.portfolio'),
                null,
                const PortfolioView(),
              ),
            ],
          ),
        ),
        const SizedBox(height: AppSpacing.md),
        IntrinsicHeight(
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              tile(
                Icons.real_estate_agent_outlined,
                context.tr('dashboard.shortcuts.properties'),
                null,
                const MyPropertiesView(),
              ),
              const SizedBox(width: AppSpacing.md),
              tile(
                Icons.mark_email_unread_outlined,
                context.tr('dashboard.shortcuts.inquiries'),
                inquiries > 0 ? '$inquiries' : null,
                const PropertyInquiriesView(),
              ),
            ],
          ),
        ),
      ],
    );
  }
}

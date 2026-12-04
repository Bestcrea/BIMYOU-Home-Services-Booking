import 'package:flutter/material.dart';

import '../../themes/colors.dart';
import '../../themes/spacing.dart';
import '../../themes/theme.dart';
import 'category_glyph.dart';

/// Building blocks of the BIMYON look, shared by the client, professional and
/// agent spaces: flat white cards with a hairline border and generous radius,
/// bold section titles, tinted icon badges and small status pills.

/// White rounded card. With [onTap] it is tappable (ripple stays inside the
/// rounded corners). [shadow] adds the soft card shadow for hero cards.
class UiCard extends StatelessWidget {
  const UiCard({
    super.key,
    required this.child,
    this.padding = const EdgeInsets.all(AppSpacing.lg),
    this.onTap,
    this.color = AppColors.white,
    this.radius = 22,
    this.borderColor = AppColors.border,
    this.shadow = false,
  });

  final Widget child;
  final EdgeInsetsGeometry padding;
  final VoidCallback? onTap;
  final Color color;
  final double radius;
  final Color borderColor;
  final bool shadow;

  @override
  Widget build(BuildContext context) {
    final shape = RoundedRectangleBorder(
      borderRadius: BorderRadius.circular(radius),
      side: BorderSide(color: borderColor),
    );
    final inner = Padding(padding: padding, child: child);
    Widget card = Material(
      color: color,
      shape: shape,
      clipBehavior: Clip.antiAlias,
      child: onTap == null ? inner : InkWell(onTap: onTap, child: inner),
    );
    if (shadow) {
      card = DecoratedBox(
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(radius),
          boxShadow: AppShadows.card,
        ),
        child: card,
      );
    }
    return card;
  }
}

/// Section title with an optional "see all" style action on the other side.
class UiSectionHeader extends StatelessWidget {
  const UiSectionHeader({
    super.key,
    required this.title,
    this.actionLabel,
    this.onAction,
  });

  final String title;
  final String? actionLabel;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) {
    final label = actionLabel;
    return Row(
      children: [
        Expanded(
          child: Text(
            title,
            style: AppTheme.textStyle(
              context,
              fontSize: 19,
              fontWeight: FontWeight.w800,
              color: AppColors.navy,
            ),
          ),
        ),
        if (label != null && onAction != null)
          TextButton(
            onPressed: onAction,
            style: TextButton.styleFrom(
              minimumSize: const Size(0, 36),
              padding: const EdgeInsets.symmetric(horizontal: AppSpacing.sm),
            ),
            child: Text(label),
          ),
      ],
    );
  }
}

/// Rounded square holding an icon, tinted with [color].
class UiIconBadge extends StatelessWidget {
  const UiIconBadge({
    super.key,
    required this.icon,
    this.color = AppColors.primary,
    this.background = AppColors.blueTint,
    this.size = 44,
  });

  final IconData icon;
  final Color color;
  final Color background;
  final double size;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        color: background,
        borderRadius: BorderRadius.circular(size * 0.32),
      ),
      alignment: Alignment.center,
      child: Icon(icon, color: color, size: size * 0.5),
    );
  }
}

/// Small rounded status label ("Pending", "Verified", "-10 %").
class UiPill extends StatelessWidget {
  const UiPill({
    super.key,
    required this.label,
    this.color = AppColors.primary,
    this.background = AppColors.blueTint,
    this.icon,
  });

  final String label;
  final Color color;
  final Color background;
  final IconData? icon;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(
        color: background,
        borderRadius: BorderRadius.circular(AppRadius.pill),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          if (icon != null) ...[
            Icon(icon, size: 14, color: color),
            const SizedBox(width: 4),
          ],
          Flexible(
            child: Text(
              label,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: AppTheme.textStyle(
                context,
                fontSize: 12,
                fontWeight: FontWeight.w700,
                color: color,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

/// Status label with a coloured dot ("● Pending"). Always carries text, so the
/// state never relies on colour alone.
class UiStatusPill extends StatelessWidget {
  const UiStatusPill({super.key, required this.label, required this.color});

  final String label;
  final Color color;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(AppRadius.pill),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Container(
            width: 7,
            height: 7,
            decoration: BoxDecoration(color: color, shape: BoxShape.circle),
          ),
          const SizedBox(width: 6),
          Flexible(
            child: Text(
              label,
              maxLines: 1,
              softWrap: false,
              overflow: TextOverflow.ellipsis,
              style: AppTheme.textStyle(
                context,
                fontSize: 12,
                fontWeight: FontWeight.w700,
                color: color,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

/// List item card used by every list of the app (bookings, requests, services,
/// listings, visits...): a leading visual (category icon tile, avatar or
/// photo), a title, up to two lines of secondary text, an optional status and
/// an optional footer row (date on one side, amount on the other).
class UiItemCard extends StatelessWidget {
  const UiItemCard({
    super.key,
    required this.leading,
    required this.title,
    this.subtitle,
    this.caption,
    this.status,
    this.footerStart,
    this.footerEnd,
    this.onTap,
  });

  final Widget leading;
  final String title;
  final String? subtitle;
  final String? caption;

  /// Usually a [UiStatusPill].
  final Widget? status;

  /// Small grey text with an icon, e.g. the date.
  final Widget? footerStart;

  /// Emphasised value, e.g. the amount in DH.
  final String? footerEnd;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final sub = subtitle;
    final cap = caption;
    final end = footerEnd;
    return UiCard(
      onTap: onTap,
      shadow: true,
      padding: const EdgeInsets.all(AppSpacing.md),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              leading,
              const SizedBox(width: AppSpacing.md),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      title,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: AppTheme.textStyle(
                        context,
                        fontSize: 15.5,
                        fontWeight: FontWeight.w800,
                        color: AppColors.navy,
                        height: 1.25,
                      ),
                    ),
                    if (sub != null && sub.isNotEmpty)
                      Padding(
                        padding: const EdgeInsets.only(top: 3),
                        child: Text(
                          uiBidi(sub),
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: AppTheme.textStyle(
                            context,
                            fontSize: 13.5,
                            color: AppColors.textSecondary,
                          ),
                        ),
                      ),
                    if (cap != null && cap.isNotEmpty)
                      Padding(
                        padding: const EdgeInsets.only(top: 2),
                        child: Text(
                          uiBidi(cap),
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: AppTheme.textStyle(
                            context,
                            fontSize: 12.5,
                            color: AppColors.textSecondary,
                            height: 1.3,
                          ),
                        ),
                      ),
                  ],
                ),
              ),
              if (status != null) ...[
                const SizedBox(width: AppSpacing.sm),
                Flexible(flex: 0, child: status!),
              ],
            ],
          ),
          if (footerStart != null || end != null) ...[
            const SizedBox(height: AppSpacing.md),
            Container(height: 1, color: AppColors.border),
            const SizedBox(height: AppSpacing.md),
            Row(
              children: [
                Expanded(child: footerStart ?? const SizedBox.shrink()),
                if (end != null)
                  Text(
                    end,
                    textDirection: TextDirection.ltr,
                    style: AppTheme.textStyle(
                      context,
                      fontSize: 15.5,
                      fontWeight: FontWeight.w800,
                      color: AppColors.primary,
                    ),
                  ),
              ],
            ),
          ],
        ],
      ),
    );
  }
}

/// Free text (addresses, dates, names typed in French or English) shown inside
/// an Arabic, right-to-left screen: without Arabic letters the text is isolated
/// as one left-to-right run, otherwise "12 rue Ibn Sina" would come out as
/// "rue Ibn Sina 12". Text containing Arabic, and every left-to-right screen,
/// is returned unchanged.
String uiBidi(String text) {
  if (text.isEmpty) return text;
  final hasArabic = RegExp(r'[\u0600-\u06FF\u0750-\u077F]').hasMatch(text);
  final hasLatin = RegExp(r'[A-Za-z\u00C0-\u024F0-9]').hasMatch(text);
  if (hasArabic || !hasLatin) return text;
  return '\u2066$text\u2069';
}

/// Icon + small grey text on one line (date, city, phone...).
class UiMeta extends StatelessWidget {
  const UiMeta({super.key, required this.icon, required this.text});

  final IconData icon;
  final String text;

  @override
  Widget build(BuildContext context) {
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        Icon(icon, size: 16, color: AppColors.textSecondary),
        const SizedBox(width: 5),
        Flexible(
          child: Text(
            uiBidi(text),
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: AppTheme.textStyle(
              context,
              fontSize: 12.5,
              color: AppColors.textSecondary,
            ),
          ),
        ),
      ],
    );
  }
}

/// Square tile with the category icon of the website (same drawing and
/// colours as the category grid).
class UiCategoryTile extends StatelessWidget {
  const UiCategoryTile({super.key, required this.kind, this.size = 48});

  final String kind;
  final double size;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: size,
      height: size,
      decoration: BoxDecoration(
        color: AppColors.blueTint,
        borderRadius: BorderRadius.circular(size * 0.32),
      ),
      alignment: Alignment.center,
      child: CategoryGlyph(
        kind: kind,
        size: size * 0.5,
        color: AppColors.primary,
      ),
    );
  }
}

/// Dashboard figure: icon badge, big value, label (and optional caption).
class UiStatTile extends StatelessWidget {
  const UiStatTile({
    super.key,
    required this.icon,
    required this.label,
    required this.value,
    this.caption,
    this.color = AppColors.primary,
    this.onTap,
  });

  final IconData icon;
  final String label;
  final String value;
  final String? caption;
  final Color color;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final cap = caption;
    return UiCard(
      onTap: onTap,
      shadow: true,
      padding: const EdgeInsets.all(AppSpacing.md),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          UiIconBadge(
            icon: icon,
            color: color,
            background: color.withValues(alpha: 0.12),
            size: 38,
          ),
          const SizedBox(height: AppSpacing.md),
          FittedBox(
            fit: BoxFit.scaleDown,
            alignment: AlignmentDirectional.centerStart,
            child: Text(
              value,
              textDirection: TextDirection.ltr,
              style: AppTheme.textStyle(
                context,
                fontSize: 22,
                fontWeight: FontWeight.w800,
                color: AppColors.navy,
              ),
            ),
          ),
          const SizedBox(height: 2),
          Text(
            label,
            maxLines: 2,
            overflow: TextOverflow.ellipsis,
            style: AppTheme.textStyle(
              context,
              fontSize: 12.5,
              color: AppColors.textSecondary,
              height: 1.25,
            ),
          ),
          if (cap != null && cap.isNotEmpty)
            Text(
              cap,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: AppTheme.textStyle(
                context,
                fontSize: 11.5,
                fontWeight: FontWeight.w700,
                color: color,
              ),
            ),
        ],
      ),
    );
  }
}

/// Two-column grid of [UiStatTile]s that never overflows (rows size to
/// their tallest tile).
class UiStatGrid extends StatelessWidget {
  const UiStatGrid({super.key, required this.tiles});

  final List<Widget> tiles;

  @override
  Widget build(BuildContext context) {
    final rows = <Widget>[];
    for (var i = 0; i < tiles.length; i += 2) {
      rows.add(
        IntrinsicHeight(
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Expanded(child: tiles[i]),
              const SizedBox(width: AppSpacing.md),
              Expanded(
                child: i + 1 < tiles.length ? tiles[i + 1] : const SizedBox(),
              ),
            ],
          ),
        ),
      );
      if (i + 2 < tiles.length) rows.add(const SizedBox(height: AppSpacing.md));
    }
    return Column(children: rows);
  }
}

/// Label / value row of a detail screen.
class UiInfoRow extends StatelessWidget {
  const UiInfoRow({
    super.key,
    required this.icon,
    required this.label,
    required this.value,
    this.emphasis = false,
    this.last = false,
  });

  final IconData icon;
  final String label;
  final String value;
  final bool emphasis;
  final bool last;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(vertical: AppSpacing.md),
      decoration: BoxDecoration(
        border: last
            ? null
            : const Border(bottom: BorderSide(color: AppColors.border)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          UiIconBadge(icon: icon, size: 34),
          const SizedBox(width: AppSpacing.md),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  label,
                  style: AppTheme.textStyle(
                    context,
                    fontSize: 12.5,
                    color: AppColors.textSecondary,
                  ),
                ),
                const SizedBox(height: 2),
                Align(
                  alignment: AlignmentDirectional.centerStart,
                  child: Text(
                    value.isEmpty ? '-' : uiBidi(value),
                    textDirection: emphasis ? TextDirection.ltr : null,
                    style: AppTheme.textStyle(
                      context,
                      fontSize: emphasis ? 17 : 15,
                      fontWeight: emphasis ? FontWeight.w800 : FontWeight.w600,
                      color: emphasis ? AppColors.primary : AppColors.navy,
                      height: 1.35,
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

/// Scrolling pill filters with counts; the selected one is filled with the
/// brand blue.
class UiFilterChips extends StatelessWidget {
  const UiFilterChips({
    super.key,
    required this.labels,
    required this.selectedIndex,
    required this.onSelected,
    this.counts,
  });

  final List<String> labels;
  final int selectedIndex;
  final ValueChanged<int> onSelected;

  /// Optional count shown next to each label (same length as [labels]).
  final List<int>? counts;

  @override
  Widget build(BuildContext context) {
    // Full width even inside a centred Column, so the pills start at the edge.
    return SizedBox(
      width: double.infinity,
      child: SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      padding: const EdgeInsets.symmetric(
        horizontal: AppSpacing.lg,
        vertical: AppSpacing.sm,
      ),
      child: Row(
        children: [
          for (var i = 0; i < labels.length; i++)
            Padding(
              padding: const EdgeInsetsDirectional.only(end: AppSpacing.sm),
              child: _FilterPill(
                label: labels[i],
                count: counts == null ? null : counts![i],
                selected: i == selectedIndex,
                onTap: () => onSelected(i),
              ),
            ),
        ],
      ),
    ),
    );
  }
}

class _FilterPill extends StatelessWidget {
  const _FilterPill({
    required this.label,
    required this.selected,
    required this.onTap,
    this.count,
  });

  final String label;
  final int? count;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final fg = selected ? AppColors.white : AppColors.navy;
    return Semantics(
      button: true,
      selected: selected,
      child: Material(
        color: selected ? AppColors.primary : AppColors.white,
        shape: StadiumBorder(
          side: BorderSide(
            color: selected ? AppColors.primary : AppColors.border,
          ),
        ),
        child: InkWell(
          customBorder: const StadiumBorder(),
          onTap: onTap,
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 9),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  label,
                  style: AppTheme.textStyle(
                    context,
                    fontSize: 13.5,
                    fontWeight: FontWeight.w700,
                    color: fg,
                  ),
                ),
                if (count != null) ...[
                  const SizedBox(width: 6),
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 7,
                      vertical: 1,
                    ),
                    decoration: BoxDecoration(
                      color: selected
                          ? AppColors.white.withValues(alpha: 0.22)
                          : AppColors.blueTint,
                      borderRadius: BorderRadius.circular(AppRadius.pill),
                    ),
                    child: Text(
                      '$count',
                      textDirection: TextDirection.ltr,
                      style: AppTheme.textStyle(
                        context,
                        fontSize: 11.5,
                        fontWeight: FontWeight.w800,
                        color: selected ? AppColors.white : AppColors.primary,
                      ),
                    ),
                  ),
                ],
              ],
            ),
          ),
        ),
      ),
    );
  }
}

/// Page title block used at the top of list screens inside a tab.
class UiPageTitle extends StatelessWidget {
  const UiPageTitle({super.key, required this.title, this.subtitle});

  final String title;
  final String? subtitle;

  @override
  Widget build(BuildContext context) {
    final sub = subtitle;
    return Padding(
      padding: const EdgeInsetsDirectional.fromSTEB(
        AppSpacing.page,
        AppSpacing.md,
        AppSpacing.page,
        0,
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            title,
            style: AppTheme.textStyle(
              context,
              fontSize: 26,
              fontWeight: FontWeight.w800,
              color: AppColors.navy,
            ),
          ),
          if (sub != null && sub.isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 2),
              child: Text(
                sub,
                style: AppTheme.textStyle(
                  context,
                  fontSize: 14,
                  color: AppColors.textSecondary,
                ),
              ),
            ),
        ],
      ),
    );
  }
}

/// Numbered white card used by the long forms (service, listing, booking):
/// a blue badge with the step number, the section title and the fields.
class UiFormSection extends StatelessWidget {
  const UiFormSection({
    super.key,
    required this.number,
    required this.title,
    required this.child,
    this.subtitle,
  });

  final int number;
  final String title;
  final String? subtitle;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    final sub = subtitle;
    return UiCard(
      shadow: true,
      padding: const EdgeInsets.all(AppSpacing.lg),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Row(
            children: [
              Container(
                width: 28,
                height: 28,
                alignment: Alignment.center,
                decoration: const BoxDecoration(
                  color: AppColors.primary,
                  shape: BoxShape.circle,
                ),
                child: Text(
                  '$number',
                  textDirection: TextDirection.ltr,
                  style: AppTheme.textStyle(
                    context,
                    fontSize: 13,
                    fontWeight: FontWeight.w800,
                    color: AppColors.white,
                  ),
                ),
              ),
              const SizedBox(width: AppSpacing.sm),
              Expanded(
                child: Text(
                  title,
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
          if (sub != null && sub.isNotEmpty) ...[
            const SizedBox(height: 4),
            Text(
              sub,
              style: AppTheme.textStyle(
                context,
                fontSize: 12.5,
                color: AppColors.textSecondary,
                height: 1.35,
              ),
            ),
          ],
          const SizedBox(height: AppSpacing.md),
          child,
        ],
      ),
    );
  }
}

/// Selectable pill for forms (category, price type, listing type…). With
/// [kind] it shows the category icon of the website in front of the label.
class UiChoicePill extends StatelessWidget {
  const UiChoicePill({
    super.key,
    required this.label,
    required this.selected,
    required this.onTap,
    this.kind,
    this.icon,
  });

  final String label;
  final bool selected;
  final VoidCallback? onTap;
  final String? kind;
  final IconData? icon;

  @override
  Widget build(BuildContext context) {
    final fg = selected ? AppColors.white : AppColors.navy;
    final accent = selected ? AppColors.white : AppColors.primary;
    final glyphKind = kind;
    return Semantics(
      button: true,
      selected: selected,
      label: label,
      excludeSemantics: true,
      onTap: onTap,
      child: Material(
        color: selected ? AppColors.primary : AppColors.white,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(AppRadius.pill),
          side: BorderSide(
            color: selected ? AppColors.primary : AppColors.border,
          ),
        ),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: onTap,
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                if (glyphKind != null) ...[
                  CategoryGlyph(kind: glyphKind, size: 20, color: accent),
                  const SizedBox(width: 8),
                ] else if (icon != null) ...[
                  Icon(icon, size: 18, color: accent),
                  const SizedBox(width: 8),
                ],
                Flexible(
                  child: Text(
                    label,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: AppTheme.textStyle(
                      context,
                      fontSize: 14,
                      fontWeight: FontWeight.w700,
                      color: fg,
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

/// One row of a settings / account menu: tinted icon badge, label, optional
/// subtitle and a chevron (or a custom [trailing] such as a switch).
class UiMenuTile extends StatelessWidget {
  const UiMenuTile({
    super.key,
    required this.icon,
    required this.label,
    this.onTap,
    this.subtitle,
    this.trailing,
    this.color,
    this.busy = false,
  });

  final IconData icon;
  final String label;
  final String? subtitle;
  final VoidCallback? onTap;
  final Widget? trailing;

  /// Set for destructive rows (sign out, delete account).
  final Color? color;
  final bool busy;

  @override
  Widget build(BuildContext context) {
    final tint = color ?? AppColors.primary;
    final sub = subtitle;
    return InkWell(
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.symmetric(
          horizontal: AppSpacing.lg,
          vertical: 10,
        ),
        child: Row(
          children: [
            Container(
              height: 40,
              width: 40,
              decoration: BoxDecoration(
                color: color == null
                    ? AppColors.blueTint
                    : color!.withValues(alpha: 0.08),
                borderRadius: BorderRadius.circular(AppRadius.control),
              ),
              child: Icon(icon, size: 22, color: tint),
            ),
            const SizedBox(width: AppSpacing.md),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    label,
                    style: AppTheme.textStyle(
                      context,
                      fontSize: 15,
                      fontWeight: FontWeight.w600,
                      color: color ?? AppColors.navy,
                    ),
                  ),
                  if (sub != null && sub.isNotEmpty)
                    Padding(
                      padding: const EdgeInsets.only(top: 2),
                      child: Text(
                        sub,
                        style: AppTheme.textStyle(
                          context,
                          fontSize: 12.5,
                          color: AppColors.textSecondary,
                          height: 1.3,
                        ),
                      ),
                    ),
                ],
              ),
            ),
            if (busy)
              SizedBox(
                height: 20,
                width: 20,
                child: CircularProgressIndicator(strokeWidth: 2.4, color: tint),
              )
            else if (trailing != null)
              trailing!
            else if (onTap != null)
              const Icon(Icons.chevron_right, color: AppColors.textSecondary),
          ],
        ),
      ),
    );
  }
}

/// White rounded card holding menu rows separated by hairlines.
class UiMenuGroup extends StatelessWidget {
  const UiMenuGroup({super.key, required this.children});

  final List<Widget> children;

  @override
  Widget build(BuildContext context) {
    return UiCard(
      padding: EdgeInsets.zero,
      child: Column(
        children: [
          for (var i = 0; i < children.length; i++) ...[
            if (i > 0)
              const Divider(
                indent: AppSpacing.lg + 40 + AppSpacing.md,
                endIndent: AppSpacing.lg,
                height: 1,
              ),
            children[i],
          ],
        ],
      ),
    );
  }
}

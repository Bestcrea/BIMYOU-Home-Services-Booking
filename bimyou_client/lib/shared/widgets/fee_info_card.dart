import 'package:flutter/material.dart';

import '../shared_api.dart';
import '../shared_nav.dart';
import '../shared_strings.dart';
import '../ui/ui_kit.dart';

/// Tells the user what BIMYON's commission is: 1 % on the real estate branch,
/// 10 % on home services. The rates come from `GET pricing`, so they always
/// match the server; nothing is shown until they are known.
class FeeInfoCard extends StatefulWidget {
  const FeeInfoCard({
    super.key,
    this.margin = const EdgeInsets.fromLTRB(16, 0, 16, 12),
  });

  final EdgeInsetsGeometry margin;

  @override
  State<FeeInfoCard> createState() => _FeeInfoCardState();
}

class _FeeInfoCardState extends State<FeeInfoCard> {
  num? _realEstate;
  num? _services;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  Future<void> _load() async {
    try {
      final body = await SharedApi.get(
        'pricing',
        lang: Localizations.localeOf(context).languageCode,
      );
      final data = body['data'];
      if (!mounted || data is! Map<String, dynamic>) return;
      final realEstate = data['real_estate_commission_pct'];
      final services = data['commission_pct'];
      if (realEstate is! num || services is! num) return;
      setState(() {
        _realEstate = realEstate;
        _services = services;
      });
    } catch (_) {
      // Purely informative: nothing is shown when the rates are unavailable.
    }
  }

  String _pct(num value) =>
      value % 1 == 0 ? '${value.toInt()}' : value.toStringAsFixed(1);

  @override
  Widget build(BuildContext context) {
    final realEstate = _realEstate;
    final services = _services;
    if (realEstate == null || services == null) return const SizedBox.shrink();
    final scheme = Theme.of(context).colorScheme;
    return Container(
      margin: widget.margin,
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: scheme.primary.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(16),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Icon(Icons.percent_rounded, color: scheme.primary),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  st(context, 'fee.info', {
                    'realEstate': _pct(realEstate),
                    'services': _pct(services),
                  }),
                  style: const TextStyle(height: 1.4),
                ),
                const SizedBox(height: 6),
                Text(
                  st(context, 'fee.example', {
                    'price': uiBidi(sharedMoney(10000, null)),
                    'pct': _pct(services),
                    'total': uiBidi(
                      sharedMoney(
                        10000 + (10000 * services / 100).round(),
                        null,
                      ),
                    ),
                  }),
                  style: const TextStyle(
                    height: 1.4,
                    fontWeight: FontWeight.w600,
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

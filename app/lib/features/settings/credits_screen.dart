import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:intl/intl.dart';
import 'package:material_ui/material_ui.dart';

import '../../core/api_client.dart';
import '../../data/models.dart';
import '../../state/core_providers.dart';
import '../../theme/app_theme.dart';
import '../../theme/motion.dart';
import '../../widgets/ui.dart';

/// Displays monthly token-backed credit balance and per-chat usage deductions (`-X.XX credits`).
class CreditsScreen extends ConsumerStatefulWidget {
  const CreditsScreen({super.key});

  @override
  ConsumerState<CreditsScreen> createState() => _CreditsScreenState();
}

class _CreditsScreenState extends ConsumerState<CreditsScreen> {
  late DateTime _month = DateTime(DateTime.now().year, DateTime.now().month);
  MonthlyCreditsReport? _report;
  var _loading = true;
  String? _error;

  bool get _isCurrentMonth {
    final now = DateTime.now();
    return _month.year == now.year && _month.month == now.month;
  }

  String get _monthParam => '${_month.year}-${_month.month.toString().padLeft(2, '0')}';

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final json = await ref.read(apiClientProvider).get('me/credits', query: {'month': _monthParam});
      if (!mounted) return;
      setState(() {
        _report = MonthlyCreditsReport.fromJson(json);
        _loading = false;
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _error = apiErrorText(context.l10n, e);
        _loading = false;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _error = context.l10n.errorUnknown;
        _loading = false;
      });
    }
  }

  void _shiftMonth(int delta) {
    final next = DateTime(_month.year, _month.month + delta);
    final now = DateTime.now();
    if (next.year > now.year || (next.year == now.year && next.month > now.month)) return;
    setState(() => _month = next);
    _load();
  }

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final locale = Localizations.localeOf(context).languageCode;
    final monthLabel = DateFormat.yMMM(locale).format(_month);

    return Scaffold(
      appBar: AppBar(title: Text(l.creditsTitle), shape: const Border()),
      body: RefreshIndicator(
        onRefresh: _load,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 32),
          children: [
            if (_report != null) ...[
              CreditsProgressCard(
                used: _report!.usedInMonth,
                limit: _report!.monthlyLimit,
                remaining: _report!.remaining,
                periodStart: _report!.periodStart ?? _month,
                usesOwnKey: _report!.usesOwnKey,
              ),
              const SizedBox(height: 18),
            ],
            Row(
              mainAxisAlignment: MainAxisAlignment.end,
              children: [
                IconButton(
                  tooltip: l.creditsPrevMonth,
                  onPressed: _loading ? null : () => _shiftMonth(-1),
                  icon: const Icon(Icons.chevron_left_rounded),
                ),
                Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 6),
                  child: Text(monthLabel, style: AppText.heading(16)),
                ),
                IconButton(
                  tooltip: l.creditsNextMonth,
                  onPressed: (_loading || _isCurrentMonth) ? null : () => _shiftMonth(1),
                  icon: const Icon(Icons.chevron_right_rounded),
                ),
              ],
            ),
            const SizedBox(height: 8),
            if (_loading)
              const Padding(
                padding: EdgeInsets.symmetric(vertical: 48),
                child: Center(child: CircularProgressIndicator(strokeWidth: 2.5)),
              )
            else if (_error != null)
              Panel(
                padding: const EdgeInsets.all(20),
                child: Column(
                  children: [
                    Text(_error!, textAlign: TextAlign.center, style: const TextStyle(color: AppColors.danger)),
                    const SizedBox(height: 12),
                    SecondaryButton(label: l.retry, onPressed: _load),
                  ],
                ),
              )
            else if (_report == null || _report!.entries.isEmpty)
              Panel(
                padding: const EdgeInsets.symmetric(horizontal: 20, vertical: 28),
                child: Column(
                  children: [
                    const TintIcon(icon: Icons.toll_rounded, color: AppColors.accent, size: 46),
                    const SizedBox(height: 12),
                    Text(l.creditsEmptyTitle, style: AppText.heading(16)),
                    const SizedBox(height: 4),
                    Text(
                      l.creditsEmptyBody,
                      textAlign: TextAlign.center,
                      style: const TextStyle(fontSize: 13, height: 1.45, color: AppColors.muted),
                    ),
                  ],
                ),
              )
            else
              Panel(
                child: Column(
                  children: [
                    for (var i = 0; i < _report!.entries.length; i++) ...[
                      _LedgerRow(entry: _report!.entries[i], locale: locale),
                      if (i < _report!.entries.length - 1)
                        const Divider(height: 1, thickness: 1, color: AppColors.divider),
                    ],
                  ],
                ),
              ),
          ],
        ),
      ),
    );
  }
}

/// Reusable Credits progress card (used on both SettingsScreen and CreditsScreen).
class CreditsProgressCard extends StatelessWidget {
  const CreditsProgressCard({
    super.key,
    required this.used,
    required this.limit,
    required this.remaining,
    required this.usesOwnKey,
    this.periodStart,
    this.onTap,
  });

  final double used;
  final double limit;
  final double remaining;
  final bool usesOwnKey;
  final DateTime? periodStart;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final locale = Localizations.localeOf(context).languageCode;
    final fraction = limit <= 0 ? 1.0 : (used / limit).clamp(0.0, 1.0);
    final sinceDate = DateFormat.yMMMd(locale).format(
      periodStart ?? DateTime(DateTime.now().year, DateTime.now().month, 1),
    );

    final body = Padding(
      padding: const EdgeInsets.all(18),
      child: usesOwnKey
          ? Row(
              children: [
                const TintIcon(icon: Icons.all_inclusive_rounded, color: AppColors.accent, size: 46),
                const SizedBox(width: 14),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(l.usingOwnKey, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w600)),
                      const SizedBox(height: 3),
                      Text(l.ownKeyNote, style: const TextStyle(fontSize: 13, color: AppColors.muted, height: 1.4)),
                    ],
                  ),
                ),
                if (onTap != null) const Icon(Icons.chevron_right_rounded, color: AppColors.faint),
              ],
            )
          : Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    Expanded(
                      child: Text(
                        l.creditsUsedLabel,
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(fontSize: 14, color: AppColors.muted),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Text(
                      '${formatCredits(used)} / ${formatCredits(limit)}',
                      style: AppText.mono(15, weight: FontWeight.w700, color: AppColors.text),
                    ),
                  ],
                ),
                const SizedBox(height: 12),
                ClipRRect(
                  borderRadius: BorderRadius.circular(999),
                  child: SizedBox(
                    height: 8,
                    child: LayoutBuilder(
                      builder: (context, constraints) => Stack(
                        children: [
                          Container(width: double.infinity, color: AppColors.line),
                          TweenAnimationBuilder<double>(
                            tween: Tween(begin: 0, end: fraction),
                            duration: Motion.of(context, const Duration(milliseconds: 700)),
                            curve: Motion.ease,
                            builder: (_, value, _) => Container(
                              width: constraints.maxWidth * value,
                              decoration: BoxDecoration(
                                color: value >= 1 ? AppColors.danger : AppColors.accent,
                                borderRadius: BorderRadius.circular(999),
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
                const SizedBox(height: 12),
                Row(
                  children: [
                    Icon(
                      Icons.toll_rounded,
                      size: 16,
                      color: fraction >= 1 ? AppColors.danger : AppColors.accent,
                    ),
                    const SizedBox(width: 6),
                    Expanded(
                      child: Text(
                        l.creditsLeft(formatCredits(remaining)),
                        style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w500, color: AppColors.text),
                      ),
                    ),
                    Text(
                      l.creditsSince(sinceDate),
                      style: const TextStyle(fontSize: 12, color: AppColors.muted),
                    ),
                    if (onTap != null) ...[
                      const SizedBox(width: 4),
                      const Icon(Icons.chevron_right_rounded, size: 18, color: AppColors.faint),
                    ],
                  ],
                ),
              ],
            ),
    );

    return Panel(
      child: onTap == null
          ? body
          : InkWell(
              onTap: onTap,
              child: body,
            ),
    );
  }
}

class _LedgerRow extends StatelessWidget {
  const _LedgerRow({required this.entry, required this.locale});

  final CreditEntry entry;
  final String locale;

  @override
  Widget build(BuildContext context) {
    final l = context.l10n;
    final title = (entry.conversationTitle?.trim().isNotEmpty ?? false)
        ? entry.conversationTitle!.trim()
        : entry.model;
    final when = entry.at == null ? '' : DateFormat.MMMd(locale).add_Hm().format(entry.at!);
    final tokensFormatted = NumberFormat.decimalPattern(locale).format(entry.totalTokens);

    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w500, color: AppColors.text),
                ),
                const SizedBox(height: 3),
                Text(
                  '$when · $tokensFormatted tokens',
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(fontSize: 12, color: AppColors.muted),
                ),
              ],
            ),
          ),
          const SizedBox(width: 12),
          Text(
            l.creditsDeducted(entry.creditsUsed.toStringAsFixed(2)),
            style: AppText.mono(13, weight: FontWeight.w600, color: AppColors.text),
          ),
        ],
      ),
    );
  }
}

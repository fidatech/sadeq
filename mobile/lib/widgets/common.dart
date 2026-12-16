import 'package:flutter/material.dart';
import 'package:intl/intl.dart' show DateFormat, NumberFormat;
import 'package:provider/provider.dart';

import '../data/models.dart';
import '../data/sync.dart';
import '../l10n.dart';
import '../shamsi.dart';
import '../theme.dart';

final _money = NumberFormat('#,##0.##', 'en');

/// 12,500.5 AFN (numbers in Latin digits, as on the website).
String money(double value, [String? code]) => code == null || code.isEmpty ? _money.format(value) : '${_money.format(value)} $code';

/// Keeps a phrase of numbers and Latin letters ("400 m × 95") in its order inside Pashto and Dari text.
String ltr(String s) => '\u2066$s\u2069';

/// The day as the website and the database keep it (Gregorian, yyyy-MM-dd).
String isoDay(DateTime d) => DateFormat('yyyy-MM-dd').format(d);

/// Dates on screen are Shamsi (solar Hijri), as in Afghanistan: 1405/09/22.
String shortDate(DateTime d) => shamsiText(d);
String dateTime(DateTime d) => '${shamsiText(d)}  ${DateFormat('HH:mm').format(d)}';

/// A date from the website (2026-12-13 or 2026-12-13T10:00:00Z) shown in Shamsi; '—' when empty.
String sdate(String? raw) {
  if (raw == null || raw.trim().isEmpty) return '—';
  final d = DateTime.tryParse(raw.trim().length >= 10 ? raw.trim().substring(0, 10) : raw.trim());
  return d == null ? raw : shamsiText(d);
}

/// A number that keeps left-to-right order inside Pashto and Dari text.
class Num extends StatelessWidget {
  const Num(this.text, {super.key, this.style, this.textAlign});
  final String text;
  final TextStyle? style;
  final TextAlign? textAlign;

  @override
  Widget build(BuildContext context) => Text(text, style: style, textDirection: TextDirection.ltr, textAlign: textAlign);
}

class AccountAvatar extends StatelessWidget {
  const AccountAvatar({super.key, required this.initials, this.color, this.size = 42});
  final String initials;
  final String? color;
  final double size;

  @override
  Widget build(BuildContext context) => Container(
        width: size,
        height: size,
        alignment: Alignment.center,
        decoration: BoxDecoration(color: AppColors.fromHex(color), shape: BoxShape.circle),
        child: Text(initials, style: TextStyle(color: Colors.white, fontWeight: FontWeight.w700, fontSize: size * 0.32, fontFamily: appFont)),
      );
}

class SectionTitle extends StatelessWidget {
  const SectionTitle(this.text, {super.key, this.action, this.onAction});
  final String text;
  final String? action;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.fromLTRB(4, 18, 4, 8),
        child: Row(children: [
          Expanded(child: Text(text, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700, color: AppColors.heading))),
          if (action != null) TextButton(onPressed: onAction, child: Text(action!)),
        ]),
      );
}

class EmptyState extends StatelessWidget {
  const EmptyState({super.key, required this.icon, required this.text});
  final IconData icon;
  final String text;

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.symmetric(vertical: 48, horizontal: 24),
        child: Column(children: [
          Container(
            width: 64,
            height: 64,
            decoration: const BoxDecoration(color: AppColors.primarySoft, shape: BoxShape.circle),
            child: Icon(icon, color: AppColors.primary, size: 30),
          ),
          const SizedBox(height: 12),
          Text(text, textAlign: TextAlign.center, style: const TextStyle(color: AppColors.muted)),
        ]),
      );
}

/// The small badge of a row not on the server yet.
class PendingBadge extends StatelessWidget {
  const PendingBadge({super.key});

  @override
  Widget build(BuildContext context) => Tooltip(
        message: t(context, 'not_sent'),
        child: const Icon(Icons.cloud_upload_outlined, size: 16, color: AppColors.warning),
      );
}

/// Online / offline / syncing / waiting changes, in the app bar.
class SyncChip extends StatelessWidget {
  const SyncChip({super.key, this.onTap});
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final s = context.watch<SyncService>();
    late final IconData icon;
    late final Color color;
    late final String label;
    if (s.syncing) {
      icon = Icons.sync;
      color = AppColors.primary;
      label = t(context, 'syncing');
    } else if (s.net == NetState.offline) {
      icon = Icons.cloud_off_outlined;
      color = AppColors.muted;
      label = t(context, 'offline');
    } else if (s.pending > 0 || s.rejected > 0) {
      icon = Icons.cloud_upload_outlined;
      color = AppColors.warning;
      label = '${s.pending + s.rejected}';
    } else {
      icon = Icons.cloud_done_outlined;
      color = AppColors.credit;
      label = t(context, 'online');
    }
    return Padding(
      padding: const EdgeInsetsDirectional.only(end: 8),
      child: InkWell(
        borderRadius: BorderRadius.circular(20),
        onTap: onTap,
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
          decoration: BoxDecoration(color: color.withValues(alpha: .10), borderRadius: BorderRadius.circular(20)),
          child: Row(mainAxisSize: MainAxisSize.min, children: [
            s.syncing
                ? SizedBox(width: 14, height: 14, child: CircularProgressIndicator(strokeWidth: 2, color: color))
                : Icon(icon, size: 16, color: color),
            const SizedBox(width: 6),
            Text(label, style: TextStyle(fontSize: 12.5, color: color, fontWeight: FontWeight.w600)),
          ]),
        ),
      ),
    );
  }
}

/// One transaction in a list.
class TxnTile extends StatelessWidget {
  const TxnTile({super.key, required this.txn, this.onTap, this.showAccount = true, this.menu});
  final Txn txn;
  final VoidCallback? onTap;
  final bool showAccount;

  /// The ⋮ edit/delete button (see txnMenu).
  final Widget? menu;

  @override
  Widget build(BuildContext context) {
    final color = txn.isCredit ? AppColors.credit : AppColors.debit;
    final note = (txn.note ?? '').trim();
    return InkWell(
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
        child: Row(children: [
          Container(
            width: 40,
            height: 40,
            decoration: BoxDecoration(color: txn.isCredit ? AppColors.creditSoft : AppColors.debitSoft, borderRadius: BorderRadius.circular(12)),
            child: Icon(txn.isCredit ? Icons.south_west : Icons.north_east, color: color, size: 20),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              TitleText(showAccount ? txn.accountName : (note.isEmpty ? t(context, txn.type) : note),
                  pending: txn.pending, style: const TextStyle(fontWeight: FontWeight.w600, color: AppColors.heading)),
              if (showAccount && note.isNotEmpty)
                Padding(
                  padding: const EdgeInsets.only(top: 1),
                  child: Text(note, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12.5, color: AppColors.text)),
                ),
              const SizedBox(height: 2),
              Num(dateTime(txn.createdAt), style: const TextStyle(fontSize: 12.5, color: AppColors.muted)),
            ]),
          ),
          const SizedBox(width: 8),
          Num('${txn.isCredit ? '+' : '−'}${money(txn.amount, txn.currencyCode)}', style: TextStyle(fontWeight: FontWeight.w700, color: color)),
          if (menu != null) menu!,
        ]),
      ),
    );
  }
}

/// A white card with the template's border.
class Panel extends StatelessWidget {
  const Panel({super.key, required this.child, this.padding = EdgeInsets.zero});
  final Widget child;
  final EdgeInsets padding;

  @override
  Widget build(BuildContext context) => Card(clipBehavior: Clip.antiAlias, child: Padding(padding: padding, child: child));
}

/// Credit, debit and balance of one currency.
class TotalsCard extends StatelessWidget {
  const TotalsCard({super.key, required this.totals});
  final Totals totals;

  @override
  Widget build(BuildContext context) {
    final b = totals.balance;
    return Panel(
      padding: const EdgeInsets.all(14),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Row(children: [
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
            decoration: BoxDecoration(color: AppColors.primarySoft, borderRadius: BorderRadius.circular(8)),
            child: Text(totals.currencyCode, style: const TextStyle(color: AppColors.primary, fontWeight: FontWeight.w700, fontSize: 12.5)),
          ),
          const Spacer(),
          Text(t(context, 'balance'), style: const TextStyle(color: AppColors.muted, fontSize: 12.5)),
        ]),
        const SizedBox(height: 8),
        Num(money(b), style: TextStyle(fontSize: 22, fontWeight: FontWeight.w800, color: b < 0 ? AppColors.debit : AppColors.heading)),
        const SizedBox(height: 8),
        Row(children: [
          Expanded(child: _mini(context, 'credit', totals.credit, AppColors.credit)),
          Expanded(child: _mini(context, 'debit', totals.debit, AppColors.debit)),
        ]),
      ]),
    );
  }

  Widget _mini(BuildContext context, String key, double v, Color c) => Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Text(t(context, key), style: const TextStyle(fontSize: 12.5, color: AppColors.muted)),
        Num(money(v), style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700, color: c)),
      ]);
}

void toast(BuildContext context, String message, {bool warn = false}) {
  ScaffoldMessenger.of(context)
    ..hideCurrentSnackBar()
    ..showSnackBar(SnackBar(
      content: Text(message),
      backgroundColor: warn ? AppColors.warning : AppColors.heading,
    ));
}

/// A row of a list with its number (1, 2, 3...) at the start, as the website's tables show it.
class Numbered extends StatelessWidget {
  const Numbered({super.key, required this.no, required this.child});
  final int no;
  final Widget child;

  @override
  Widget build(BuildContext context) => Row(children: [
        Padding(
          padding: const EdgeInsetsDirectional.only(start: 6),
          child: SizedBox(
            width: 24,
            child: Text('$no',
                textAlign: TextAlign.center,
                style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w600, color: AppColors.muted, fontFeatures: [FontFeature.tabularFigures()])),
          ),
        ),
        Expanded(child: child),
      ]);
}

/// A one-line title with the "not sent yet" mark after it; never wider than its place.
class TitleText extends StatelessWidget {
  const TitleText(this.text, {super.key, this.pending = false, this.style});
  final String text;
  final bool pending;
  final TextStyle? style;

  @override
  Widget build(BuildContext context) => Text.rich(
        TextSpan(text: text, children: [
          if (pending)
            const WidgetSpan(
              alignment: PlaceholderAlignment.middle,
              child: Padding(padding: EdgeInsetsDirectional.only(start: 6), child: PendingBadge()),
            ),
        ]),
        maxLines: 1,
        overflow: TextOverflow.ellipsis,
        style: style,
      );
}

/// The website's reason for refusing a change; its own errors in plain words.
String refusalText(BuildContext context, String? message) {
  final m = (message ?? '').trim();
  if (m.isEmpty || m.toLowerCase().startsWith('server error')) return t(context, 'website_error');
  return m;
}

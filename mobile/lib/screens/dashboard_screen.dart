import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../data/models.dart';
import '../data/repo.dart';
import '../data/session.dart';
import '../data/sync.dart';
import '../l10n.dart';
import '../theme.dart';
import '../widgets/common.dart';
import '../widgets/loader.dart';
import 'account_detail_screen.dart';
import 'account_form_screen.dart';
import 'expense_form_screen.dart';
import 'home_shell.dart';
import 'sync_screen.dart';
import 'transaction_form_screen.dart';
import 'transaction_sheet.dart';

class _Data {
  _Data(this.totals, this.safes, this.balances, this.recent, this.accountCount);
  final List<Totals> totals;
  final List<Account> safes;
  final Map<String, Map<String, Totals>> balances;
  final List<Txn> recent;
  final int accountCount;
}

class DashboardScreen extends StatelessWidget {
  const DashboardScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final repo = context.read<Repo>();
    final session = context.watch<Session>();
    final sync = context.watch<SyncService>();
    return Scaffold(
      appBar: AppBar(
        title: Text('${session.company['name'] ?? t(context, 'app_name')}', overflow: TextOverflow.ellipsis),
        actions: [SyncChip(onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const SyncScreen())))],
      ),
      body: RefreshIndicator(
        onRefresh: () => sync.syncNow(),
        child: Loader<_Data>(
          load: () async => _Data(
            await repo.totals(),
            await repo.accounts(safesOnly: true),
            await repo.balancesByAccount(),
            await repo.transactions(limit: 8),
            await repo.accountCount(),
          ),
          builder: (context, d) {
            if (d.accountCount == 0 && sync.lastSync == null) {
              return ListView(children: [
                const SizedBox(height: 120),
                const Center(child: CircularProgressIndicator()),
                const SizedBox(height: 16),
                Center(child: Text(t(context, sync.net == NetState.offline ? 'network_error' : 'first_sync'), style: const TextStyle(color: AppColors.muted))),
              ]);
            }
            return ListView(
              padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
              children: [
                if (sync.pending > 0 || sync.rejected > 0) _OutboxBanner(pending: sync.pending, rejected: sync.rejected),
                _Hero(name: session.name, totals: d.totals, accounts: d.accountCount),
                SectionTitle(t(context, 'quick_actions')),
                Row(children: [
                  Expanded(child: _Action(icon: Icons.south_west, color: AppColors.credit, label: t(context, 'money_in'), onTap: () => _newTxn(context, 'credit'))),
                  const SizedBox(width: 10),
                  Expanded(child: _Action(icon: Icons.north_east, color: AppColors.debit, label: t(context, 'money_out'), onTap: () => _newTxn(context, 'debit'))),
                ]),
                const SizedBox(height: 10),
                Row(children: [
                  Expanded(
                      child: _Action(
                          icon: Icons.person_add_alt,
                          color: AppColors.primary,
                          label: t(context, 'create_account'),
                          onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const AccountFormScreen())))),
                  const SizedBox(width: 10),
                  Expanded(
                      child: _Action(
                          icon: Icons.receipt_long,
                          color: AppColors.warning,
                          label: t(context, 'add_expense'),
                          onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const ExpenseFormScreen())))),
                ]),
                if (d.totals.isNotEmpty) ...[
                  SectionTitle(t(context, 'by_currency')),
                  for (final total in d.totals) Padding(padding: const EdgeInsets.only(bottom: 10), child: TotalsCard(totals: total)),
                ],
                if (d.safes.isNotEmpty) ...[
                  SectionTitle(t(context, 'safes')),
                  Panel(
                    child: Column(children: [
                      for (final a in d.safes) ...[
                        ListTile(
                          leading: AccountAvatar(initials: a.initials, color: a.profileBg, size: 38),
                          title: Text(a.name, style: const TextStyle(fontWeight: FontWeight.w600)),
                          subtitle: Text(a.subCategory ?? '', style: const TextStyle(fontSize: 12)),
                          trailing: Column(
                            mainAxisAlignment: MainAxisAlignment.center,
                            crossAxisAlignment: CrossAxisAlignment.end,
                            children: [
                              for (final b in (d.balances[a.key]?.values ?? const <Totals>[]))
                                Num(money(b.balance, b.currencyCode), style: TextStyle(fontWeight: FontWeight.w700, fontSize: 13, color: b.balance < 0 ? AppColors.debit : AppColors.heading)),
                            ],
                          ),
                          onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => AccountDetailScreen(accountKey: a.key))),
                        ),
                        if (a != d.safes.last) const Divider(indent: 16, endIndent: 16),
                      ],
                    ]),
                  ),
                ],
                SectionTitle(t(context, 'recent_transactions'), action: t(context, 'see_all'), onAction: () => HomeShell.goTo(context, 2)),
                Panel(
                  child: d.recent.isEmpty
                      ? EmptyState(icon: Icons.swap_horiz, text: t(context, 'no_data'))
                      : Column(children: [
                          for (final x in d.recent) ...[
                            TxnTile(txn: x, onTap: () => showTransaction(context, x.key)),
                            if (x != d.recent.last) const Divider(indent: 66),
                          ],
                        ]),
                ),
              ],
            );
          },
        ),
      ),
    );
  }

  void _newTxn(BuildContext context, String type) =>
      Navigator.push(context, MaterialPageRoute(builder: (_) => TransactionFormScreen(initialType: type)));
}

class _Hero extends StatelessWidget {
  const _Hero({required this.name, required this.totals, required this.accounts});
  final String name;
  final List<Totals> totals;
  final int accounts;

  @override
  Widget build(BuildContext context) {
    final main = totals.isEmpty ? null : totals.first;
    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(gradient: AppColors.gradient, borderRadius: BorderRadius.circular(20)),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Text('${t(context, 'welcome_back')}, $name', style: const TextStyle(color: Colors.white70, fontSize: 13)),
        const SizedBox(height: 10),
        Text(t(context, 'balance'), style: const TextStyle(color: Colors.white70, fontSize: 12)),
        Num(main == null ? '0' : money(main.balance, main.currencyCode), style: const TextStyle(color: Colors.white, fontSize: 28, fontWeight: FontWeight.w800)),
        const SizedBox(height: 12),
        Row(children: [
          _chip(Icons.people_alt_outlined, '${t(context, 'total_accounts')}: $accounts'),
          const SizedBox(width: 8),
          if (totals.length > 1) _chip(Icons.currency_exchange, '${totals.length} ${t(context, 'currency')}'),
        ]),
      ]),
    );
  }

  Widget _chip(IconData icon, String text) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
        decoration: BoxDecoration(color: Colors.white.withValues(alpha: .16), borderRadius: BorderRadius.circular(20)),
        child: Row(mainAxisSize: MainAxisSize.min, children: [
          Icon(icon, color: Colors.white, size: 14),
          const SizedBox(width: 6),
          Text(text, style: const TextStyle(color: Colors.white, fontSize: 12)),
        ]),
      );
}

class _Action extends StatelessWidget {
  const _Action({required this.icon, required this.color, required this.label, required this.onTap});
  final IconData icon;
  final Color color;
  final String label;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => Material(
        color: Colors.white,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16), side: const BorderSide(color: AppColors.border)),
        child: InkWell(
          borderRadius: BorderRadius.circular(16),
          onTap: onTap,
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 14),
            child: Row(children: [
              Container(
                width: 36,
                height: 36,
                decoration: BoxDecoration(color: color.withValues(alpha: .12), borderRadius: BorderRadius.circular(10)),
                child: Icon(icon, color: color, size: 20),
              ),
              const SizedBox(width: 10),
              Expanded(child: Text(label, maxLines: 2, style: const TextStyle(fontWeight: FontWeight.w600, fontSize: 13, color: AppColors.heading))),
            ]),
          ),
        ),
      );
}

class _OutboxBanner extends StatelessWidget {
  const _OutboxBanner({required this.pending, required this.rejected});
  final int pending;
  final int rejected;

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.only(bottom: 12),
        child: Material(
          color: rejected > 0 ? AppColors.debitSoft : AppColors.warningSoft,
          borderRadius: BorderRadius.circular(14),
          child: InkWell(
            borderRadius: BorderRadius.circular(14),
            onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const SyncScreen())),
            child: Padding(
              padding: const EdgeInsets.all(12),
              child: Row(children: [
                Icon(rejected > 0 ? Icons.error_outline : Icons.cloud_upload_outlined, color: rejected > 0 ? AppColors.debit : AppColors.warning),
                const SizedBox(width: 10),
                Expanded(child: Text(rejected > 0 ? '${t(context, 'failed_changes')}: $rejected' : t(context, 'pending_count', {'n': pending}))),
                const Icon(Icons.chevron_right),
              ]),
            ),
          ),
        ),
      );
}

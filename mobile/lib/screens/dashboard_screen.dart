import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../data/models.dart';
import '../data/panel.dart';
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
import 'projects/project_common.dart';
import 'projects/project_form.dart';
import 'projects/project_screen.dart';
import 'staff/attendance_screen.dart';
import 'sync_screen.dart';
import 'transaction_form_screen.dart';
import 'transaction_sheet.dart';

class _Data {
  _Data(this.totals, this.safes, this.balances, this.recent, this.accountCount, this.company, this.logo, this.projects);
  final List<Totals> totals;
  final List<Account> safes;
  final Map<String, Map<String, Totals>> balances;
  final List<Txn> recent;
  final int accountCount;
  final Map<String, dynamic> company;
  final List<int>? logo;
  final List<ProjectFacts> projects;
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
        title: Text(t(context, 'dashboard')),
        actions: [SyncChip(onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const SyncScreen())))],
      ),
      body: RefreshIndicator(
        onRefresh: () => sync.syncNow(),
        child: Loader<_Data>(
          load: () async {
            final (company, logo) = await repo.company();
            final panel = context.read<PanelStore>();
            final payments = await panel.all('project_payments');
            final currencies = await repo.currenciesById();
            final projects = [
              for (final p in await panel.all('projects', where: (p) => p.s('status') == 'in_progress' || p.s('status') == 'pending'))
                ProjectFacts(p, payments.where((x) => x.d['project_id'] == (p.id ?? p.ref)).toList(), const [], null, currencies[p.i('currency_id')], currencies: currencies),
            ];
            return _Data(
              await repo.totals(),
              await repo.accounts(safesOnly: true),
              await repo.balancesByAccount(),
              await repo.transactions(limit: 8),
              await repo.accountCount(),
              company,
              logo,
              projects,
            );
          },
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
                _CompanyHeader(company: d.company.isEmpty ? session.company : d.company, logo: d.logo),
                const SizedBox(height: 12),
                if (sync.pending > 0 || sync.rejected > 0) _OutboxBanner(pending: sync.pending, rejected: sync.rejected),
                _Hero(name: session.name, cash: _cash(d), accounts: d.accountCount, currencies: d.totals.length),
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
                const SizedBox(height: 10),
                Row(children: [
                  Expanded(
                      child: _Action(
                          icon: Icons.apartment,
                          color: AppColors.primaryDeep,
                          label: t(context, 'new_project'),
                          onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const ProjectForm())))),
                  const SizedBox(width: 10),
                  Expanded(
                      child: _Action(
                          icon: Icons.fact_check_outlined,
                          color: AppColors.credit,
                          label: t(context, 'attendance'),
                          onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const AttendanceScreen())))),
                ]),
                if (d.projects.isNotEmpty) ...[
                  SectionTitle('${t(context, 'active_projects')} (${d.projects.length})', action: t(context, 'see_all'), onAction: () => HomeShell.goTo(context, 1)),
                  for (final f in d.projects.take(3))
                    Padding(
                      padding: const EdgeInsets.only(bottom: 8),
                      child: Panel(
                        child: ListTile(
                          leading: const Icon(Icons.apartment, color: AppColors.primary),
                          title: Text(f.project.s('name'), maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w600)),
                          subtitle: Padding(
                            padding: const EdgeInsets.only(top: 6),
                            child: ClipRRect(
                              borderRadius: BorderRadius.circular(5),
                              child: LinearProgressIndicator(value: f.progress, minHeight: 5, backgroundColor: AppColors.border, color: AppColors.credit),
                            ),
                          ),
                          trailing: Num(money(f.remaining, f.code), style: const TextStyle(fontWeight: FontWeight.w700, color: AppColors.warning, fontSize: 13)),
                          onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => ProjectScreen(projectKey: f.project.key))),
                        ),
                      ),
                    ),
                ],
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
                          subtitle: Text(a.subCategory ?? '', style: const TextStyle(fontSize: 12.5)),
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
                SectionTitle(t(context, 'recent_transactions'), action: t(context, 'see_all'), onAction: () => HomeShell.goTo(context, 3)),
                Panel(
                  child: d.recent.isEmpty
                      ? EmptyState(icon: Icons.swap_horiz, text: t(context, 'no_data'))
                      : Column(children: [
                          for (final x in d.recent) ...[
                            TxnTile(txn: x, onTap: () => showTransaction(context, x.key), menu: txnMenu(context, x)),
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

/// The company's logo and name, as on the website.
class _CompanyHeader extends StatelessWidget {
  const _CompanyHeader({required this.company, this.logo});
  final Map<String, dynamic> company;
  final List<int>? logo;

  @override
  Widget build(BuildContext context) {
    String? field(String k) => company[k] == null || '${company[k]}'.trim().isEmpty ? null : '${company[k]}'.trim();
    final address = field('address');
    final contact = field('contact');
    const small = TextStyle(fontSize: 13, color: AppColors.muted, height: 1.4);
    return Panel(
      padding: const EdgeInsets.all(14),
      child: Row(children: [
        Container(
          width: 64,
          height: 64,
          padding: const EdgeInsets.all(6),
          decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(14), border: Border.all(color: AppColors.border)),
          child: logo == null
              ? const Icon(Icons.bolt, color: AppColors.primary, size: 36)
              : Image.memory(Uint8List.fromList(logo!), fit: BoxFit.contain, errorBuilder: (_, __, ___) => const Icon(Icons.bolt, color: AppColors.primary, size: 36)),
        ),
        const SizedBox(width: 14),
        Expanded(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text('${company['name'] ?? ''}', style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700, color: AppColors.heading, height: 1.35)),
            if (address != null) ...[
              const SizedBox(height: 2),
              Text(address, maxLines: 1, overflow: TextOverflow.ellipsis, style: small),
            ],
            // a phone number never breaks over two lines
            if (contact != null) Text(ltr(contact), maxLines: 1, softWrap: false, overflow: TextOverflow.fade, style: small),
          ]),
        ),
      ]),
    );
  }
}

/// Cash in the safes, by currency (all money of the books nets to zero, so that is the useful figure).
List<Totals> _cash(_Data d) {
  final by = <String, (double, double)>{};
  for (final safe in d.safes) {
    for (final e in (d.balances[safe.key] ?? const <String, Totals>{}).entries) {
      final (c, db) = by[e.key] ?? (0.0, 0.0);
      by[e.key] = (c + e.value.credit, db + e.value.debit);
    }
  }
  final order = [for (final x in d.totals) x.currencyCode];
  int rank(String code) {
    final i = order.indexOf(code);
    return i < 0 ? 99 : i;
  }

  final keys = by.keys.toList()..sort((a, b) => rank(a).compareTo(rank(b)));
  return [for (final k in keys) Totals(k, by[k]!.$1, by[k]!.$2)];
}

class _Hero extends StatelessWidget {
  const _Hero({required this.name, required this.cash, required this.accounts, required this.currencies});
  final String name;
  final List<Totals> cash;
  final int accounts;
  final int currencies;

  @override
  Widget build(BuildContext context) {
    const big = TextStyle(color: Colors.white, fontSize: 28, fontWeight: FontWeight.w700, height: 1.25);
    const small = TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w600, height: 1.3);
    return Container(
      padding: const EdgeInsets.fromLTRB(20, 18, 20, 18),
      decoration: BoxDecoration(gradient: AppColors.gradient, borderRadius: BorderRadius.circular(22)),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Text('${t(context, 'welcome_back')}, $name', style: const TextStyle(color: Color(0xE6FFFFFF), fontSize: 14)),
        const SizedBox(height: 12),
        Text('${t(context, 'cash')} · ${t(context, 'safes')}', style: const TextStyle(color: Color(0xE6FFFFFF), fontSize: 13.5, fontWeight: FontWeight.w500)),
        const SizedBox(height: 2),
        if (cash.isEmpty) const Num('0', style: big),
        for (final (i, c) in cash.indexed)
          Semantics(
            label: '${t(context, 'cash')} ${c.currencyCode}',
            child: Num(money(c.balance, c.currencyCode), style: i == 0 ? big : small),
          ),
        const SizedBox(height: 14),
        Wrap(spacing: 8, runSpacing: 8, children: [
          _chip(Icons.people_alt_outlined, '${t(context, 'total_accounts')}: $accounts'),
          if (currencies > 1) _chip(Icons.currency_exchange, '$currencies ${t(context, 'currency')}'),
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
          Text(text, style: const TextStyle(color: Colors.white, fontSize: 12.5)),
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
  Widget build(BuildContext context) {
    final failed = rejected > 0;
    final color = failed ? AppColors.debit : AppColors.warning;
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: Material(
        color: failed ? AppColors.debitSoft : AppColors.warningSoft,
        borderRadius: BorderRadius.circular(14),
        child: InkWell(
          borderRadius: BorderRadius.circular(14),
          onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const SyncScreen())),
          child: Padding(
            padding: const EdgeInsets.fromLTRB(12, 10, 4, 10),
            child: Row(children: [
              Icon(failed ? Icons.error_outline : Icons.cloud_upload_outlined, color: color),
              const SizedBox(width: 10),
              Expanded(
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Text(failed ? '${t(context, 'failed_changes')}: $rejected' : t(context, 'pending_count', {'n': pending}),
                      style: TextStyle(fontWeight: FontWeight.w600, color: color)),
                  // what went wrong with the first one, in words
                  if (failed)
                    FutureBuilder<List<OutboxItem>>(
                      future: context.read<Repo>().outbox(),
                      builder: (context, snap) {
                        final first = snap.data?.where((i) => i.state == 'rejected').firstOrNull;
                        if (first == null) return const SizedBox.shrink();
                        return Text('${first.summary}\n${refusalText(context, first.message)}',
                            maxLines: 3, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12.5, color: AppColors.text));
                      },
                    ),
                ]),
              ),
              if (failed)
                TextButton(
                  onPressed: () async {
                    final sync = context.read<SyncService>();
                    await context.read<Repo>().retryAll();
                    await sync.touch();
                    await sync.syncNow(full: true);
                  },
                  child: Text(t(context, 'retry')),
                )
              else
                const Icon(Icons.chevron_right),
            ]),
          ),
        ),
      ),
    );
  }
}


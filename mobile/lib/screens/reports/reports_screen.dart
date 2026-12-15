import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../data/models.dart';
import '../../data/panel.dart';
import '../../data/repo.dart';
import '../../l10n.dart';
import '../../theme.dart';
import '../../widgets/common.dart';
import '../../widgets/forms.dart';
import '../../widgets/loader.dart';
import '../account_detail_screen.dart';
import '../transactions_screen.dart';

/// The reports of the website, worked out on the phone from its tables (so they work offline).
class ReportsScreen extends StatelessWidget {
  const ReportsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    Widget item(IconData icon, Color color, String key, Widget page) => ListTile(
          leading: Container(
            width: 38,
            height: 38,
            decoration: BoxDecoration(color: color.withValues(alpha: .12), borderRadius: BorderRadius.circular(10)),
            child: Icon(icon, color: color, size: 20),
          ),
          title: Text(t(context, key), style: const TextStyle(fontWeight: FontWeight.w600)),
          trailing: const Icon(Icons.chevron_right),
          onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => page)),
        );
    return Scaffold(
      appBar: AppBar(title: Text(t(context, 'reports'))),
      body: ListView(padding: const EdgeInsets.all(16), children: [
        SectionTitle(t(context, 'account_reports')),
        Panel(
          child: Column(children: [
            item(Icons.people_alt_outlined, AppColors.primary, 'customer_reports', const BalanceReport(kind: 'customers')),
            const Divider(indent: 66),
            item(Icons.trending_up, AppColors.credit, 'creditors', const BalanceReport(kind: 'creditors')),
            const Divider(indent: 66),
            item(Icons.trending_down, AppColors.debit, 'debtors', const BalanceReport(kind: 'debtors')),
            const Divider(indent: 66),
            item(Icons.menu_book_outlined, AppColors.text, 'journal', const TransactionsScreen(journal: true)),
          ]),
        ),
        SectionTitle(t(context, 'project_reports')),
        Panel(
          child: Column(children: [
            item(Icons.receipt_long_outlined, AppColors.warning, 'project_expenses', const ProjectReport(kind: 'expenses')),
            const Divider(indent: 66),
            item(Icons.inventory_2_outlined, AppColors.primary, 'project_materials', const ProjectReport(kind: 'materials')),
            const Divider(indent: 66),
            item(Icons.payments_outlined, AppColors.credit, 'project_payments', const ProjectReport(kind: 'payments')),
          ]),
        ),
      ]),
    );
  }
}

// ----------------------------------------------------------- account balances

class _Bal {
  _Bal(this.rows, this.types, this.currencies);
  final List<(Account, Totals)> rows;
  final Map<int, String> types;
  final List<Currency> currencies;
}

/// Customer balances, creditors (balance above zero) and debtors (below zero), by account and currency,
/// as the website's reports (active accounts; creditors and debtors leave out sub-category 4).
class BalanceReport extends StatefulWidget {
  const BalanceReport({super.key, required this.kind});
  final String kind;

  @override
  State<BalanceReport> createState() => _BalanceReportState();
}

class _BalanceReportState extends State<BalanceReport> {
  int? _type;
  int? _currency;
  String _query = '';

  @override
  Widget build(BuildContext context) {
    final repo = context.read<Repo>();
    final title = widget.kind == 'customers' ? 'customer_reports' : widget.kind;
    return Scaffold(
      appBar: AppBar(title: Text(t(context, title))),
      body: Loader<_Bal>(
        deps: [_type, _currency, _query],
        load: () async {
          final accounts = await repo.accounts(query: _query);
          final balances = await repo.balancesByAccount();
          final currencies = await repo.currencies();
          final code = currencies.where((c) => c.id == _currency).map((c) => c.code).firstOrNull;
          final rows = <(Account, Totals)>[];
          for (final a in accounts) {
            if (_type != null && a.subCategoryId != _type) continue;
            if (widget.kind != 'customers' && a.subCategoryId == 4) continue;
            for (final b in (balances[a.key]?.values ?? const <Totals>[])) {
              if (code != null && b.currencyCode != code) continue;
              if (widget.kind == 'creditors' && b.balance <= 0.004) continue;
              if (widget.kind == 'debtors' && b.balance >= -0.004) continue;
              rows.add((a, b));
            }
          }
          rows.sort((x, y) => widget.kind == 'debtors' ? x.$2.balance.compareTo(y.$2.balance) : y.$2.balance.compareTo(x.$2.balance));
          final types = {for (final t in await repo.db.query('account_sub_categories', orderBy: 'id')) t['id'] as int: '${t['name']}'};
          return _Bal(rows, types, currencies);
        },
        builder: (context, d) {
          final totals = <String, double>{};
          for (final (_, b) in d.rows) {
            totals[b.currencyCode] = (totals[b.currencyCode] ?? 0) + b.balance;
          }
          return ListView(padding: const EdgeInsets.fromLTRB(16, 4, 16, 24), children: [
            TextField(onChanged: (v) => setState(() => _query = v), decoration: InputDecoration(hintText: t(context, 'search'), prefixIcon: const Icon(Icons.search))),
            const SizedBox(height: 10),
            Row(children: [
              Expanded(child: ChoiceIn<int>(label: t(context, 'account_type'), required: false, value: _type, items: d.types, onChanged: (v) => setState(() => _type = v))),
              const SizedBox(width: 10),
              Expanded(child: ChoiceIn<int>(label: t(context, 'currency'), required: false, value: _currency, items: {for (final c in d.currencies) c.id: c.code}, onChanged: (v) => setState(() => _currency = v))),
            ]),
            const SizedBox(height: 10),
            Wrap(spacing: 8, runSpacing: 8, children: [
              for (final e in totals.entries)
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                  decoration: BoxDecoration(color: e.value < 0 ? AppColors.debitSoft : AppColors.creditSoft, borderRadius: BorderRadius.circular(12)),
                  child: Num(money(e.value, e.key), style: TextStyle(fontWeight: FontWeight.w800, color: e.value < 0 ? AppColors.debit : AppColors.credit)),
                ),
            ]),
            const SizedBox(height: 10),
            Panel(
              child: d.rows.isEmpty
                  ? EmptyState(icon: Icons.query_stats, text: t(context, 'no_data'))
                  : Column(children: [
                      for (final (rowIndex, (a, b)) in d.rows.indexed) ...[
                        Numbered(no: rowIndex + 1, child: ListTile(
                          leading: AccountAvatar(initials: a.initials, color: a.profileBg, size: 38),
                          title: Text(a.name, style: const TextStyle(fontWeight: FontWeight.w600)),
                          subtitle: Text('${ltr(a.code)}  ·  ${t(context, 'credit')} ${ltr(money(b.credit))}  ·  ${t(context, 'debit')} ${ltr(money(b.debit))}', style: const TextStyle(fontSize: 12.5)),
                          trailing: Num(money(b.balance, b.currencyCode), style: TextStyle(fontWeight: FontWeight.w800, color: b.balance < 0 ? AppColors.debit : AppColors.credit)),
                          onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => AccountDetailScreen(accountKey: a.key))),
                        )),
                        const Divider(indent: 72),
                      ],
                    ]),
            ),
          ]);
        },
      ),
    );
  }
}

// ------------------------------------------------------------ project reports

class _Line {
  _Line(this.date, this.project, this.title, this.detail, this.amount, this.currency);
  final String date;
  final String project;
  final String title;
  final String detail;
  final double amount;
  final String currency;
}

class _Proj {
  _Proj(this.lines, this.projects);
  final List<_Line> lines;
  final Map<int, R> projects;
}

/// Project expenses, materials or payments over all projects or one, between two dates.
class ProjectReport extends StatefulWidget {
  const ProjectReport({super.key, required this.kind});
  final String kind;

  @override
  State<ProjectReport> createState() => _ProjectReportState();
}

class _ProjectReportState extends State<ProjectReport> {
  int? _project;
  DateTime? _from;
  DateTime? _to;

  bool _inRange(String date) {
    final d = date.split('T').first;
    return (_from == null || d.compareTo(isoDay(_from!)) >= 0) && (_to == null || d.compareTo(isoDay(_to!)) <= 0);
  }

  @override
  Widget build(BuildContext context) {
    final panel = context.read<PanelStore>();
    final repo = context.read<Repo>();
    return Scaffold(
      appBar: AppBar(title: Text(t(context, 'project_${widget.kind}'))),
      body: Loader<_Proj>(
        deps: [_project, _from, _to],
        load: () async {
          final projects = await panel.byId('projects');
          final currencies = await repo.currenciesById();
          final accounts = await repo.accountsById();
          final lines = <_Line>[];
          bool want(Object? id) => _project == null || '$id' == '$_project';
          String name(Object? id) => projects[int.tryParse('$id')]?.s('name') ?? '—';
          switch (widget.kind) {
            case 'expenses':
              for (final e in await repo.db.query('expenses', where: 'project_id IS NOT NULL')) {
                if (!want(e['project_id']) || !_inRange('${e['expense_date']}')) continue;
                lines.add(_Line('${e['expense_date']}', name(e['project_id']), (e['description'] as String?) ?? t(context, 'expenses'),
                    accounts[e['paid_from_account_id']]?.name ?? '', double.tryParse('${e['amount']}') ?? 0, currencies[e['currency_id']]?.code ?? ''));
              }
            case 'materials':
              final mats = await panel.byId('materials');
              for (final m in await panel.all('project_materials')) {
                if (!want(m.d['project_id']) || !_inRange(m.s('created_at'))) continue;
                final mat = mats[m.i('material_id')];
                lines.add(_Line(m.s('created_at'), name(m.d['project_id']), mat?.s('name') ?? t(context, 'material'),
                    ltr('${money(m.n('quantity'))} ${mat?.s('unit') ?? ''} × ${money(m.n('unit_price'))}'), m.n('total_cost'), currencies[m.i('currency_id')]?.code ?? ''));
              }
            case 'payments':
              for (final p in await panel.all('project_payments')) {
                if (!want(p.d['project_id']) || !_inRange(p.s('payment_date'))) continue;
                lines.add(_Line(p.s('payment_date'), name(p.d['project_id']), accounts[p.i('client_account_id')]?.name ?? t(context, 'client'), p.sn('note') ?? '',
                    p.n('amount'), currencies[p.i('currency_id')]?.code ?? ''));
              }
          }
          lines.sort((a, b) => b.date.compareTo(a.date));
          return _Proj(lines, projects);
        },
        builder: (context, d) {
          final totals = <String, double>{};
          for (final l in d.lines) {
            totals[l.currency] = (totals[l.currency] ?? 0) + l.amount;
          }
          return ListView(padding: const EdgeInsets.fromLTRB(16, 4, 16, 24), children: [
            ChoiceIn<int>(
              label: t(context, 'project'),
              required: false,
              icon: Icons.apartment_outlined,
              value: _project,
              items: {for (final p in d.projects.values) p.id!: p.s('name')},
              onChanged: (v) => setState(() => _project = v),
            ),
            const SizedBox(height: 10),
            Row(children: [
              Expanded(child: DateIn(label: t(context, 'from_date'), value: _from, optional: true, onChanged: (v) => setState(() => _from = v))),
              const SizedBox(width: 10),
              Expanded(child: DateIn(label: t(context, 'to_date'), value: _to, optional: true, onChanged: (v) => setState(() => _to = v))),
            ]),
            const SizedBox(height: 10),
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(gradient: AppColors.gradient, borderRadius: BorderRadius.circular(18)),
              child: Row(children: [
                Text('${t(context, 'total')} · ${d.lines.length} ${t(context, 'records')}', style: const TextStyle(color: Colors.white70)),
                const Spacer(),
                Column(crossAxisAlignment: CrossAxisAlignment.end, children: [
                  if (totals.isEmpty) const Num('0', style: TextStyle(color: Colors.white, fontSize: 20, fontWeight: FontWeight.w800)),
                  for (final e in totals.entries) Num(money(e.value, e.key), style: const TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800)),
                ]),
              ]),
            ),
            const SizedBox(height: 12),
            Panel(
              child: d.lines.isEmpty
                  ? EmptyState(icon: Icons.query_stats, text: t(context, 'no_data'))
                  : Column(children: [
                      for (final (rowIndex, l) in d.lines.indexed) ...[
                        Numbered(no: rowIndex + 1, child: ListTile(
                          title: Text(l.title, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w600)),
                          subtitle: Text('${ltr(sdate(l.date))}  ·  ${l.project}${l.detail.isEmpty ? '' : '  ·  ${l.detail}'}', maxLines: 2, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12.5)),
                          trailing: Num(money(l.amount, l.currency), style: const TextStyle(fontWeight: FontWeight.w700)),
                        )),
                        const Divider(indent: 16, endIndent: 16),
                      ],
                    ]),
            ),
          ]);
        },
      ),
    );
  }
}

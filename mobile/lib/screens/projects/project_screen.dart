import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../data/models.dart';
import '../../data/panel.dart';
import '../../data/repo.dart';
import '../../data/sync.dart';
import '../../l10n.dart';
import '../../theme.dart';
import '../../widgets/common.dart';
import '../../widgets/forms.dart';
import '../../widgets/loader.dart';
import 'project_common.dart';
import 'project_form.dart';
import 'project_parts.dart';

/// Everything about one project, in the tabs of the website's project page.
class ProjectBundle {
  ProjectBundle({
    required this.facts,
    required this.expenses,
    required this.assigned,
    required this.attendance,
    required this.shares,
    required this.employees,
    required this.materials,
    required this.accounts,
  });

  final ProjectFacts facts;
  final List<ExpenseItem> expenses;
  final List<R> assigned;
  final Map<String, String> attendance; // 'employeeId|date' → status
  final List<R> shares;
  final Map<int, R> employees;
  final Map<int, R> materials;
  final Map<int, Account> accounts;

  R get project => facts.project;
}

/// An expense of the project: from the server, or a preview of a change not sent yet.
class ExpenseItem {
  ExpenseItem({required this.key, this.id, required this.amount, required this.date, this.description, this.paidFrom, this.vendor, this.paidFromId, this.vendorId, this.currencyId, this.employeeId, this.pending = false});
  final String key;
  final int? id;
  final double amount;
  final String date;
  final String? description;
  final String? paidFrom;
  final String? vendor;
  final int? paidFromId;
  final int? vendorId;
  final int? currencyId;
  /// Set on a wage booked when the project was completed.
  final int? employeeId;
  final bool pending;
}

Future<ProjectBundle?> loadProject(BuildContext context, String key) async {
  final panel = context.read<PanelStore>();
  final repo = context.read<Repo>();
  var project = await panel.one('projects', key);
  if (project == null && key.startsWith('uuid:')) {
    // made on the phone and since saved under its server id
    final rows = await panel.db.query('outbox', where: 'entity_key = ?', whereArgs: ['projects|$key']);
    if (rows.isEmpty) return null;
  }
  if (project == null) return null;
  final match = project.id ?? project.ref;
  bool mine(R r) => r.d['project_id'] == match || (project.id != null && '${r.d['project_id']}' == '${project.id}');

  final accounts = await repo.accountsById();
  final currencies = await repo.currenciesById();
  final payments = (await panel.all('project_payments', where: mine))..sort((a, b) => b.s('payment_date').compareTo(a.s('payment_date')));
  final usedMaterials = (await panel.all('project_materials', where: mine))..sort((a, b) => b.s('created_at').compareTo(a.s('created_at')));

  // expenses: the server's, with the phone's changes over them
  final previews = {for (final r in await panel.all('_expenses', where: mine)) r.key: r};
  final expenses = <ExpenseItem>[];
  if (project.id != null) {
    for (final e in await repo.projectExpenses(project.id!)) {
      final preview = previews.remove('id:${e['id']}');
      if (preview?.b('_deleted') == true) continue;
      final d = preview?.d ?? e;
      expenses.add(ExpenseItem(
        key: 'id:${e['id']}',
        id: e['id'] as int,
        amount: double.tryParse('${d['amount']}') ?? 0,
        date: '${d['expense_date']}',
        description: d['description'] as String?,
        paidFromId: int.tryParse('${d['paid_from_account_id']}'),
        vendorId: int.tryParse('${d['vendor_account_id'] ?? ''}'),
        currencyId: int.tryParse('${d['currency_id']}'),
        employeeId: int.tryParse('${d['employee_id'] ?? ''}'),
        paidFrom: accounts[int.tryParse('${d['paid_from_account_id']}')]?.name,
        vendor: accounts[int.tryParse('${d['vendor_account_id'] ?? ''}')]?.name,
        pending: preview != null,
      ));
    }
  }
  for (final p in previews.values.where((p) => p.key.startsWith('uuid:'))) {
    expenses.insert(0, ExpenseItem(
      key: p.key,
      amount: p.n('amount'),
      date: p.s('expense_date'),
      description: p.sn('description'),
      paidFrom: accounts[p.i('paid_from_account_id')]?.name,
      vendor: accounts[p.i('vendor_account_id')]?.name,
      pending: true,
    ));
  }

  final attendance = <String, String>{};
  for (final a in await panel.all('employee_attendances', where: mine)) {
    attendance['${a.d['employee_id']}|${a.s('date').substring(0, 10)}'] = a.s('status');
  }
  for (final a in await panel.all('_attendance', where: mine)) {
    attendance['${a.d['employee_id']}|${a.s('date')}'] = a.s('status');
  }

  return ProjectBundle(
    facts: ProjectFacts(project, payments, usedMaterials, accounts[project.i('client_account_id')], currencies[project.i('currency_id')],
        other: [for (final e in expenses) (e.amount, e.currencyId)], currencies: currencies),
    expenses: expenses,
    assigned: (await panel.all('project_employee', where: mine))..sort((a, b) => (a.i('employee_id') ?? 0).compareTo(b.i('employee_id') ?? 0)),
    attendance: attendance,
    shares: await panel.all('project_profit_share_details', where: mine),
    employees: await panel.byId('employees'),
    materials: await panel.byId('materials'),
    accounts: accounts,
  );
}

class ProjectScreen extends StatelessWidget {
  const ProjectScreen({super.key, required this.projectKey});
  final String projectKey;

  @override
  Widget build(BuildContext context) {
    return Loader<ProjectBundle?>(
      load: () => loadProject(context, projectKey),
      builder: (context, b) {
        if (b == null) return Scaffold(appBar: AppBar(), body: EmptyState(icon: Icons.apartment_outlined, text: t(context, 'needs_sync_first')));
        final p = b.project;
        return DefaultTabController(
          length: 6,
          child: Scaffold(
            appBar: AppBar(
              title: Text(p.s('name'), overflow: TextOverflow.ellipsis),
              actions: [
                const SyncChip(),
                PopupMenuButton<String>(
                  tooltip: t(context, 'actions'),
                  onSelected: (v) => _menu(context, v, b),
                  itemBuilder: (c) => [
                    PopupMenuItem(value: 'edit', child: Text(t(c, 'edit_project'))),
                    if (p.s('status') != 'completed') PopupMenuItem(value: 'complete', child: Text(t(c, 'mark_completed'))),
                    PopupMenuItem(value: 'delete', child: Text(t(c, 'delete'), style: const TextStyle(color: AppColors.debit))),
                  ],
                ),
              ],
              bottom: TabBar(
                isScrollable: true,
                tabAlignment: TabAlignment.start,
                tabs: [
                  Tab(text: t(context, 'overview')),
                  Tab(text: '${t(context, 'expenses')} (${b.expenses.length})'),
                  Tab(text: '${t(context, 'materials')} (${b.facts.materials.length})'),
                  Tab(text: '${t(context, 'payments')} (${b.facts.payments.length})'),
                  Tab(text: '${t(context, 'employees')} (${b.assigned.length})'),
                  Tab(text: t(context, 'attendance')),
                ],
              ),
            ),
            body: RefreshIndicator(
              onRefresh: () => context.read<SyncService>().syncNow(),
              child: TabBarView(children: [
                _Overview(b: b),
                ProjectExpensesTab(b: b),
                ProjectMaterialsTab(b: b),
                ProjectPaymentsTab(b: b),
                ProjectEmployeesTab(b: b),
                ProjectAttendanceTab(b: b),
              ]),
            ),
          ),
        );
      },
    );
  }

  Future<void> _menu(BuildContext context, String action, ProjectBundle b) async {
    final p = b.project;
    final panel = context.read<PanelStore>();
    switch (action) {
      case 'edit':
        Navigator.push(context, MaterialPageRoute(builder: (_) => ProjectForm(project: p)));
      case 'complete':
        if (await confirm(context, t(context, 'mark_completed_confirm'), action: t(context, 'mark_completed'), danger: false) && context.mounted) {
          await saveAndSend(context, () => panel.change(method: 'POST', path: 'admin/projects/${p.ref}/mark-completed', label: '${t(context, 'mark_completed')}: ${p.s('name')}'), pop: false);
        }
      case 'delete':
        if (await confirm(context, t(context, 'delete_project')) && context.mounted) {
          final ok = await saveAndSend(context, () => panel.change(method: 'DELETE', path: 'admin/projects/${p.ref}', table: 'projects', deletes: p.key, label: p.s('name')), pop: false);
          if (ok && context.mounted) Navigator.pop(context);
        }
    }
  }
}

class _Overview extends StatelessWidget {
  const _Overview({required this.b});
  final ProjectBundle b;

  @override
  Widget build(BuildContext context) {
    final f = b.facts;
    final p = b.project;
    final c = f.code;
    return ListView(padding: const EdgeInsets.all(16), children: [
      Container(
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(gradient: AppColors.gradient, borderRadius: BorderRadius.circular(18)),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Row(children: [
            Expanded(child: Num(p.s('code'), style: const TextStyle(color: Colors.white70))),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
              decoration: BoxDecoration(color: Colors.white.withValues(alpha: .18), borderRadius: BorderRadius.circular(10)),
              child: Text(t(context, p.s('status')), style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w700, fontSize: 12.5)),
            ),
          ]),
          const SizedBox(height: 8),
          Text(t(context, 'contract_amount'), style: const TextStyle(color: Colors.white70, fontSize: 12.5)),
          Num(money(f.contract, c), style: const TextStyle(color: Colors.white, fontSize: 26, fontWeight: FontWeight.w800)),
          const SizedBox(height: 10),
          ClipRRect(
            borderRadius: BorderRadius.circular(6),
            child: LinearProgressIndicator(value: f.progress, minHeight: 7, backgroundColor: Colors.white24, color: Colors.white),
          ),
          const SizedBox(height: 6),
          Row(children: [
            Text('${t(context, 'received')}: ', style: const TextStyle(color: Colors.white70, fontSize: 12.5)),
            Num(money(f.received, c), style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w700, fontSize: 12.5)),
            const Spacer(),
            Num('${(f.progress * 100).round()}%', style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w700)),
          ]),
        ]),
      ),
      const SizedBox(height: 12),
      Panel(
        child: Column(children: [
          // the same figures, in the same order, as the website's project page
          _Fig(t(context, 'contract_amount'), t(context, 'fin_contract_hint'), money(f.contract, c)),
          const Divider(indent: 14, endIndent: 14),
          _Fig(t(context, 'payments'), t(context, 'fin_received_hint'), money(f.received, c), color: AppColors.credit),
          const Divider(indent: 14, endIndent: 14),
          _Fig(t(context, 'remaining'), t(context, 'fin_remaining_hint'), money(f.remaining, c), color: f.remaining > 0 ? AppColors.warning : AppColors.muted),
          const Divider(indent: 14, endIndent: 14),
          _Fig(t(context, 'total_expenses'), '${t(context, 'materials_cost')} ${money(f.materialsCost, c)} + ${t(context, 'other_expenses')} ${money(f.otherCost, c)}', money(f.expenses, c), color: AppColors.debit),
          const Divider(indent: 14, endIndent: 14),
          _Fig(t(context, 'net_profit'), t(context, 'fin_profit_hint'), money(f.profit, c), color: f.profit >= 0 ? AppColors.credit : AppColors.debit, bold: true),
          const Divider(indent: 14, endIndent: 14),
          _Fig(t(context, 'cash_in_hand'), t(context, 'fin_cash_hint'), money(f.cash, c), color: f.cash >= 0 ? AppColors.primary : AppColors.debit),
        ]),
      ),
      const SizedBox(height: 12),
      Panel(
        child: Column(children: [
          InfoRow(t(context, 'client'), f.client?.name ?? '—'),
          const Divider(indent: 14, endIndent: 14),
          InfoRow(t(context, 'location'), p.sn('location') ?? '—'),
          const Divider(indent: 14, endIndent: 14),
          InfoRow(t(context, 'start_date'), sdate(p.s('start_date'))),
          const Divider(indent: 14, endIndent: 14),
          InfoRow(t(context, 'end_date'), sdate(p.sn('end_date'))),
          if (p.sn('description') != null) ...[
            const Divider(indent: 14, endIndent: 14),
            Padding(padding: const EdgeInsets.all(14), child: Text(p.s('description'))),
          ],
        ]),
      ),
      SectionTitle(t(context, 'employee_earnings')),
      Panel(child: _Earnings(b: b, f: f)),
    ]);
  }
}

/// A figure of the project's money: its name, how it is worked out, the amount.
class _Fig extends StatelessWidget {
  const _Fig(this.label, this.hint, this.value, {this.color = AppColors.heading, this.bold = false});
  final String label;
  final String hint;
  final String value;
  final Color color;
  final bool bold;

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
        child: Row(children: [
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(label, style: TextStyle(fontWeight: bold ? FontWeight.w700 : FontWeight.w600, color: AppColors.heading)),
              Text(hint, style: const TextStyle(fontSize: 12, color: AppColors.muted)),
            ]),
          ),
          const SizedBox(width: 8),
          Num(value, style: TextStyle(fontWeight: FontWeight.w700, fontSize: bold ? 16 : 14.5, color: color)),
        ]),
      );
}

/// Each employee's earnings from the project: salary for the days worked, profit share, and both,
/// with the totals. Completed: what was booked. Before: what completion would book now (the
/// website's rule: wages first, then 10% of the profit left, split by share weight).
class _Earnings extends StatelessWidget {
  const _Earnings({required this.b, required this.f});
  final ProjectBundle b;
  final ProjectFacts f;

  static const rate = 0.10;

  static double wageFor(R? e, int days) {
    if (e == null || days <= 0) return 0;
    return switch (e.s('salary_type')) {
      'daily' => days * e.n('daily_wage'),
      'monthly' => days * e.n('monthly_salary') / 30,
      _ => 0,
    };
  }

  @override
  Widget build(BuildContext context) {
    final completed = b.project.s('status') == 'completed';
    final team = b.assigned;
    final days = <int, int>{};
    b.attendance.forEach((k, status) {
      if (['present', 'half_day', 'on_site'].contains(status)) {
        final id = int.tryParse(k.split('|').first);
        if (id != null) days[id] = (days[id] ?? 0) + 1;
      }
    });
    final salary = <int, double>{
      for (final a in team)
        a.i('employee_id') ?? 0: completed
            ? b.expenses.where((e) => e.employeeId == a.i('employee_id')).fold(0, (s, e) => s + e.amount)
            : wageFor(b.employees[a.i('employee_id')], days[a.i('employee_id')] ?? 0),
    };
    final pending = completed ? 0.0 : salary.values.fold<double>(0, (s, v) => s + v);
    final profitLeft = f.profit - pending;
    final pool = (profitLeft > 0 ? profitLeft : 0) * rate;
    final weights = team.fold<double>(0, (s, a) => s + a.n('share_weight'));
    double shareOf(R a) => completed
        ? b.shares.where((s) => s.i('employee_id') == a.i('employee_id')).fold(0, (s, r) => s + r.n('amount'))
        : (weights > 0 ? pool * a.n('share_weight') / weights : 0);

    final c = f.code;
    final totSalary = team.fold<double>(0, (s, a) => s + (salary[a.i('employee_id')] ?? 0));
    final totShare = team.fold<double>(0, (s, a) => s + shareOf(a));
    const head = TextStyle(fontSize: 12, color: AppColors.muted, fontWeight: FontWeight.w600);
    Widget cell(String v, {bool bold = false, Color? color}) =>
        Expanded(flex: 3, child: Num(v, textAlign: TextAlign.end, style: TextStyle(fontSize: 13, fontWeight: bold ? FontWeight.w800 : FontWeight.w600, color: color)));

    return Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
      Padding(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 6),
        child: Text(completed ? t(context, 'earnings_booked') : t(context, 'share_preview_note', {'rate': (rate * 100).round()}),
            style: const TextStyle(color: AppColors.muted, fontSize: 12.5)),
      ),
      if (team.isEmpty)
        Padding(padding: const EdgeInsets.all(16), child: Text(t(context, 'no_data'), style: const TextStyle(color: AppColors.muted)))
      else ...[
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
          child: Row(children: [
            Expanded(flex: 4, child: Text(t(context, 'employee'), style: head)),
            Expanded(flex: 3, child: Text(t(context, 'total_salary'), textAlign: TextAlign.end, style: head)),
            Expanded(flex: 3, child: Text(t(context, 'profit_share'), textAlign: TextAlign.end, style: head)),
            Expanded(flex: 3, child: Text(t(context, 'total'), textAlign: TextAlign.end, style: head)),
          ]),
        ),
        const Divider(height: 1),
        for (final (i, a) in team.indexed)
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 9),
            child: Row(children: [
              Expanded(
                flex: 4,
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  Text('${i + 1}. ${b.employees[a.i('employee_id')]?.s('name') ?? '#${a.s('employee_id')}'}', maxLines: 1, overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontWeight: FontWeight.w600)),
                  Text('${t(context, 'days')}: ${days[a.i('employee_id')] ?? 0}  ·  ${t(context, 'share_weight')}: ${a.s('share_weight')}',
                      style: const TextStyle(fontSize: 11.5, color: AppColors.muted)),
                ]),
              ),
              cell(money(salary[a.i('employee_id')] ?? 0)),
              cell(money(shareOf(a)), color: AppColors.credit),
              cell(money((salary[a.i('employee_id')] ?? 0) + shareOf(a)), bold: true),
            ]),
          ),
        const Divider(height: 1),
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
          child: Row(children: [
            Expanded(flex: 4, child: Text(t(context, 'total'), style: const TextStyle(fontWeight: FontWeight.w800))),
            cell(money(totSalary), bold: true),
            cell(money(totShare), bold: true, color: AppColors.credit),
            cell(money(totSalary + totShare), bold: true),
          ]),
        ),
      ],
      const Divider(height: 1),
      InfoRow(t(context, 'company_profit'), money(profitLeft - totShare, c), bold: true),
    ]);
  }
}

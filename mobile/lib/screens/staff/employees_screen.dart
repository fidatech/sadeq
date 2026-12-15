import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../data/panel.dart';
import '../../data/sync.dart';
import '../../l10n.dart';
import '../../shamsi.dart';
import '../../theme.dart';
import '../../widgets/common.dart';
import '../../widgets/forms.dart';
import '../../widgets/loader.dart';
import '../account_detail_screen.dart';
import '../projects/project_parts.dart' show attendanceColor, attendanceStatuses;

/// The employees, like the website's Employee List.
class EmployeesScreen extends StatefulWidget {
  const EmployeesScreen({super.key});

  @override
  State<EmployeesScreen> createState() => _EmployeesScreenState();
}

class _EmployeesScreenState extends State<EmployeesScreen> {
  String _query = '';
  bool _activeOnly = true;

  @override
  Widget build(BuildContext context) {
    final panel = context.read<PanelStore>();
    return Scaffold(
      appBar: AppBar(title: Text(t(context, 'employees')), actions: const [SyncChip()]),
      floatingActionButton: FloatingActionButton.extended(
        heroTag: 'employees-fab',
        icon: const Icon(Icons.person_add_alt),
        label: Text(t(context, 'new_employee')),
        onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const EmployeeForm())),
      ),
      body: RefreshIndicator(
        onRefresh: () => context.read<SyncService>().syncNow(),
        child: Loader<List<R>>(
          deps: [_query, _activeOnly],
          load: () async {
            final q = _query.trim().toLowerCase();
            final list = await panel.all('employees',
                where: (e) => (!_activeOnly || e.b('is_active')) && (q.isEmpty || '${e.s('name')} ${e.s('position')} ${e.s('phone')}'.toLowerCase().contains(q)));
            list.sort((a, b) => a.s('name').toLowerCase().compareTo(b.s('name').toLowerCase()));
            return list;
          },
          builder: (context, list) => ListView(padding: const EdgeInsets.fromLTRB(16, 0, 16, 96), children: [
            TextField(onChanged: (v) => setState(() => _query = v), decoration: InputDecoration(hintText: t(context, 'search'), prefixIcon: const Icon(Icons.search))),
            const SizedBox(height: 8),
            Row(children: [
              ChoiceChip(label: Text(t(context, 'active')), selected: _activeOnly, onSelected: (_) => setState(() => _activeOnly = true)),
              const SizedBox(width: 8),
              ChoiceChip(label: Text(t(context, 'all')), selected: !_activeOnly, onSelected: (_) => setState(() => _activeOnly = false)),
            ]),
            const SizedBox(height: 8),
            Panel(
              child: list.isEmpty
                  ? EmptyState(icon: Icons.badge_outlined, text: t(context, 'no_data'))
                  : Column(children: [
                      for (final (rowIndex, e) in list.indexed) ...[
                        Numbered(no: rowIndex + 1, child: ListTile(
                          leading: AccountAvatar(initials: e.s('name').isEmpty ? '?' : e.s('name').characters.first.toUpperCase(), color: e.b('is_active') ? '#4D96FF' : '#9AA3B2', size: 40),
                          title: Row(children: [
                            Flexible(child: Text(e.s('name'), overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w600))),
                            if (e.pending) const Padding(padding: EdgeInsetsDirectional.only(start: 6), child: PendingBadge()),
                          ]),
                          subtitle: Text([e.sn('position'), t(context, e.s('salary_type') == 'monthly' ? 'monthly' : 'daily')].whereType<String>().join('  ·  ')),
                          contentPadding: const EdgeInsetsDirectional.only(start: 16, end: 4),
                          trailing: Row(mainAxisSize: MainAxisSize.min, children: [
                            Num(money(e.s('salary_type') == 'monthly' ? e.n('monthly_salary') : e.n('daily_wage')), style: const TextStyle(fontWeight: FontWeight.w700)),
                            RowMenu(
                              onEdit: () => Navigator.push(context, MaterialPageRoute(builder: (_) => EmployeeForm(employee: e))),
                              onDelete: () => context.read<PanelStore>().change(method: 'DELETE', path: 'admin/employees/${e.ref}', table: 'employees', deletes: e.key, label: e.s('name')),
                            ),
                          ]),
                          onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => EmployeeScreen(employeeKey: e.key))),
                        )),
                        if (e != list.last) const Divider(indent: 72),
                      ],
                    ]),
            ),
          ]),
        ),
      ),
    );
  }
}

class _Detail {
  _Detail(this.e, this.attendance, this.salaries, this.projects);
  final R? e;
  final List<R> attendance;
  final List<R> salaries;
  final List<String> projects;
}

/// One employee: details, this month's attendance, salary payments and projects.
class EmployeeScreen extends StatelessWidget {
  const EmployeeScreen({super.key, required this.employeeKey});
  final String employeeKey;

  @override
  Widget build(BuildContext context) {
    final panel = context.read<PanelStore>();
    final lang = Localizations.localeOf(context).languageCode;
    return Loader<_Detail>(
      load: () async {
        final e = await panel.one('employees', employeeKey);
        bool mine(R r) => e != null && (r.d['employee_id'] == e.id || r.d['employee_id'] == e.ref);
        final from = isoDay(DateTime.now().subtract(const Duration(days: 30)));
        final attendance = (await panel.all('employee_attendances', where: (r) => mine(r) && r.s('date').compareTo(from) >= 0))..sort((a, b) => b.s('date').compareTo(a.s('date')));
        final salaries = (await panel.all('salary_payments', where: mine))..sort((a, b) => b.s('payment_date').compareTo(a.s('payment_date')));
        final projects = await panel.byId('projects');
        final assigned = await panel.all('project_employee', where: mine);
        return _Detail(e, attendance, salaries, [for (final a in assigned) projects[a.i('project_id')]?.s('name') ?? '#${a.s('project_id')}']);
      },
      builder: (context, d) {
        final e = d.e;
        if (e == null) return Scaffold(appBar: AppBar(), body: EmptyState(icon: Icons.badge_outlined, text: t(context, 'needs_sync_first')));
        final counts = <String, int>{};
        for (final a in d.attendance) {
          counts[a.s('status')] = (counts[a.s('status')] ?? 0) + 1;
        }
        return Scaffold(
          appBar: AppBar(title: Text(e.s('name')), actions: [
            IconButton(tooltip: t(context, 'edit'), icon: const Icon(Icons.edit_outlined), onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => EmployeeForm(employee: e)))),
            IconButton(
              tooltip: t(context, 'delete'),
              icon: const Icon(Icons.delete_outline),
              onPressed: () async {
                if (await confirm(context, t(context, 'delete_confirm_any')) && context.mounted) {
                  final ok = await saveAndSend(context, () => panel.change(method: 'DELETE', path: 'admin/employees/${e.ref}', table: 'employees', deletes: e.key, label: e.s('name')), pop: false);
                  if (ok && context.mounted) Navigator.pop(context);
                }
              },
            ),
          ]),
          body: ListView(padding: const EdgeInsets.all(16), children: [
            Panel(
              child: Column(children: [
                InfoRow(t(context, 'position'), e.sn('position') ?? '—'),
                const Divider(indent: 14, endIndent: 14),
                InfoRow(t(context, 'phone'), e.sn('phone') ?? '—'),
                const Divider(indent: 14, endIndent: 14),
                InfoRow(t(context, 'salary_type'), t(context, e.s('salary_type') == 'monthly' ? 'monthly' : 'daily')),
                const Divider(indent: 14, endIndent: 14),
                InfoRow(t(context, e.s('salary_type') == 'monthly' ? 'monthly_salary' : 'daily_wage'),
                    money(e.s('salary_type') == 'monthly' ? e.n('monthly_salary') : e.n('daily_wage')), bold: true),
                const Divider(indent: 14, endIndent: 14),
                InfoRow(t(context, 'joining_date'), sdate(e.sn('joining_date'))),
                const Divider(indent: 14, endIndent: 14),
                InfoRow(t(context, 'status'), t(context, e.b('is_active') ? 'active' : 'inactive_short')),
              ]),
            ),
            if (e.i('account_id') != null) ...[
              const SizedBox(height: 10),
              OutlinedButton.icon(
                icon: const Icon(Icons.account_balance_wallet_outlined),
                label: Text(t(context, 'statement')),
                onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => AccountDetailScreen(accountKey: 'id:${e.i('account_id')}'))),
              ),
            ],
            SectionTitle('${t(context, 'attendance')} · 30'),
            Panel(
              padding: const EdgeInsets.all(12),
              child: Wrap(spacing: 8, runSpacing: 8, children: [
                for (final s in attendanceStatuses)
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                    decoration: BoxDecoration(color: attendanceColor(s).withValues(alpha: .1), borderRadius: BorderRadius.circular(10)),
                    child: Text('${t(context, s)}: ${counts[s] ?? 0}', style: TextStyle(color: attendanceColor(s), fontWeight: FontWeight.w700)),
                  ),
              ]),
            ),
            if (d.projects.isNotEmpty) ...[
              SectionTitle(t(context, 'projects')),
              Panel(child: Column(children: [for (final p in d.projects) ListTile(leading: const Icon(Icons.apartment_outlined), title: Text(p))])),
            ],
            SectionTitle(t(context, 'salary')),
            Panel(
              child: d.salaries.isEmpty
                  ? EmptyState(icon: Icons.payments_outlined, text: t(context, 'no_data'))
                  : Column(children: [
                      for (final (rowIndex, s) in d.salaries.indexed)
                        Numbered(no: rowIndex + 1, child: ListTile(
                          title: Text('${shamsiMonths[lang]![(s.i('month') ?? 1) - 1]} ${s.s('year')}'),
                          subtitle: Text('${ltr(sdate(s.s('payment_date')))}  ·  ${t(context, 'present')}: ${s.s('present_days')}'),
                          trailing: Num(money(s.n('salary_amount')), style: const TextStyle(fontWeight: FontWeight.w700, color: AppColors.credit)),
                        )),
                    ]),
            ),
          ]),
        );
      },
    );
  }
}

/// A new employee or a change to one (the website's form; the website makes the employee's account).
class EmployeeForm extends StatefulWidget {
  const EmployeeForm({super.key, this.employee});
  final R? employee;

  @override
  State<EmployeeForm> createState() => _EmployeeFormState();
}

class _EmployeeFormState extends State<EmployeeForm> {
  final _form = GlobalKey<FormState>();
  late final _name = TextEditingController(text: widget.employee?.s('name'));
  late final _phone = TextEditingController(text: widget.employee?.s('phone'));
  late final _position = TextEditingController(text: widget.employee?.s('position'));
  late final _wage = TextEditingController(text: widget.employee == null ? '' : money(widget.employee!.n(widget.employee!.s('salary_type') == 'monthly' ? 'monthly_salary' : 'daily_wage')).replaceAll(',', ''));
  late String _type = widget.employee?.s('salary_type') == 'monthly' ? 'monthly' : 'daily';
  late DateTime? _joined = widget.employee?.date('joining_date');
  late bool _active = widget.employee?.b('is_active') ?? true;
  bool _busy = false;

  Future<void> _save() async {
    if (!_form.currentState!.validate()) return;
    setState(() => _busy = true);
    final wage = NumIn.parse(_wage.text);
    final body = {
      'name': _name.text.trim(),
      'phone': _phone.text.trim().isEmpty ? null : _phone.text.trim(),
      'position': _position.text.trim().isEmpty ? null : _position.text.trim(),
      'salary_type': _type,
      'daily_wage': _type == 'daily' ? wage : null,
      'monthly_salary': _type == 'monthly' ? wage : null,
      'joining_date': _joined == null ? null : isoDay(_joined!),
      'is_active': _active ? 1 : 0,
    };
    final e = widget.employee;
    final panel = context.read<PanelStore>();
    await saveAndSend(
      context,
      () => e == null
          ? panel.change(method: 'POST', path: 'admin/employees', body: body, table: 'employees', creates: 'employees', local: body, label: _name.text.trim())
          : panel.change(method: 'PUT', path: 'admin/employees/${e.ref}', body: body, table: 'employees', updates: e.key, local: body, label: _name.text.trim()),
    );
    if (mounted) setState(() => _busy = false);
  }

  @override
  Widget build(BuildContext context) => FormPage(
        title: t(context, widget.employee == null ? 'new_employee' : 'edit_employee'),
        formKey: _form,
        busy: _busy,
        onSave: _save,
        children: [
          TextIn(_name, t(context, 'employee'), icon: Icons.badge_outlined, required: true),
          TextIn(_phone, t(context, 'phone'), icon: Icons.phone_outlined, ltr: true, keyboard: TextInputType.phone),
          TextIn(_position, t(context, 'position'), icon: Icons.work_outline),
          SegmentedButton<String>(
            segments: [ButtonSegment(value: 'daily', label: Text(t(context, 'daily'))), ButtonSegment(value: 'monthly', label: Text(t(context, 'monthly')))],
            selected: {_type},
            onSelectionChanged: (s) => setState(() => _type = s.first),
          ),
          NumIn(_wage, t(context, _type == 'monthly' ? 'monthly_salary' : 'daily_wage')),
          DateIn(label: t(context, 'joining_date'), value: _joined, optional: true, onChanged: (d) => setState(() => _joined = d)),
          SwitchListTile(contentPadding: EdgeInsets.zero, value: _active, onChanged: (v) => setState(() => _active = v), title: Text(t(context, 'active'))),
        ],
      );
}

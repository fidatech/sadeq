import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../data/models.dart';
import '../../data/panel.dart';
import '../../l10n.dart';
import '../../theme.dart';
import '../../widgets/common.dart';
import '../../widgets/forms.dart';
import 'project_screen.dart';

/// A list inside a tab, with an Add button on top.
class _TabList extends StatelessWidget {
  const _TabList({required this.addLabel, required this.onAdd, required this.children, required this.empty});
  final String addLabel;
  final VoidCallback onAdd;
  final List<Widget> children;
  final IconData empty;

  @override
  Widget build(BuildContext context) => ListView(padding: const EdgeInsets.all(16), children: [
        OutlinedButton.icon(onPressed: onAdd, icon: const Icon(Icons.add), label: Text(addLabel)),
        const SizedBox(height: 12),
        Panel(
          child: children.isEmpty
              ? EmptyState(icon: empty, text: t(context, 'no_data'))
              : Column(children: [
                  for (var i = 0; i < children.length; i++) ...[children[i], if (i < children.length - 1) const Divider(indent: 16, endIndent: 16)],
                ]),
        ),
      ]);
}

class _Line extends StatelessWidget {
  const _Line({required this.title, required this.subtitle, required this.amount, this.color = AppColors.heading, this.pending = false, this.onTap});
  final String title;
  final String subtitle;
  final String amount;
  final Color color;
  final bool pending;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) => InkWell(
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
          child: Row(children: [
            Expanded(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Row(children: [
                  Flexible(child: Text(title, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w600, color: AppColors.heading))),
                  if (pending) const Padding(padding: EdgeInsetsDirectional.only(start: 6), child: PendingBadge()),
                ]),
                const SizedBox(height: 2),
                Text(subtitle, maxLines: 2, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12.5, color: AppColors.muted)),
              ]),
            ),
            const SizedBox(width: 8),
            Num(amount, style: TextStyle(fontWeight: FontWeight.w700, color: color)),
          ]),
        ),
      );
}

/// Edit / Delete for a row of a tab.
Future<void> _rowActions(BuildContext context, {required VoidCallback onEdit, required Future<String> Function() onDelete}) async {
  final choice = await showModalBottomSheet<String>(
    context: context,
    showDragHandle: true,
    backgroundColor: Colors.white,
    builder: (c) => SafeArea(
      child: Column(mainAxisSize: MainAxisSize.min, children: [
        ListTile(leading: const Icon(Icons.edit_outlined), title: Text(t(c, 'edit')), onTap: () => Navigator.pop(c, 'edit')),
        ListTile(leading: const Icon(Icons.delete_outline, color: AppColors.debit), title: Text(t(c, 'delete'), style: const TextStyle(color: AppColors.debit)), onTap: () => Navigator.pop(c, 'delete')),
      ]),
    ),
  );
  if (!context.mounted) return;
  if (choice == 'edit') onEdit();
  if (choice == 'delete' && await confirm(context, t(context, 'delete_confirm_any')) && context.mounted) {
    await saveAndSend(context, onDelete, pop: false);
  }
}

// ------------------------------------------------------------------- expenses

class ProjectExpensesTab extends StatelessWidget {
  const ProjectExpensesTab({super.key, required this.b});
  final ProjectBundle b;

  @override
  Widget build(BuildContext context) {
    final c = b.facts.code;
    final panel = context.read<PanelStore>();
    return _TabList(
      addLabel: t(context, 'add_expense'),
      empty: Icons.receipt_long_outlined,
      onAdd: () => Navigator.push(context, MaterialPageRoute(builder: (_) => ProjectExpenseForm(b: b))),
      children: [
        for (final e in b.expenses)
          _Line(
            title: e.description ?? t(context, 'expenses'),
            subtitle: [e.date.split('T').first, e.paidFrom, e.vendor].whereType<String>().join('  ·  '),
            amount: money(e.amount, c),
            color: AppColors.debit,
            pending: e.pending,
            onTap: e.id == null
                ? null
                : () => _rowActions(
                      context,
                      onEdit: () => Navigator.push(context, MaterialPageRoute(builder: (_) => ProjectExpenseForm(b: b, expense: e))),
                      onDelete: () => panel.change(method: 'DELETE', path: 'admin/projects/expenses/${e.id}', table: '_expenses', deletes: e.key,
                          local: {'project_id': b.project.id}, label: '${t(context, 'delete')}: ${money(e.amount, c)}'),
                    ),
          ),
      ],
    );
  }
}

class ProjectExpenseForm extends StatefulWidget {
  const ProjectExpenseForm({super.key, required this.b, this.expense});
  final ProjectBundle b;
  final ExpenseItem? expense;

  @override
  State<ProjectExpenseForm> createState() => _ProjectExpenseFormState();
}

class _ProjectExpenseFormState extends State<ProjectExpenseForm> {
  final _form = GlobalKey<FormState>();
  late final _amount = TextEditingController(text: widget.expense == null ? '' : money(widget.expense!.amount).replaceAll(',', ''));
  late final _description = TextEditingController(text: widget.expense?.description);
  late DateTime? _date = widget.expense == null ? DateTime.now() : DateTime.tryParse(widget.expense!.date);
  Account? _paidFrom;
  Account? _vendor;
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    final e = widget.expense;
    _paidFrom = widget.b.accounts[e?.paidFromId];
    _vendor = widget.b.accounts[e?.vendorId];
  }

  Future<void> _save() async {
    if (!_form.currentState!.validate()) return;
    setState(() => _busy = true);
    final p = widget.b.project;
    final body = {
      'paid_from_account_id': refOf(_paidFrom!.key),
      'vendor_account_id': _vendor == null ? null : refOf(_vendor!.key),
      'currency_id': p.i('currency_id'),
      'amount': NumIn.parse(_amount.text),
      'expense_date': shortDate(_date!),
      'description': _description.text.trim().isEmpty ? null : _description.text.trim(),
    };
    final local = {...body, 'project_id': p.id ?? p.ref, 'paid_from_account_id': _paidFrom!.id, 'vendor_account_id': _vendor?.id};
    final e = widget.expense;
    final label = '${t(context, 'project_expenses')}: ${p.s('name')}';
    await saveAndSend(
      context,
      () => e == null
          ? context.read<PanelStore>().change(method: 'POST', path: 'admin/projects/${p.ref}/expenses', body: body, table: '_expenses', creates: 'expenses', local: local, label: label)
          : context.read<PanelStore>().change(method: 'POST', path: 'admin/projects/expenses/${e.id}', body: body, table: '_expenses', updates: e.key, local: local, label: label),
    );
    if (mounted) setState(() => _busy = false);
  }

  @override
  Widget build(BuildContext context) => FormPage(
        title: t(context, widget.expense == null ? 'add_expense' : 'edit'),
        formKey: _form,
        busy: _busy,
        onSave: _save,
        children: [
          AccountIn(label: t(context, 'paid_from'), value: _paidFrom, safesOnly: true, onChanged: (a) => setState(() => _paidFrom = a)),
          AccountIn(label: '${t(context, 'vendor')} (${t(context, 'optional')})', value: _vendor, required: false, onChanged: (a) => setState(() => _vendor = a)),
          NumIn(_amount, t(context, 'amount'), suffix: widget.b.facts.code),
          DateIn(label: t(context, 'date'), value: _date, onChanged: (d) => setState(() => _date = d ?? _date)),
          TextIn(_description, t(context, 'description'), icon: Icons.notes, lines: 2),
        ],
      );
}

// ------------------------------------------------------------------ materials

class ProjectMaterialsTab extends StatelessWidget {
  const ProjectMaterialsTab({super.key, required this.b});
  final ProjectBundle b;

  @override
  Widget build(BuildContext context) {
    final panel = context.read<PanelStore>();
    final c = b.facts.code;
    return _TabList(
      addLabel: t(context, 'add_material'),
      empty: Icons.inventory_2_outlined,
      onAdd: () => Navigator.push(context, MaterialPageRoute(builder: (_) => ProjectMaterialForm(b: b))),
      children: [
        for (final m in b.facts.materials)
          _Line(
            title: b.materials[m.i('material_id')]?.s('name') ?? t(context, 'material'),
            subtitle: ltr('${money(m.n('quantity'))} ${b.materials[m.i('material_id')]?.s('unit') ?? ''} × ${money(m.n('unit_price'))}'),
            amount: money(m.n('total_cost'), c),
            pending: m.pending,
            onTap: () => _rowActions(
              context,
              onEdit: () => Navigator.push(context, MaterialPageRoute(builder: (_) => ProjectMaterialForm(b: b, row: m))),
              onDelete: () => panel.change(method: 'DELETE', path: 'admin/projects/materials/${m.ref}', table: 'project_materials', deletes: m.key, label: t(context, 'delete')),
            ),
          ),
      ],
    );
  }
}

class ProjectMaterialForm extends StatefulWidget {
  const ProjectMaterialForm({super.key, required this.b, this.row});
  final ProjectBundle b;
  final R? row;

  @override
  State<ProjectMaterialForm> createState() => _ProjectMaterialFormState();
}

class _ProjectMaterialFormState extends State<ProjectMaterialForm> {
  final _form = GlobalKey<FormState>();
  late final _qty = TextEditingController(text: widget.row == null ? '' : money(widget.row!.n('quantity')).replaceAll(',', ''));
  late int? _material = widget.row?.i('material_id');
  bool _busy = false;

  Future<void> _save() async {
    if (!_form.currentState!.validate()) return;
    setState(() => _busy = true);
    final p = widget.b.project;
    final m = widget.b.materials[_material]!;
    final qty = NumIn.parse(_qty.text)!;
    final body = {'material_id': m.ref, 'quantity': qty};
    final local = {'project_id': p.id ?? p.ref, 'material_id': _material, 'quantity': qty, 'unit_price': m.n('purchase_price'), 'total_cost': qty * m.n('purchase_price')};
    final r = widget.row;
    await saveAndSend(
      context,
      () => r == null
          ? context.read<PanelStore>().change(method: 'POST', path: 'admin/projects/${p.ref}/materials', body: body, table: 'project_materials', creates: 'project_materials', local: local, label: m.s('name'))
          : context.read<PanelStore>().change(method: 'POST', path: 'admin/projects/materials/${r.ref}', body: body, table: 'project_materials', updates: r.key, local: local, label: m.s('name')),
    );
    if (mounted) setState(() => _busy = false);
  }

  @override
  Widget build(BuildContext context) {
    final mats = widget.b.materials.values.where((m) => m.d['is_active'] != 0 && m.d['is_active'] != false).toList()..sort((a, b) => a.s('name').compareTo(b.s('name')));
    final chosen = widget.b.materials[_material];
    return FormPage(
      title: t(context, widget.row == null ? 'add_material' : 'edit'),
      formKey: _form,
      busy: _busy,
      onSave: _save,
      children: [
        ChoiceIn<int>(
          label: t(context, 'material'),
          icon: Icons.inventory_2_outlined,
          value: _material,
          items: {for (final m in mats) m.id!: '${m.s('name')}  (${t(context, 'stock')}: ${money(m.n('available_items'))} ${m.s('unit')})'},
          onChanged: (v) => setState(() => _material = v),
        ),
        NumIn(_qty, t(context, 'quantity'), allowZero: false, suffix: chosen?.s('unit')),
        if (chosen != null)
          Text('${t(context, 'unit_price')}: ${money(chosen.n('purchase_price'))}  ·  ${t(context, 'stock_note')}', style: const TextStyle(color: AppColors.muted, fontSize: 12.5)),
      ],
    );
  }
}

// ------------------------------------------------------------------- payments

class ProjectPaymentsTab extends StatelessWidget {
  const ProjectPaymentsTab({super.key, required this.b});
  final ProjectBundle b;

  @override
  Widget build(BuildContext context) {
    final panel = context.read<PanelStore>();
    final c = b.facts.code;
    return _TabList(
      addLabel: t(context, 'add_payment'),
      empty: Icons.payments_outlined,
      onAdd: () => Navigator.push(context, MaterialPageRoute(builder: (_) => ProjectPaymentForm(b: b))),
      children: [
        for (final p in b.facts.payments)
          _Line(
            title: b.accounts[p.i('client_account_id')]?.name ?? t(context, 'client'),
            subtitle: [p.s('payment_date').split('T').first, if (p.i('employee_id') != null) b.employees[p.i('employee_id')]?.s('name'), p.sn('note')].whereType<String>().join('  ·  '),
            amount: money(p.n('amount'), c),
            color: AppColors.credit,
            pending: p.pending,
            onTap: () => _rowActions(
              context,
              onEdit: () => Navigator.push(context, MaterialPageRoute(builder: (_) => ProjectPaymentForm(b: b, row: p))),
              onDelete: () => panel.change(method: 'DELETE', path: 'admin/projects/project-payments/${p.ref}', table: 'project_payments', deletes: p.key, label: t(context, 'delete')),
            ),
          ),
      ],
    );
  }
}

class ProjectPaymentForm extends StatefulWidget {
  const ProjectPaymentForm({super.key, required this.b, this.row});
  final ProjectBundle b;
  final R? row;

  @override
  State<ProjectPaymentForm> createState() => _ProjectPaymentFormState();
}

class _ProjectPaymentFormState extends State<ProjectPaymentForm> {
  final _form = GlobalKey<FormState>();
  late final _amount = TextEditingController(text: widget.row == null ? '' : money(widget.row!.n('amount')).replaceAll(',', ''));
  late final _note = TextEditingController(text: widget.row?.s('note'));
  late DateTime? _date = widget.row?.date('payment_date') ?? DateTime.now();
  late Account? _client = widget.b.accounts[widget.row?.i('client_account_id') ?? widget.b.project.i('client_account_id')] ?? widget.b.facts.client;
  late int? _employee = widget.row?.i('employee_id');
  bool _busy = false;

  Future<void> _save() async {
    if (!_form.currentState!.validate()) return;
    setState(() => _busy = true);
    final p = widget.b.project;
    final body = {
      'client_account_id': refOf(_client!.key),
      'employee_id': _employee == null ? null : widget.b.employees[_employee]?.ref,
      'currency_id': p.i('currency_id'),
      'amount': NumIn.parse(_amount.text),
      'payment_date': shortDate(_date!),
      'note': _note.text.trim().isEmpty ? null : _note.text.trim(),
    };
    final local = {...body, 'project_id': p.id ?? p.ref, 'client_account_id': _client!.id, 'employee_id': _employee};
    final r = widget.row;
    final label = '${t(context, 'project_payments')}: ${p.s('name')}';
    await saveAndSend(
      context,
      () => r == null
          ? context.read<PanelStore>().change(method: 'POST', path: 'admin/projects/${p.ref}/payments', body: body, table: 'project_payments', creates: 'project_payments', local: local, label: label)
          : context.read<PanelStore>().change(method: 'PUT', path: 'admin/projects/project-payments/${r.ref}', body: body, table: 'project_payments', updates: r.key, local: local, label: label),
    );
    if (mounted) setState(() => _busy = false);
  }

  @override
  Widget build(BuildContext context) => FormPage(
        title: t(context, widget.row == null ? 'add_payment' : 'edit'),
        formKey: _form,
        busy: _busy,
        onSave: _save,
        children: [
          AccountIn(label: t(context, 'client'), value: _client, onChanged: (a) => setState(() => _client = a)),
          NumIn(_amount, t(context, 'amount'), allowZero: false, suffix: widget.b.facts.code),
          DateIn(label: t(context, 'payment_date'), value: _date, onChanged: (d) => setState(() => _date = d ?? _date)),
          ChoiceIn<int>(
            label: '${t(context, 'paid_to_employee')} (${t(context, 'optional')})',
            icon: Icons.badge_outlined,
            required: false,
            value: _employee,
            items: {for (final e in widget.b.employees.values) e.id!: e.s('name')},
            onChanged: (v) => setState(() => _employee = v),
          ),
          TextIn(_note, t(context, 'note'), icon: Icons.notes, lines: 2),
        ],
      );
}

// ------------------------------------------------------------------ employees

class ProjectEmployeesTab extends StatelessWidget {
  const ProjectEmployeesTab({super.key, required this.b});
  final ProjectBundle b;

  @override
  Widget build(BuildContext context) {
    final panel = context.read<PanelStore>();
    return _TabList(
      addLabel: t(context, 'assign_employee'),
      empty: Icons.groups_outlined,
      onAdd: () => Navigator.push(context, MaterialPageRoute(builder: (_) => AssignEmployeeForm(b: b))),
      children: [
        for (final a in b.assigned)
          _Line(
            title: b.employees[a.i('employee_id')]?.s('name') ?? '#${a.s('employee_id')}',
            subtitle: [a.sn('role'), '${t(context, 'share_weight')}: ${a.s('share_weight')}', if (a.b('is_lead')) t(context, 'is_lead')].whereType<String>().join('  ·  '),
            amount: '',
            pending: a.pending,
            onTap: () async {
              if (await confirm(context, '${t(context, 'remove')}: ${b.employees[a.i('employee_id')]?.s('name') ?? ''}?', action: t(context, 'remove')) && context.mounted) {
                await saveAndSend(
                    context,
                    () => panel.change(method: 'DELETE', path: 'admin/projects/${b.project.ref}/employees/${b.employees[a.i('employee_id')]?.ref ?? a.s('employee_id')}',
                        table: 'project_employee', deletes: a.key, label: t(context, 'remove')),
                    pop: false);
              }
            },
          ),
      ],
    );
  }
}

class AssignEmployeeForm extends StatefulWidget {
  const AssignEmployeeForm({super.key, required this.b});
  final ProjectBundle b;

  @override
  State<AssignEmployeeForm> createState() => _AssignEmployeeFormState();
}

class _AssignEmployeeFormState extends State<AssignEmployeeForm> {
  final _form = GlobalKey<FormState>();
  final _role = TextEditingController();
  final _weight = TextEditingController(text: '1');
  int? _employee;
  bool _lead = false;
  bool _busy = false;

  Future<void> _save() async {
    if (!_form.currentState!.validate()) return;
    setState(() => _busy = true);
    final p = widget.b.project;
    final e = widget.b.employees[_employee]!;
    final body = {'employee_id': e.ref, 'role': _role.text.trim().isEmpty ? null : _role.text.trim(), 'share_weight': NumIn.parse(_weight.text), 'is_lead': _lead ? 1 : 0};
    await saveAndSend(
      context,
      () => context.read<PanelStore>().change(method: 'POST', path: 'admin/projects/${p.ref}/employees', body: body, table: 'project_employee', creates: 'project_employee',
          local: {...body, 'project_id': p.id ?? p.ref, 'employee_id': _employee}, label: '${t(context, 'assign_employee')}: ${e.s('name')}'),
    );
    if (mounted) setState(() => _busy = false);
  }

  @override
  Widget build(BuildContext context) {
    final taken = widget.b.assigned.map((a) => a.i('employee_id')).toSet();
    return FormPage(
      title: t(context, 'assign_employee'),
      formKey: _form,
      busy: _busy,
      onSave: _save,
      children: [
        ChoiceIn<int>(
          label: t(context, 'employee'),
          icon: Icons.badge_outlined,
          value: _employee,
          items: {for (final e in widget.b.employees.values) if (!taken.contains(e.id)) e.id!: e.s('name')},
          onChanged: (v) => setState(() => _employee = v),
        ),
        TextIn(_role, '${t(context, 'role')} (${t(context, 'optional')})', icon: Icons.work_outline),
        NumIn(_weight, t(context, 'share_weight')),
        SwitchListTile(contentPadding: EdgeInsets.zero, value: _lead, onChanged: (v) => setState(() => _lead = v), title: Text(t(context, 'is_lead'))),
      ],
    );
  }
}

// ----------------------------------------------------------------- attendance

const attendanceStatuses = ['present', 'half_day', 'absent', 'leave', 'on_site'];

Color attendanceColor(String s) => switch (s) {
      'present' => AppColors.credit,
      'half_day' => AppColors.warning,
      'absent' => AppColors.debit,
      'on_site' => AppColors.primary,
      _ => AppColors.muted,
    };

class ProjectAttendanceTab extends StatefulWidget {
  const ProjectAttendanceTab({super.key, required this.b});
  final ProjectBundle b;

  @override
  State<ProjectAttendanceTab> createState() => _ProjectAttendanceTabState();
}

class _ProjectAttendanceTabState extends State<ProjectAttendanceTab> {
  DateTime _day = DateTime.now();
  final Map<String, String?> _edits = {};
  bool _busy = false;

  String get _date => shortDate(_day);

  Future<void> _save() async {
    if (_edits.isEmpty) return;
    setState(() => _busy = true);
    final p = widget.b.project;
    final panel = context.read<PanelStore>();
    String? last;
    for (final e in _edits.entries) {
      final emp = widget.b.employees[int.parse(e.key)]!;
      last = await panel.change(
        method: 'POST',
        path: 'admin/projects/${p.ref}/attendance/full-save',
        body: {'attendance': {'${emp.ref}': {_date: e.value ?? ''}}},
        table: '_attendance',
        updates: '${e.key}|$_date|${p.id ?? p.key}',
        local: {'project_id': p.id ?? p.ref, 'employee_id': emp.id, 'date': _date, 'status': e.value ?? ''},
        label: '${t(context, 'attendance')}: ${emp.s('name')} $_date',
      );
    }
    if (!mounted) return;
    _edits.clear();
    await saveAndSend(context, () async => last!, pop: false);
    if (mounted) setState(() => _busy = false);
  }

  @override
  Widget build(BuildContext context) {
    final b = widget.b;
    return ListView(padding: const EdgeInsets.all(16), children: [
      Row(children: [
        IconButton(tooltip: t(context, 'previous_day'), onPressed: () => setState(() => _day = _day.subtract(const Duration(days: 1))), icon: const Icon(Icons.chevron_left)),
        Expanded(child: DateIn(label: t(context, 'date'), value: _day, onChanged: (d) => setState(() => _day = d ?? _day))),
        IconButton(tooltip: t(context, 'next_day'), onPressed: () => setState(() => _day = _day.add(const Duration(days: 1))), icon: const Icon(Icons.chevron_right)),
      ]),
      const SizedBox(height: 12),
      if (b.assigned.isEmpty) EmptyState(icon: Icons.groups_outlined, text: t(context, 'no_data')),
      for (final a in b.assigned) ...[
        Panel(
          padding: const EdgeInsets.all(12),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text(b.employees[a.i('employee_id')]?.s('name') ?? '#${a.s('employee_id')}', style: const TextStyle(fontWeight: FontWeight.w700)),
            const SizedBox(height: 8),
            Wrap(spacing: 6, runSpacing: 6, children: [
              for (final s in attendanceStatuses)
                Builder(builder: (context) {
                  final id = '${a.i('employee_id')}';
                  final current = _edits.containsKey(id) ? _edits[id] : b.attendance['$id|$_date'];
                  final on = current == s;
                  return ChoiceChip(
                    label: Text(t(context, s)),
                    selected: on,
                    selectedColor: attendanceColor(s).withValues(alpha: .16),
                    onSelected: (_) => setState(() => _edits[id] = on ? null : s),
                  );
                }),
            ]),
          ]),
        ),
        const SizedBox(height: 10),
      ],
      if (b.assigned.isNotEmpty)
        FilledButton.icon(
          onPressed: _busy || _edits.isEmpty ? null : _save,
          icon: const Icon(Icons.check),
          label: Text(t(context, 'save_attendance')),
        ),
    ]);
  }
}

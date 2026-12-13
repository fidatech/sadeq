import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../data/models.dart';
import '../../data/panel.dart';
import '../../data/repo.dart';
import '../../l10n.dart';
import '../../widgets/common.dart';
import '../../widgets/forms.dart';
import 'project_common.dart';

/// A new project or a change to one: the website's project form.
class ProjectForm extends StatefulWidget {
  const ProjectForm({super.key, this.project});
  final R? project;

  @override
  State<ProjectForm> createState() => _ProjectFormState();
}

class _ProjectFormState extends State<ProjectForm> {
  final _form = GlobalKey<FormState>();
  late final _name = TextEditingController(text: widget.project?.s('name'));
  late final _code = TextEditingController(text: widget.project?.s('code') ?? 'PRJ-${DateTime.now().toString().substring(2, 16).replaceAll(RegExp('[^0-9]'), '')}');
  late final _amount = TextEditingController(text: widget.project == null ? '' : money(widget.project!.n('contract_amount')).replaceAll(',', ''));
  late final _description = TextEditingController(text: widget.project?.s('description'));
  late final _location = TextEditingController(text: widget.project?.sn('location'));
  Account? _client;
  DateTime? _start;
  DateTime? _end;
  late String _status = widget.project?.s('status') ?? 'in_progress';
  int? _currency;
  List<Currency> _currencies = [];
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    final p = widget.project;
    _start = p?.date('start_date') ?? DateTime.now();
    _end = p?.date('end_date');
    _currency = p?.i('currency_id');
    final repo = context.read<Repo>();
    repo.currencies().then((c) => mounted ? setState(() {
          _currencies = c;
          _currency ??= c.isEmpty ? null : c.first.id;
        }) : null);
    if (p?.i('client_account_id') != null) {
      repo.account('id:${p!.i('client_account_id')}').then((a) => mounted ? setState(() => _client = a) : null);
    }
  }

  Future<void> _save() async {
    if (!_form.currentState!.validate()) return;
    setState(() => _busy = true);
    final panel = context.read<PanelStore>();
    final body = {
      'name': _name.text.trim(),
      'code': _code.text.trim(),
      'client_account_id': refOf(_client!.key),
      'location': _location.text.trim().isEmpty ? null : _location.text.trim(),
      'start_date': isoDay(_start!),
      'end_date': _end == null ? null : isoDay(_end!),
      'status': _status,
      'currency_id': _currency,
      'contract_amount': NumIn.parse(_amount.text),
      'description': _description.text.trim().isEmpty ? null : _description.text.trim(),
    };
    final local = {...body, 'client_account_id': _client!.id, 'total_expenses': widget.project?.n('total_expenses') ?? 0};
    final p = widget.project;
    await saveAndSend(
      context,
      () => p == null
          ? panel.change(method: 'POST', path: 'admin/projects', body: body, table: 'projects', creates: 'projects', local: local, label: _name.text.trim())
          : panel.change(method: 'POST', path: 'admin/projects/${p.ref}', body: body, table: 'projects', updates: p.key, local: local, label: _name.text.trim()),
    );
    if (mounted) setState(() => _busy = false);
  }

  @override
  Widget build(BuildContext context) => FormPage(
        title: t(context, widget.project == null ? 'new_project' : 'edit_project'),
        formKey: _form,
        busy: _busy,
        onSave: _save,
        children: [
          TextIn(_name, t(context, 'project_name'), icon: Icons.apartment_outlined, required: true),
          TextIn(_code, t(context, 'project_code'), icon: Icons.tag, required: true, ltr: true),
          AccountIn(label: t(context, 'client'), value: _client, onChanged: (a) => setState(() => _client = a)),
          TextIn(_location, '${t(context, 'location')} (${t(context, 'optional')})', icon: Icons.place_outlined),
          Row(children: [
            Expanded(child: DateIn(label: t(context, 'start_date'), value: _start, onChanged: (d) => setState(() => _start = d ?? _start))),
            const SizedBox(width: 10),
            Expanded(child: DateIn(label: t(context, 'end_date'), value: _end, optional: true, onChanged: (d) => setState(() => _end = d))),
          ]),
          ChoiceIn<String>(label: t(context, 'status'), value: _status, items: {for (final s in projectStatuses) s: t(context, s)}, onChanged: (v) => setState(() => _status = v ?? _status)),
          Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Expanded(flex: 3, child: NumIn(_amount, t(context, 'contract_amount'))),
            const SizedBox(width: 10),
            Expanded(flex: 2, child: ChoiceIn<int>(label: t(context, 'currency'), value: _currency, items: {for (final c in _currencies) c.id: c.code}, onChanged: (v) => setState(() => _currency = v))),
          ]),
          TextIn(_description, t(context, 'description'), icon: Icons.notes, lines: 3),
        ],
      );
}

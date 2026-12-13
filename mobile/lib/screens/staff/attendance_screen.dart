import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../data/panel.dart';
import '../../l10n.dart';
import '../../widgets/common.dart';
import '../../widgets/forms.dart';
import '../../widgets/loader.dart';
import '../projects/project_parts.dart' show attendanceColor, attendanceStatuses;

class _Data {
  _Data(this.employees, this.marks);
  final List<R> employees;
  final Map<int, String> marks;
}

/// The day's attendance of every active employee, like the website's Attendance page.
class AttendanceScreen extends StatefulWidget {
  const AttendanceScreen({super.key});

  @override
  State<AttendanceScreen> createState() => _AttendanceScreenState();
}

class _AttendanceScreenState extends State<AttendanceScreen> {
  DateTime _day = DateTime.now();
  final Map<int, String> _edits = {};
  bool _busy = false;

  String get _date => shortDate(_day);

  Future<void> _save(List<R> employees) async {
    setState(() => _busy = true);
    final panel = context.read<PanelStore>();
    String? last;
    for (final entry in _edits.entries) {
      final e = employees.firstWhere((x) => x.id == entry.key);
      last = await panel.change(
        method: 'POST',
        path: 'admin/attendance/save',
        body: {'employee_id': e.ref, 'date': _date, 'status': entry.value},
        table: '_attendance',
        updates: '${e.id}|$_date|',
        local: {'project_id': null, 'employee_id': e.id, 'date': _date, 'status': entry.value},
        label: '${t(context, 'attendance')}: ${e.s('name')} $_date',
      );
    }
    _edits.clear();
    if (last != null && mounted) await saveAndSend(context, () async => last!, pop: false);
    if (mounted) setState(() => _busy = false);
  }

  void _setAll(List<R> employees, String status) => setState(() {
        for (final e in employees) {
          _edits[e.id!] = status;
        }
      });

  @override
  Widget build(BuildContext context) {
    final panel = context.read<PanelStore>();
    return Scaffold(
      appBar: AppBar(title: Text(t(context, 'attendance')), actions: const [SyncChip()]),
      body: Loader<_Data>(
        deps: [_date],
        load: () async {
          final employees = (await panel.all('employees', where: (e) => e.b('is_active') && e.id != null))..sort((a, b) => a.s('name').compareTo(b.s('name')));
          final marks = <int, String>{};
          for (final a in await panel.all('employee_attendances', where: (a) => a.s('date').startsWith(_date))) {
            final id = a.i('employee_id');
            if (id != null && (a.d['project_id'] == null || !marks.containsKey(id))) marks[id] = a.s('status');
          }
          for (final a in await panel.all('_attendance', where: (a) => a.s('date') == _date && a.d['project_id'] == null)) {
            if (a.i('employee_id') != null) marks[a.i('employee_id')!] = a.s('status');
          }
          return _Data(employees, marks);
        },
        builder: (context, d) => ListView(padding: const EdgeInsets.fromLTRB(16, 4, 16, 24), children: [
          Row(children: [
            IconButton(tooltip: t(context, 'previous_day'), onPressed: () => setState(() => _day = _day.subtract(const Duration(days: 1))), icon: const Icon(Icons.chevron_left)),
            Expanded(child: DateIn(label: t(context, 'date'), value: _day, onChanged: (v) => setState(() => _day = v ?? _day))),
            IconButton(tooltip: t(context, 'next_day'), onPressed: () => setState(() => _day = _day.add(const Duration(days: 1))), icon: const Icon(Icons.chevron_right)),
          ]),
          const SizedBox(height: 8),
          Row(children: [
            Text('${t(context, 'set_all')}: '),
            TextButton(onPressed: () => _setAll(d.employees, 'present'), child: Text(t(context, 'present'))),
            TextButton(onPressed: () => _setAll(d.employees, 'absent'), child: Text(t(context, 'absent'))),
          ]),
          if (d.employees.isEmpty) EmptyState(icon: Icons.badge_outlined, text: t(context, 'no_data')),
          for (final e in d.employees) ...[
            Panel(
              padding: const EdgeInsets.all(12),
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                Row(children: [
                  Expanded(child: Text(e.s('name'), style: const TextStyle(fontWeight: FontWeight.w700))),
                  if (!_edits.containsKey(e.id) && !d.marks.containsKey(e.id)) Text(t(context, 'not_marked'), style: const TextStyle(fontSize: 12.5, color: Colors.grey)),
                ]),
                const SizedBox(height: 8),
                Wrap(spacing: 6, runSpacing: 6, children: [
                  for (final s in attendanceStatuses)
                    ChoiceChip(
                      label: Text(t(context, s)),
                      selected: (_edits[e.id] ?? d.marks[e.id]) == s,
                      selectedColor: attendanceColor(s).withValues(alpha: .16),
                      onSelected: (_) => setState(() => _edits[e.id!] = s),
                    ),
                ]),
              ]),
            ),
            const SizedBox(height: 10),
          ],
          if (d.employees.isNotEmpty)
            FilledButton.icon(onPressed: _busy || _edits.isEmpty ? null : () => _save(d.employees), icon: const Icon(Icons.check), label: Text(t(context, 'save_attendance'))),
        ]),
      ),
    );
  }
}

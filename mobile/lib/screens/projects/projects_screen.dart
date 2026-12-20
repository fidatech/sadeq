import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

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
import 'project_screen.dart';

class _Data {
  _Data(this.items);
  final List<ProjectFacts> items;
}

/// All projects, like the website's Projects page.
class ProjectsScreen extends StatefulWidget {
  const ProjectsScreen({super.key});

  @override
  State<ProjectsScreen> createState() => _ProjectsScreenState();
}

class _ProjectsScreenState extends State<ProjectsScreen> {
  String? _status;
  String _query = '';

  @override
  Widget build(BuildContext context) {
    final panel = context.read<PanelStore>();
    final repo = context.read<Repo>();
    return Scaffold(
      appBar: AppBar(title: Text(t(context, 'projects')), actions: const [SyncChip()]),
      floatingActionButton: FloatingActionButton.extended(
        heroTag: 'projects-fab',
        icon: const Icon(Icons.add),
        label: Text(t(context, 'add')),
        onPressed: () => _addMenu(context),
      ),
      body: RefreshIndicator(
        onRefresh: () => context.read<SyncService>().syncNow(),
        child: Loader<_Data>(
          deps: [_status, _query],
          load: () async {
            final q = _query.trim().toLowerCase();
            final projects = await panel.all('projects', where: (p) => (_status == null || p.s('status') == _status) && (q.isEmpty || '${p.s('name')} ${p.s('code')}'.toLowerCase().contains(q)));
            final payments = await panel.all('project_payments');
            final materials = await panel.all('project_materials');
            final accounts = await repo.accountsById();
            final currencies = await repo.currenciesById();
            projects.sort((a, b) => b.s('start_date').compareTo(a.s('start_date')));
            return _Data([
              for (final p in projects)
                ProjectFacts(
                  p,
                  payments.where((x) => x.d['project_id'] == p.id || x.d['project_id'] == p.ref).toList(),
                  materials.where((x) => x.d['project_id'] == p.id || x.d['project_id'] == p.ref).toList(),
                  accounts[p.i('client_account_id')],
                  currencies[p.i('currency_id')],
                  currencies: currencies,
                ),
            ]);
          },
          builder: (context, d) => ListView(
            padding: const EdgeInsets.fromLTRB(16, 0, 16, 96),
            children: [
              TextField(
                onChanged: (v) => setState(() => _query = v),
                decoration: InputDecoration(hintText: t(context, 'search'), prefixIcon: const Icon(Icons.search)),
              ),
              const SizedBox(height: 8),
              SingleChildScrollView(scrollDirection: Axis.horizontal, child: Row(children: [
                  _chip(t(context, 'all'), _status == null, () => setState(() => _status = null)),
                  for (final s in projectStatuses) _chip(t(context, s), _status == s, () => setState(() => _status = _status == s ? null : s)),
                ]),
              ),
              const SizedBox(height: 4),
              if (d.items.isEmpty) EmptyState(icon: Icons.apartment_outlined, text: t(context, 'no_data')),
              for (final (rowIndex, f) in d.items.indexed) Numbered(no: rowIndex + 1, child: Padding(padding: const EdgeInsets.only(bottom: 10), child: ProjectCard(facts: f))),
            ],
          ),
        ),
      ),
    );
  }

  Widget _chip(String label, bool selected, VoidCallback onTap) => Padding(
        padding: const EdgeInsetsDirectional.only(end: 8),
        child: ChoiceChip(label: Text(label), selected: selected, onSelected: (_) => onTap()),
      );
}

class ProjectCard extends StatelessWidget {
  const ProjectCard({super.key, required this.facts});
  final ProjectFacts facts;

  @override
  Widget build(BuildContext context) {
    final p = facts.project;
    return Panel(
      child: InkWell(
        onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => ProjectScreen(projectKey: p.key))),
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Row(children: [
              Container(
                width: 42,
                height: 42,
                decoration: BoxDecoration(color: AppColors.primarySoft, borderRadius: BorderRadius.circular(12)),
                child: const Icon(Icons.apartment, color: AppColors.primary),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                  TitleText(p.s('name'), pending: p.pending, style: const TextStyle(fontWeight: FontWeight.w700, color: AppColors.heading)),
                  Row(children: [
                    Flexible(child: Num(p.s('code'), style: const TextStyle(fontSize: 12.5, color: AppColors.muted))),
                    if (facts.client != null) ...[
                      const Text('  ·  ', style: TextStyle(fontSize: 12.5, color: AppColors.muted)),
                      Flexible(child: Text(facts.client!.name, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12.5, color: AppColors.muted))),
                    ],
                  ]),
                  if (p.sn('location') != null)
                    Padding(
                      padding: const EdgeInsets.only(top: 2),
                      child: Row(children: [
                        const Icon(Icons.place_outlined, size: 14, color: AppColors.muted),
                        const SizedBox(width: 3),
                        Flexible(child: Text(p.s('location'), maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12.5, color: AppColors.muted))),
                      ]),
                    ),
                  const SizedBox(height: 6),
                  StatusTag(p.s('status')),
                ]),
              ),
              RowMenu(
                onEdit: () => Navigator.push(context, MaterialPageRoute(builder: (_) => ProjectForm(project: p))),
                onDelete: () => context.read<PanelStore>().change(method: 'DELETE', path: 'admin/projects/${p.ref}', table: 'projects', deletes: p.key, label: p.s('name')),
                deleteQuestion: t(context, 'delete_project'),
              ),
            ]),
            const SizedBox(height: 12),
            Row(children: [
              Expanded(child: _fig(context, 'contract', money(facts.contract, facts.code), AppColors.heading)),
              Expanded(child: _fig(context, 'received', money(facts.received, facts.code), AppColors.credit)),
              Expanded(child: _fig(context, 'remaining', money(facts.remaining, facts.code), facts.remaining > 0 ? AppColors.warning : AppColors.muted)),
            ]),
            const SizedBox(height: 10),
            ClipRRect(
              borderRadius: BorderRadius.circular(6),
              child: LinearProgressIndicator(value: facts.progress, minHeight: 6, backgroundColor: AppColors.border, color: AppColors.credit),
            ),
          ]),
        ),
      ),
    );
  }

  Widget _fig(BuildContext context, String key, String value, Color color) => Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Text(t(context, key), style: const TextStyle(fontSize: 12.5, color: AppColors.muted)),
        Num(value, style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: color)),
      ]);
}

/// The projects tab's + button: a new project, or a payment (وصولي) or expense of any project,
/// without opening the project first.
Future<void> _addMenu(BuildContext context) async {
  final choice = await showModalBottomSheet<String>(
    context: context,
    showDragHandle: true,
    builder: (c) => SafeArea(
      child: Column(mainAxisSize: MainAxisSize.min, children: [
        ListTile(leading: const Icon(Icons.apartment_outlined), title: Text(t(c, 'new_project')), onTap: () => Navigator.pop(c, 'project')),
        ListTile(leading: const Icon(Icons.payments_outlined, color: AppColors.credit), title: Text(t(c, 'add_payment')), onTap: () => Navigator.pop(c, 'payment')),
        ListTile(leading: const Icon(Icons.receipt_long_outlined, color: AppColors.debit), title: Text(t(c, 'add_expense')), onTap: () => Navigator.pop(c, 'expense')),
      ]),
    ),
  );
  if (choice == null || !context.mounted) return;
  if (choice == 'project') {
    await Navigator.push(context, MaterialPageRoute(builder: (_) => const ProjectForm()));
    return;
  }
  final projects = await context.read<PanelStore>().all('projects', where: (p) => p.s('status') != 'completed' && p.s('status') != 'cancelled');
  if (!context.mounted) return;
  final key = await showModalBottomSheet<String>(
    context: context,
    showDragHandle: true,
    isScrollControlled: true,
    builder: (c) => SafeArea(
      child: ConstrainedBox(
        constraints: BoxConstraints(maxHeight: MediaQuery.of(c).size.height * .7),
        child: Column(mainAxisSize: MainAxisSize.min, children: [
          Padding(padding: const EdgeInsets.fromLTRB(16, 0, 16, 8), child: Text(t(c, 'choose_project'), style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16))),
          if (projects.isEmpty) Padding(padding: const EdgeInsets.all(24), child: Text(t(c, 'no_data'), style: const TextStyle(color: AppColors.muted))),
          Flexible(
            child: ListView(shrinkWrap: true, children: [
              for (final p in projects)
                ListTile(
                  leading: const Icon(Icons.apartment_outlined),
                  title: Text(p.s('name')),
                  subtitle: Num(p.s('code'), style: const TextStyle(fontSize: 12.5, color: AppColors.muted)),
                  onTap: () => Navigator.pop(c, p.key),
                ),
            ]),
          ),
        ]),
      ),
    ),
  );
  if (key == null || !context.mounted) return;
  final b = await loadProject(context, key);
  if (b == null || !context.mounted) return;
  await Navigator.push(context, MaterialPageRoute(builder: (_) => choice == 'payment' ? ProjectPaymentForm(b: b) : ProjectExpenseForm(b: b)));
}

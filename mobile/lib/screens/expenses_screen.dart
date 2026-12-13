import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../data/models.dart';
import '../data/repo.dart';
import '../data/sync.dart';
import '../l10n.dart';
import '../theme.dart';
import '../widgets/common.dart';
import '../widgets/loader.dart';
import 'expense_form_screen.dart';

const expenseTypes = ['company', 'personal', 'project'];

/// The company's expenses, this month by default.
class ExpensesScreen extends StatefulWidget {
  const ExpensesScreen({super.key});

  @override
  State<ExpensesScreen> createState() => _ExpensesScreenState();
}

class _ExpensesScreenState extends State<ExpensesScreen> {
  bool _thisMonth = true;
  String? _type;

  @override
  Widget build(BuildContext context) {
    final repo = context.read<Repo>();
    final now = DateTime.now();
    return Scaffold(
      appBar: AppBar(title: Text(t(context, 'expenses')), actions: const [SyncChip()]),
      floatingActionButton: FloatingActionButton.extended(
        heroTag: 'expense-fab',
        icon: const Icon(Icons.add),
        label: Text(t(context, 'add_expense')),
        onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const ExpenseFormScreen())),
      ),
      body: RefreshIndicator(
        onRefresh: () => context.read<SyncService>().syncNow(),
        child: Loader<List<Expense>>(
          deps: [_thisMonth, _type],
          load: () => repo.expenses(from: _thisMonth ? DateTime(now.year, now.month) : null, type: _type),
          builder: (context, list) {
            // totals by currency of what is shown
            final totals = <String, double>{};
            for (final e in list) {
              totals[e.currencyCode] = (totals[e.currencyCode] ?? 0) + e.amount;
            }
            return ListView(
              padding: const EdgeInsets.fromLTRB(16, 0, 16, 96),
              children: [
                SingleChildScrollView(scrollDirection: Axis.horizontal, child: Row(children: [
                    _chip(t(context, 'this_month'), _thisMonth, () => setState(() => _thisMonth = true)),
                    _chip(t(context, 'all'), !_thisMonth, () => setState(() => _thisMonth = false)),
                    const SizedBox(width: 8),
                    for (final type in expenseTypes) _chip(t(context, '${type}_expense'), _type == type, () => setState(() => _type = _type == type ? null : type)),
                  ]),
                ),
                const SizedBox(height: 4),
                Container(
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(gradient: AppColors.gradient, borderRadius: BorderRadius.circular(18)),
                  child: Row(children: [
                    const Icon(Icons.account_balance_wallet_outlined, color: Colors.white),
                    const SizedBox(width: 10),
                    Text(t(context, 'total'), style: const TextStyle(color: Colors.white70)),
                    const Spacer(),
                    Column(crossAxisAlignment: CrossAxisAlignment.end, children: [
                      if (totals.isEmpty) const Num('0', style: TextStyle(color: Colors.white, fontSize: 20, fontWeight: FontWeight.w800)),
                      for (final e in totals.entries)
                        Num(money(e.value, e.key), style: const TextStyle(color: Colors.white, fontSize: 20, fontWeight: FontWeight.w800)),
                    ]),
                  ]),
                ),
                const SizedBox(height: 12),
                Panel(
                  child: list.isEmpty
                      ? EmptyState(icon: Icons.receipt_long_outlined, text: t(context, 'no_data'))
                      : Column(children: [
                          for (final e in list) ...[
                            _ExpenseTile(expense: e),
                            if (e != list.last) const Divider(indent: 66),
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

  Widget _chip(String label, bool selected, VoidCallback onTap) => Padding(
        padding: const EdgeInsetsDirectional.only(end: 8),
        child: ChoiceChip(label: Text(label), selected: selected, onSelected: (_) => onTap()),
      );
}

class _ExpenseTile extends StatelessWidget {
  const _ExpenseTile({required this.expense});
  final Expense expense;

  @override
  Widget build(BuildContext context) {
    final e = expense;
    final title = e.category ?? t(context, '${e.type}_expense');
    // project expenses are changed on their project's page
    return InkWell(
      onTap: e.type == 'project' ? null : () => Navigator.push(context, MaterialPageRoute(builder: (_) => ExpenseFormScreen(expense: e))),
      child: Padding(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      child: Row(children: [
        Container(
          width: 40,
          height: 40,
          decoration: BoxDecoration(color: AppColors.warningSoft, borderRadius: BorderRadius.circular(12)),
          child: const Icon(Icons.receipt_long, color: AppColors.warning, size: 20),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Row(children: [
              Flexible(child: Text(title, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w600, color: AppColors.heading))),
              if (e.pending) const Padding(padding: EdgeInsetsDirectional.only(start: 6), child: PendingBadge()),
            ]),
            const SizedBox(height: 2),
            Row(children: [
              Num(shortDate(e.date), style: const TextStyle(fontSize: 12.5, color: AppColors.muted)),
              const Text('  ·  ', style: TextStyle(fontSize: 12.5, color: AppColors.muted)),
              Text(t(context, '${e.type}_expense'), style: const TextStyle(fontSize: 12.5, color: AppColors.muted)),
              if ((e.description ?? '').isNotEmpty) ...[
                const Text('  ·  ', style: TextStyle(fontSize: 12.5, color: AppColors.muted)),
                Expanded(child: Text(e.description!, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12.5, color: AppColors.muted))),
              ],
            ]),
          ]),
        ),
        const SizedBox(width: 8),
        Num(money(e.amount, e.currencyCode), style: const TextStyle(fontWeight: FontWeight.w700, color: AppColors.heading)),
      ]),
      ),
    );
  }
}

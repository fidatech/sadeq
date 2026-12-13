import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';

import '../data/models.dart';
import '../data/repo.dart';
import '../data/sync.dart';
import '../l10n.dart';
import '../theme.dart';
import '../widgets/common.dart';
import '../widgets/forms.dart';
import 'expenses_screen.dart';

/// A new expense, with the fields of the website's "Add Expense" form (attachments stay on the website).
class ExpenseFormScreen extends StatefulWidget {
  const ExpenseFormScreen({super.key, this.expense});
  final Expense? expense;

  @override
  State<ExpenseFormScreen> createState() => _ExpenseFormScreenState();
}

class _ExpenseFormScreenState extends State<ExpenseFormScreen> {
  final _form = GlobalKey<FormState>();
  late final _amount = TextEditingController(text: widget.expense == null ? '' : _plain(widget.expense!.amount));
  late final _description = TextEditingController(text: widget.expense?.description);
  late String _type = widget.expense?.type ?? 'company';
  late int? _category = widget.expense?.categoryId;
  late DateTime _date = widget.expense?.date ?? DateTime.now();

  static String _plain(double v) => v == v.roundToDouble() ? v.toStringAsFixed(0) : '$v';
  List<NamedItem> _categories = [];
  Currency? _currency;
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    final repo = context.read<Repo>();
    repo.expenseCategories().then((c) {
      if (mounted) setState(() => _categories = c);
    });
    repo.expenseCurrency().then((c) {
      if (mounted) setState(() => _currency = c);
    });
  }

  @override
  void dispose() {
    _amount.dispose();
    _description.dispose();
    super.dispose();
  }

  Future<void> _pickDate() async {
    final d = await showDatePicker(context: context, initialDate: _date, firstDate: DateTime(2020), lastDate: DateTime.now().add(const Duration(days: 365)));
    if (d != null) setState(() => _date = d);
  }

  Future<void> _save() async {
    if (!_form.currentState!.validate()) return;
    setState(() => _busy = true);
    final repo = context.read<Repo>();
    final old = widget.expense;
    if (old != null) {
      final ok = await saveAndSend(context, () => repo.updateExpense(old,
          type: _type, categoryId: _category, date: _date, amount: double.parse(_amount.text.replaceAll(',', '').trim()), description: _description.text));
      if (!ok && mounted) setState(() => _busy = false);
      return;
    }
    final sync = context.read<SyncService>();
    final key = await repo.createExpense(
      type: _type,
      categoryId: _category,
      date: _date,
      amount: double.parse(_amount.text.replaceAll(',', '').trim()),
      description: _description.text,
    );
    final sent = await sync.sendSoon(key);
    if (!mounted) return;
    toast(context, t(context, sent ? 'saved_online' : 'saved_offline'), warn: !sent);
    Navigator.pop(context, true);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(t(context, widget.expense == null ? 'add_expense' : 'edit')), actions: [
        if (widget.expense != null)
          IconButton(
            tooltip: t(context, 'delete'),
            icon: const Icon(Icons.delete_outline, color: AppColors.debit),
            onPressed: () async {
              if (await confirm(context, t(context, 'delete_confirm_any')) && context.mounted) {
                await saveAndSend(context, () => context.read<Repo>().deleteExpense(widget.expense!));
              }
            },
          ),
      ]),
      body: Form(
        key: _form,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Text(t(context, 'expense_type'), style: const TextStyle(fontWeight: FontWeight.w600)),
            const SizedBox(height: 8),
            SegmentedButton<String>(
              segments: [for (final x in expenseTypes) ButtonSegment(value: x, label: Text(t(context, '${x}_expense')))],
              selected: {_type},
              onSelectionChanged: (s) => setState(() => _type = s.first),
            ),
            const SizedBox(height: 16),
            DropdownButtonFormField<int>(
              value: _category,
              isExpanded: true,
              decoration: InputDecoration(labelText: t(context, 'expense_category'), prefixIcon: const Icon(Icons.category_outlined)),
              items: [for (final c in _categories) DropdownMenuItem(value: c.id, child: Text(c.name, overflow: TextOverflow.ellipsis))],
              onChanged: (v) => setState(() => _category = v),
            ),
            const SizedBox(height: 14),
            InkWell(
              borderRadius: BorderRadius.circular(12),
              onTap: _pickDate,
              child: InputDecorator(
                decoration: InputDecoration(labelText: t(context, 'date'), prefixIcon: const Icon(Icons.event_outlined)),
                child: Num(shortDate(_date)),
              ),
            ),
            const SizedBox(height: 14),
            TextFormField(
              controller: _amount,
              keyboardType: const TextInputType.numberWithOptions(decimal: true),
              textDirection: TextDirection.ltr,
              inputFormatters: [FilteringTextInputFormatter.allow(RegExp(r'[0-9.,]'))],
              style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w700),
              decoration: InputDecoration(labelText: t(context, 'amount'), suffixText: _currency?.code),
              validator: (v) {
                final n = double.tryParse((v ?? '').replaceAll(',', '').trim());
                return n == null || n < 0.01 ? t(context, 'invalid_amount') : null;
              },
            ),
            const SizedBox(height: 14),
            TextFormField(
              controller: _description,
              minLines: 2,
              maxLines: 5,
              decoration: InputDecoration(labelText: t(context, 'description'), prefixIcon: const Icon(Icons.notes)),
            ),
            const SizedBox(height: 24),
            FilledButton(
              onPressed: _busy ? null : _save,
              child: _busy ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2.4, color: Colors.white)) : Text(t(context, 'save')),
            ),
          ],
        ),
      ),
    );
  }
}

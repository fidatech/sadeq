import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';

import '../data/models.dart';
import '../data/repo.dart';
import '../data/sync.dart';
import '../l10n.dart';
import '../theme.dart';
import '../widgets/account_picker.dart';
import '../widgets/common.dart';

/// A new transaction, or a change to one entered by hand (the fields of the website's form).
class TransactionFormScreen extends StatefulWidget {
  const TransactionFormScreen({super.key, this.initialType, this.accountKey, this.editing});

  final String? initialType;
  final String? accountKey;
  final Txn? editing;

  @override
  State<TransactionFormScreen> createState() => _TransactionFormScreenState();
}

class _TransactionFormScreenState extends State<TransactionFormScreen> {
  final _form = GlobalKey<FormState>();
  late final TextEditingController _amount;
  late final TextEditingController _note;
  late String _type;
  Account? _account;
  int? _currency;
  late bool _cash;
  List<Currency> _currencies = [];
  bool _busy = false;
  bool _accountMissing = false;

  @override
  void initState() {
    super.initState();
    final e = widget.editing;
    _type = e?.type ?? widget.initialType ?? 'credit';
    _amount = TextEditingController(text: e == null ? '' : money(e.amount).replaceAll(',', ''));
    _note = TextEditingController(text: e?.note ?? '');
    _cash = e?.isCash ?? false;
    _currency = e?.currencyId;
    final repo = context.read<Repo>();
    repo.currencies().then((list) {
      if (!mounted) return;
      setState(() {
        _currencies = list;
        _currency ??= list.isEmpty ? null : list.first.id;
      });
    });
    final key = e?.accountKey ?? widget.accountKey;
    if (key != null) {
      repo.account(key).then((a) {
        if (mounted) setState(() => _account = a);
      });
    }
  }

  @override
  void dispose() {
    _amount.dispose();
    _note.dispose();
    super.dispose();
  }

  Future<void> _pickAccount() async {
    final a = await pickAccount(context);
    if (a != null) {
      setState(() {
        _account = a;
        _accountMissing = false;
      });
    }
  }

  Future<void> _save() async {
    final valid = _form.currentState!.validate();
    setState(() => _accountMissing = _account == null);
    if (!valid || _account == null || _currency == null) return;
    setState(() => _busy = true);
    final repo = context.read<Repo>();
    final sync = context.read<SyncService>();
    final amount = double.parse(_amount.text.replaceAll(',', '').trim());
    String key;
    if (widget.editing == null) {
      key = await repo.createTransaction(accountKey: _account!.key, currencyId: _currency!, amount: amount, type: _type, isCash: _cash, note: _note.text);
    } else {
      key = widget.editing!.key;
      await repo.updateTransaction(widget.editing!, accountKey: _account!.key, currencyId: _currency!, amount: amount, type: _type, isCash: _cash, note: _note.text);
    }
    final sent = await sync.sendSoon(key);
    if (!mounted) return;
    toast(context, t(context, sent ? 'saved_online' : 'saved_offline'), warn: !sent);
    Navigator.pop(context, true);
  }

  @override
  Widget build(BuildContext context) {
    final color = _type == 'credit' ? AppColors.credit : AppColors.debit;
    return Scaffold(
      appBar: AppBar(title: Text(t(context, widget.editing == null ? 'new_transaction' : 'edit_transaction'))),
      body: Form(
        key: _form,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            SegmentedButton<String>(
              segments: [
                ButtonSegment(value: 'credit', icon: const Icon(Icons.south_west), label: Text(t(context, 'credit'))),
                ButtonSegment(value: 'debit', icon: const Icon(Icons.north_east), label: Text(t(context, 'debit'))),
              ],
              selected: {_type},
              onSelectionChanged: (s) => setState(() => _type = s.first),
              style: ButtonStyle(
                backgroundColor: WidgetStateProperty.resolveWith((s) => s.contains(WidgetState.selected) ? color.withValues(alpha: .12) : Colors.white),
                foregroundColor: WidgetStateProperty.resolveWith((s) => s.contains(WidgetState.selected) ? color : AppColors.text),
              ),
            ),
            const SizedBox(height: 16),
            // the account
            InkWell(
              borderRadius: BorderRadius.circular(12),
              onTap: _pickAccount,
              child: InputDecorator(
                decoration: InputDecoration(
                  labelText: t(context, 'account'),
                  prefixIcon: const Icon(Icons.person_outline),
                  suffixIcon: const Icon(Icons.unfold_more),
                  errorText: _accountMissing ? t(context, 'select_account') : null,
                ),
                isEmpty: _account == null,
                child: _account == null
                    ? null
                    : Row(children: [
                        Flexible(child: Text(_account!.name, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w600))),
                        if (_account!.code.isNotEmpty) ...[
                          const SizedBox(width: 8),
                          Num(_account!.code, style: const TextStyle(color: AppColors.muted, fontSize: 12.5)),
                        ],
                      ]),
              ),
            ),
            const SizedBox(height: 14),
            Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Expanded(
                flex: 3,
                child: TextFormField(
                  controller: _amount,
                  keyboardType: const TextInputType.numberWithOptions(decimal: true),
                  textDirection: TextDirection.ltr,
                  inputFormatters: [FilteringTextInputFormatter.allow(RegExp(r'[0-9.,]'))],
                  style: TextStyle(fontSize: 20, fontWeight: FontWeight.w700, color: color),
                  decoration: InputDecoration(labelText: t(context, 'amount')),
                  validator: (v) {
                    final n = double.tryParse((v ?? '').replaceAll(',', '').trim());
                    return n == null || n < 0.01 ? t(context, 'invalid_amount') : null;
                  },
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                flex: 2,
                child: DropdownButtonFormField<int>(
                  value: _currency,
                  decoration: InputDecoration(labelText: t(context, 'currency')),
                  items: [for (final c in _currencies) DropdownMenuItem(value: c.id, child: Text(c.code))],
                  onChanged: (v) => setState(() => _currency = v),
                  validator: (v) => v == null ? t(context, 'select_currency') : null,
                ),
              ),
            ]),
            const SizedBox(height: 14),
            TextFormField(
              controller: _note,
              minLines: 2,
              maxLines: 4,
              decoration: InputDecoration(labelText: t(context, 'note'), prefixIcon: const Icon(Icons.notes)),
            ),
            const SizedBox(height: 6),
            SwitchListTile(
              contentPadding: EdgeInsets.zero,
              value: _cash,
              onChanged: (v) => setState(() => _cash = v),
              title: Text(t(context, 'is_cash')),
              secondary: const Icon(Icons.payments_outlined),
            ),
            const SizedBox(height: 18),
            FilledButton(
              style: FilledButton.styleFrom(backgroundColor: color),
              onPressed: _busy ? null : _save,
              child: _busy ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2.4, color: Colors.white)) : Text(t(context, 'save')),
            ),
          ],
        ),
      ),
    );
  }
}

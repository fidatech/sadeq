import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../../data/api.dart';
import '../../data/models.dart';
import '../../data/panel.dart';
import '../../data/repo.dart';
import '../../l10n.dart';
import '../../shamsi.dart';
import '../../theme.dart';
import '../../widgets/common.dart';
import '../../widgets/forms.dart';

/// Payroll of a Shamsi month, as the website works it out from attendance. Needs internet;
/// offline it shows the last answer kept on the phone.
class PayrollScreen extends StatefulWidget {
  const PayrollScreen({super.key});

  @override
  State<PayrollScreen> createState() => _PayrollScreenState();
}

class _PayrollScreenState extends State<PayrollScreen> {
  late int _year;
  late int _month;
  List<Map<String, dynamic>> _rows = [];
  DateTime? _from;
  bool _offline = false;
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    final now = toShamsi(DateTime.now());
    _year = now.$1;
    _month = now.$2;
    _load();
  }

  String get _cacheKey => 'payroll:$_year-$_month';

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    final panel = context.read<PanelStore>();
    try {
      final body = await context.read<Api>().get('web', query: {'path': 'admin/payroll/generate', 'month': '$_month', 'year': '$_year'});
      await panel.cache(_cacheKey, body);
      _rows = ((body['data'] as List?) ?? []).cast<Map<String, dynamic>>();
      _from = DateTime.now();
      _offline = false;
    } on ApiException catch (e) {
      final kept = await panel.cached(_cacheKey);
      _rows = ((kept?.$1['data'] as List?) ?? []).cast<Map<String, dynamic>>();
      _from = kept?.$2;
      _offline = e.offline;
      if (!e.offline) _error = e.message;
    }
    if (mounted) setState(() => _loading = false);
  }

  Future<void> _pay(Map<String, dynamic> row) async {
    final choice = await showModalBottomSheet<(Account, int)>(context: context, isScrollControlled: true, showDragHandle: true, backgroundColor: Colors.white, builder: (_) => _PaySheet(row: row));
    if (choice == null || !mounted) return;
    final (cash, currency) = choice;
    final body = {
      'employee_id': row['employee_id'],
      'employee_account_id': row['employee_account_id'],
      'cash_account_id': refOf(cash.key),
      'currency_id': currency,
      'month': _month,
      'year': _year,
      'present_days': row['present_days'],
      'half_days': row['half_days'],
      'absent_days': row['absent_days'],
      'salary_amount': row['salary_amount'],
    };
    final ok = await saveAndSend(context, () => context.read<PanelStore>().change(method: 'POST', path: 'admin/payroll/pay', body: body, label: '${t(context, 'salary')}: ${row['employee_name']}'), pop: false);
    if (ok) await _load();
  }

  Future<void> _payAll() async {
    if (!await confirm(context, t(context, 'pay_all_confirm'), action: t(context, 'pay_all'), danger: false) || !mounted) return;
    final ok = await saveAndSend(context, () => context.read<PanelStore>().change(method: 'POST', path: 'admin/payroll/pay-all', body: {'month': _month, 'year': _year}, label: t(context, 'pay_all')), pop: false);
    if (ok) await _load();
  }

  @override
  Widget build(BuildContext context) {
    final lang = Localizations.localeOf(context).languageCode;
    final unpaid = _rows.where((r) => r['is_paid'] != true && (double.tryParse('${r['salary_amount']}') ?? 0) > 0).toList();
    final total = _rows.fold<double>(0, (s, r) => s + (double.tryParse('${r['salary_amount']}') ?? 0));
    return Scaffold(
      appBar: AppBar(title: Text(t(context, 'payroll')), actions: const [SyncChip()]),
      body: RefreshIndicator(
        onRefresh: _load,
        child: ListView(padding: const EdgeInsets.all(16), children: [
          Row(children: [
            Expanded(
              flex: 3,
              child: ChoiceIn<int>(
                label: t(context, 'month'),
                value: _month,
                items: {for (var m = 1; m <= 12; m++) m: '$m · ${shamsiMonths[lang]![m - 1]}'},
                onChanged: (v) {
                  _month = v ?? _month;
                  _load();
                },
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              flex: 2,
              child: ChoiceIn<int>(
                label: t(context, 'year'),
                value: _year,
                items: {for (var y = toShamsi(DateTime.now()).$1; y >= 1400; y--) y: '$y'},
                onChanged: (v) {
                  _year = v ?? _year;
                  _load();
                },
              ),
            ),
          ]),
          const SizedBox(height: 10),
          if (_offline || _error != null)
            Container(
              padding: const EdgeInsets.all(12),
              margin: const EdgeInsets.only(bottom: 10),
              decoration: BoxDecoration(color: _error != null ? AppColors.debitSoft : AppColors.warningSoft, borderRadius: BorderRadius.circular(12)),
              child: Text(_error ?? '${t(context, 'payroll_online')}${_from == null ? '' : '\n${t(context, 'shown_from')}: ${dateTime(_from!)}'}'),
            ),
          Container(
            padding: const EdgeInsets.all(16),
            decoration: BoxDecoration(gradient: AppColors.gradient, borderRadius: BorderRadius.circular(18)),
            child: Row(children: [
              const Icon(Icons.payments_outlined, color: Colors.white),
              const SizedBox(width: 10),
              Expanded(child: Text('${shamsiMonths[lang]![_month - 1]} $_year · ${_rows.length} ${t(context, 'employees')}', style: const TextStyle(color: Colors.white70))),
              Num(money(total), style: const TextStyle(color: Colors.white, fontSize: 20, fontWeight: FontWeight.w800)),
            ]),
          ),
          const SizedBox(height: 12),
          if (_loading) const Center(child: Padding(padding: EdgeInsets.all(24), child: CircularProgressIndicator())),
          if (!_loading)
            Panel(
              child: _rows.isEmpty
                  ? EmptyState(icon: Icons.payments_outlined, text: t(context, 'no_data'))
                  : Column(children: [
                      for (final (rowIndex, r) in _rows.indexed) ...[
                        Numbered(no: rowIndex + 1, child: _PayRow(row: r, onPay: _offline ? null : () => _pay(r))),
                        if (r != _rows.last) const Divider(indent: 16, endIndent: 16),
                      ],
                    ]),
            ),
          if (!_loading && unpaid.isNotEmpty && !_offline) ...[
            const SizedBox(height: 12),
            FilledButton.icon(onPressed: _payAll, icon: const Icon(Icons.done_all), label: Text('${t(context, 'pay_all')} (${unpaid.length})')),
          ],
        ]),
      ),
    );
  }
}

class _PayRow extends StatelessWidget {
  const _PayRow({required this.row, this.onPay});
  final Map<String, dynamic> row;
  final VoidCallback? onPay;

  @override
  Widget build(BuildContext context) {
    final paid = row['is_paid'] == true;
    final amount = double.tryParse('${row['salary_amount']}') ?? 0;
    return Padding(
      padding: const EdgeInsets.all(14),
      child: Row(children: [
        Expanded(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Text('${row['employee_name']}', style: const TextStyle(fontWeight: FontWeight.w700)),
            const SizedBox(height: 2),
            Text('${t(context, 'present')}: ${row['present_days']}  ·  ${t(context, 'half_day')}: ${row['half_days']}  ·  ${t(context, 'absent')}: ${row['absent_days']}',
                style: const TextStyle(fontSize: 12.5, color: AppColors.muted)),
          ]),
        ),
        Column(crossAxisAlignment: CrossAxisAlignment.end, children: [
          Num(money(amount), style: const TextStyle(fontWeight: FontWeight.w800)),
          const SizedBox(height: 4),
          paid
              ? Tag(t(context, 'is_paid'), AppColors.credit)
              : amount > 0 && onPay != null
                  ? SizedBox(height: 32, child: FilledButton(style: FilledButton.styleFrom(minimumSize: const Size(64, 32), padding: const EdgeInsets.symmetric(horizontal: 14)), onPressed: onPay, child: Text(t(context, 'pay'))))
                  : Tag(t(context, 'unpaid'), AppColors.muted),
        ]),
      ]),
    );
  }
}

/// Which safe pays the salary, and in which currency.
class _PaySheet extends StatefulWidget {
  const _PaySheet({required this.row});
  final Map<String, dynamic> row;

  @override
  State<_PaySheet> createState() => _PaySheetState();
}

class _PaySheetState extends State<_PaySheet> {
  List<Account> _safes = [];
  List<Currency> _currencies = [];
  Account? _cash;
  int? _currency;

  @override
  void initState() {
    super.initState();
    final repo = context.read<Repo>();
    Future(() async {
      final safes = (await repo.accounts(safesOnly: true)).where((a) => a.id != null && (a.subCategoryId == 5 || a.subCategoryId == null)).toList();
      final currencies = await repo.currencies();
      if (!mounted) return;
      setState(() {
        _safes = safes;
        _currencies = currencies;
        _cash = safes.isEmpty ? null : safes.first;
        _currency = currencies.isEmpty ? null : currencies.firstWhere((c) => c.code == 'AFN', orElse: () => currencies.first).id;
      });
    });
  }

  @override
  Widget build(BuildContext context) => Padding(
        padding: EdgeInsets.fromLTRB(20, 0, 20, 20 + MediaQuery.of(context).viewInsets.bottom),
        child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
          Text('${widget.row['employee_name']}', style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
          Num(money(double.tryParse('${widget.row['salary_amount']}') ?? 0), style: const TextStyle(fontSize: 26, fontWeight: FontWeight.w800, color: AppColors.primary)),
          const SizedBox(height: 14),
          ChoiceIn<int>(label: t(context, 'cash_account'), value: _cash?.id, items: {for (final a in _safes) a.id!: a.name}, onChanged: (v) => setState(() => _cash = _safes.firstWhere((a) => a.id == v))),
          const SizedBox(height: 12),
          ChoiceIn<int>(label: t(context, 'currency'), value: _currency, items: {for (final c in _currencies) c.id: c.code}, onChanged: (v) => setState(() => _currency = v)),
          const SizedBox(height: 18),
          FilledButton(onPressed: _cash == null || _currency == null ? null : () => Navigator.pop(context, (_cash!, _currency!)), child: Text(t(context, 'pay'))),
        ]),
      );
}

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

class _Data {
  _Data(this.purchases, this.materials, this.accounts, this.currencies);
  final List<R> purchases;
  final Map<int, R> materials;
  final Map<int, Account> accounts;
  final Map<int, Currency> currencies;
}

/// Material purchases, like the website's Material Purchases page.
class PurchasesScreen extends StatefulWidget {
  const PurchasesScreen({super.key});

  @override
  State<PurchasesScreen> createState() => _PurchasesScreenState();
}

class _PurchasesScreenState extends State<PurchasesScreen> {
  bool _thisMonth = true;

  @override
  Widget build(BuildContext context) {
    final panel = context.read<PanelStore>();
    final repo = context.read<Repo>();
    final now = DateTime.now();
    final from = shortDate(DateTime(now.year, now.month));
    return Scaffold(
      appBar: AppBar(title: Text(t(context, 'material_purchases')), actions: const [SyncChip()]),
      floatingActionButton: FloatingActionButton.extended(
        heroTag: 'purchases-fab',
        icon: const Icon(Icons.add_shopping_cart),
        label: Text(t(context, 'new_purchase')),
        onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const PurchaseForm())),
      ),
      body: RefreshIndicator(
        onRefresh: () => context.read<SyncService>().syncNow(),
        child: Loader<_Data>(
          deps: [_thisMonth],
          load: () async {
            final list = await panel.all('material_purchases', where: (p) => !_thisMonth || p.s('purchase_date').compareTo(from) >= 0);
            list.sort((a, b) => b.s('purchase_date').compareTo(a.s('purchase_date')));
            return _Data(list, await panel.byId('materials'), await repo.accountsById(), await repo.currenciesById());
          },
          builder: (context, d) {
            final totals = <String, double>{};
            for (final p in d.purchases) {
              final c = d.currencies[p.i('currency_id')]?.code ?? '';
              totals[c] = (totals[c] ?? 0) + p.n('total_cost');
            }
            return ListView(padding: const EdgeInsets.fromLTRB(16, 0, 16, 96), children: [
              Row(children: [
                ChoiceChip(label: Text(t(context, 'this_month')), selected: _thisMonth, onSelected: (_) => setState(() => _thisMonth = true)),
                const SizedBox(width: 8),
                ChoiceChip(label: Text(t(context, 'all')), selected: !_thisMonth, onSelected: (_) => setState(() => _thisMonth = false)),
              ]),
              const SizedBox(height: 8),
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(gradient: AppColors.gradient, borderRadius: BorderRadius.circular(18)),
                child: Row(children: [
                  const Icon(Icons.shopping_cart_outlined, color: Colors.white),
                  const SizedBox(width: 10),
                  Text('${t(context, 'total')} · ${d.purchases.length}', style: const TextStyle(color: Colors.white70)),
                  const Spacer(),
                  Column(crossAxisAlignment: CrossAxisAlignment.end, children: [
                    if (totals.isEmpty) const Num('0', style: TextStyle(color: Colors.white, fontSize: 20, fontWeight: FontWeight.w800)),
                    for (final e in totals.entries) Num(money(e.value, e.key), style: const TextStyle(color: Colors.white, fontSize: 18, fontWeight: FontWeight.w800)),
                  ]),
                ]),
              ),
              const SizedBox(height: 12),
              Panel(
                child: d.purchases.isEmpty
                    ? EmptyState(icon: Icons.shopping_cart_outlined, text: t(context, 'no_data'))
                    : Column(children: [
                        for (final p in d.purchases)
                          PurchaseTile(
                            p: p,
                            materialName: d.materials[p.i('material_id')]?.s('name') ?? t(context, 'material'),
                            vendor: d.accounts[p.i('vendor_account_id')]?.name,
                            code: d.currencies[p.i('currency_id')]?.code ?? '',
                          ),
                      ]),
              ),
            ]);
          },
        ),
      ),
    );
  }
}

class PurchaseTile extends StatelessWidget {
  const PurchaseTile({super.key, required this.p, required this.materialName, this.vendor, required this.code});
  final R p;
  final String materialName;
  final String? vendor;
  final String code;

  @override
  Widget build(BuildContext context) {
    final credit = p.s('payment_status') == 'credit';
    return ListTile(
      title: Row(children: [
        Flexible(child: Text(materialName, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w600))),
        if (p.pending) const Padding(padding: EdgeInsetsDirectional.only(start: 6), child: PendingBadge()),
      ]),
      subtitle: Text([ltr(p.s('purchase_date').split('T').first), ltr('${money(p.n('quantity'))} × ${money(p.n('purchase_price'))}'), if (vendor != null) vendor].join('  ·  '),
          style: const TextStyle(fontSize: 12.5, color: AppColors.muted)),
      trailing: Column(mainAxisAlignment: MainAxisAlignment.center, crossAxisAlignment: CrossAxisAlignment.end, children: [
        Num(money(p.n('total_cost'), code), style: const TextStyle(fontWeight: FontWeight.w700)),
        Tag(t(context, credit ? 'on_credit' : 'paid'), credit ? AppColors.warning : AppColors.credit),
      ]),
      onTap: () => _actions(context),
    );
  }

  Future<void> _actions(BuildContext context) async {
    final panel = context.read<PanelStore>();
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
    if (choice == 'edit') Navigator.push(context, MaterialPageRoute(builder: (_) => PurchaseForm(purchase: p)));
    if (choice == 'delete' && await confirm(context, t(context, 'delete_confirm_any')) && context.mounted) {
      await saveAndSend(context, () => panel.change(method: 'DELETE', path: 'admin/material-purchases/${p.ref}', table: 'material_purchases', deletes: p.key, label: materialName), pop: false);
    }
  }
}

/// A material purchase (the website's form): paid from a safe, or on credit from the vendor.
class PurchaseForm extends StatefulWidget {
  const PurchaseForm({super.key, this.purchase, this.materialId});
  final R? purchase;
  final int? materialId;

  @override
  State<PurchaseForm> createState() => _PurchaseFormState();
}

class _PurchaseFormState extends State<PurchaseForm> {
  final _form = GlobalKey<FormState>();
  late final _qty = TextEditingController(text: _v('quantity'));
  late final _buy = TextEditingController(text: _v('purchase_price'));
  late final _sell = TextEditingController(text: _v('sale_price'));
  late final _notes = TextEditingController(text: widget.purchase?.s('notes'));
  late int? _material = widget.purchase?.i('material_id') ?? widget.materialId;
  late int? _project = widget.purchase?.i('project_id');
  late String _status = widget.purchase?.s('payment_status') ?? 'paid';
  late DateTime? _date = widget.purchase?.date('purchase_date') ?? DateTime.now();
  Account? _vendor;
  Account? _paidFrom;
  Map<int, R> _materials = {};
  Map<int, R> _projects = {};
  bool _busy = false;

  String _v(String k) => widget.purchase == null ? '' : money(widget.purchase!.n(k)).replaceAll(',', '');

  @override
  void initState() {
    super.initState();
    final panel = context.read<PanelStore>();
    final repo = context.read<Repo>();
    Future(() async {
      final materials = await panel.byId('materials');
      final projects = await panel.byId('projects');
      final accounts = await repo.accountsById();
      if (!mounted) return;
      setState(() {
        _materials = materials;
        _projects = projects;
        _vendor = accounts[widget.purchase?.i('vendor_account_id')];
        _paidFrom = accounts[widget.purchase?.i('paid_from_account_id')];
        if (widget.purchase == null && _material != null) _fillPrices(_material!);
      });
    });
  }

  void _fillPrices(int id) {
    final m = _materials[id];
    if (m == null) return;
    if (_buy.text.isEmpty) _buy.text = money(m.n('purchase_price')).replaceAll(',', '');
    if (_sell.text.isEmpty) _sell.text = money(m.n('sale_price')).replaceAll(',', '');
  }

  Future<void> _save() async {
    if (!_form.currentState!.validate()) return;
    setState(() => _busy = true);
    final m = _materials[_material]!;
    final qty = NumIn.parse(_qty.text)!;
    final buy = NumIn.parse(_buy.text)!;
    final body = {
      'material_id': m.ref,
      'quantity': qty,
      'purchase_price': buy,
      'sale_price': NumIn.parse(_sell.text),
      'payment_status': _status,
      'vendor_account_id': refOf(_vendor!.key),
      'paid_from_account_id': _status == 'paid' ? refOf(_paidFrom!.key) : null,
      'project_id': _project == null ? null : _projects[_project]?.ref,
      'purchase_date': shortDate(_date!),
      'notes': _notes.text.trim().isEmpty ? null : _notes.text.trim(),
    };
    final local = {
      ...body,
      'material_id': _material,
      'vendor_account_id': _vendor!.id,
      'paid_from_account_id': _paidFrom?.id,
      'project_id': _project,
      'total_cost': qty * buy,
      'currency_id': m.i('currency_id'),
    };
    final p = widget.purchase;
    final panel = context.read<PanelStore>();
    await saveAndSend(
      context,
      () => p == null
          ? panel.change(method: 'POST', path: 'admin/material-purchases', body: body, table: 'material_purchases', creates: 'material_purchases', local: local, label: m.s('name'))
          : panel.change(method: 'POST', path: 'admin/material-purchases/${p.ref}', body: body, table: 'material_purchases', updates: p.key, local: local, label: m.s('name')),
    );
    if (mounted) setState(() => _busy = false);
  }

  @override
  Widget build(BuildContext context) {
    final mats = _materials.values.toList()..sort((a, b) => a.s('name').compareTo(b.s('name')));
    return FormPage(
      title: t(context, widget.purchase == null ? 'new_purchase' : 'edit_purchase'),
      formKey: _form,
      busy: _busy,
      onSave: _save,
      children: [
        ChoiceIn<int>(
          label: t(context, 'material'),
          icon: Icons.inventory_2_outlined,
          value: _material,
          items: {for (final m in mats) m.id!: m.s('name')},
          onChanged: (v) => setState(() {
            _material = v;
            if (v != null) _fillPrices(v);
          }),
        ),
        NumIn(_qty, t(context, 'quantity'), allowZero: false, suffix: _materials[_material]?.s('unit')),
        Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Expanded(child: NumIn(_buy, t(context, 'purchase_price'))),
          const SizedBox(width: 10),
          Expanded(child: NumIn(_sell, t(context, 'sale_price'))),
        ]),
        SegmentedButton<String>(
          segments: [
            ButtonSegment(value: 'paid', label: Text(t(context, 'paid'))),
            ButtonSegment(value: 'credit', label: Text(t(context, 'on_credit'))),
          ],
          selected: {_status},
          onSelectionChanged: (s) => setState(() => _status = s.first),
        ),
        AccountIn(label: t(context, 'vendor'), value: _vendor, onChanged: (a) => setState(() => _vendor = a)),
        if (_status == 'paid') AccountIn(label: t(context, 'paid_from'), value: _paidFrom, safesOnly: true, onChanged: (a) => setState(() => _paidFrom = a)),
        ChoiceIn<int>(
          label: '${t(context, 'project')} (${t(context, 'optional')})',
          icon: Icons.apartment_outlined,
          required: false,
          value: _project,
          items: {for (final p in _projects.values) p.id!: p.s('name')},
          onChanged: (v) => setState(() => _project = v),
        ),
        DateIn(label: t(context, 'purchase_date'), value: _date, onChanged: (d) => setState(() => _date = d ?? _date)),
        TextIn(_notes, t(context, 'notes'), icon: Icons.notes, lines: 2),
      ],
    );
  }
}

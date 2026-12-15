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
import 'purchases_screen.dart';

class _Data {
  _Data(this.materials, this.currencies);
  final List<R> materials;
  final Map<int, Currency> currencies;
}

/// The materials (products) with their stock and prices, like the website's Materials page.
class MaterialsScreen extends StatefulWidget {
  const MaterialsScreen({super.key});

  @override
  State<MaterialsScreen> createState() => _MaterialsScreenState();
}

class _MaterialsScreenState extends State<MaterialsScreen> {
  String _query = '';

  @override
  Widget build(BuildContext context) {
    final panel = context.read<PanelStore>();
    return Scaffold(
      appBar: AppBar(title: Text(t(context, 'products')), actions: const [SyncChip()]),
      floatingActionButton: FloatingActionButton.extended(
        heroTag: 'materials-fab',
        icon: const Icon(Icons.add),
        label: Text(t(context, 'new_material')),
        onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const MaterialForm())),
      ),
      body: RefreshIndicator(
        onRefresh: () => context.read<SyncService>().syncNow(),
        child: Loader<_Data>(
          deps: [_query],
          load: () async {
            final q = _query.trim().toLowerCase();
            final list = await panel.all('materials', where: (m) => q.isEmpty || m.s('name').toLowerCase().contains(q));
            list.sort((a, b) => a.s('name').toLowerCase().compareTo(b.s('name').toLowerCase()));
            return _Data(list, await context.read<Repo>().currenciesById());
          },
          builder: (context, d) => ListView(padding: const EdgeInsets.fromLTRB(16, 0, 16, 96), children: [
            TextField(onChanged: (v) => setState(() => _query = v), decoration: InputDecoration(hintText: t(context, 'search'), prefixIcon: const Icon(Icons.search))),
            const SizedBox(height: 12),
            Panel(
              child: d.materials.isEmpty
                  ? EmptyState(icon: Icons.inventory_2_outlined, text: t(context, 'no_data'))
                  : Column(children: [
                      for (final (rowIndex, m) in d.materials.indexed) ...[
                        Numbered(no: rowIndex + 1, child: _MaterialTile(m: m, code: d.currencies[m.i('currency_id')]?.code ?? '')),
                        if (m != d.materials.last) const Divider(indent: 66),
                      ],
                    ]),
            ),
          ]),
        ),
      ),
    );
  }
}

class _MaterialTile extends StatelessWidget {
  const _MaterialTile({required this.m, required this.code});
  final R m;
  final String code;

  @override
  Widget build(BuildContext context) {
    final stock = m.n('available_items');
    return InkWell(
      onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => MaterialScreen(materialKey: m.key))),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
        child: Row(children: [
          Container(
            width: 40,
            height: 40,
            decoration: BoxDecoration(color: AppColors.primarySoft, borderRadius: BorderRadius.circular(12)),
            child: const Icon(Icons.inventory_2_outlined, color: AppColors.primary, size: 20),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Row(children: [
                Flexible(child: Text(m.s('name'), maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w700, color: AppColors.heading))),
                if (m.pending) const Padding(padding: EdgeInsetsDirectional.only(start: 6), child: PendingBadge()),
              ]),
              Text('${t(context, 'purchase_price')}: ${ltr(money(m.n('purchase_price'), code))}  ·  ${t(context, 'sale_price')}: ${ltr(money(m.n('sale_price'), code))}',
                  style: const TextStyle(fontSize: 12.5, color: AppColors.muted)),
            ]),
          ),
          const SizedBox(width: 8),
          Column(crossAxisAlignment: CrossAxisAlignment.end, children: [
            Num(money(stock), style: TextStyle(fontWeight: FontWeight.w800, color: stock > 0 ? AppColors.heading : AppColors.debit)),
            Text(m.sn('unit') ?? t(context, 'stock'), style: const TextStyle(fontSize: 12.5, color: AppColors.muted)),
          ]),
          RowMenu(
            onEdit: () => Navigator.push(context, MaterialPageRoute(builder: (_) => MaterialForm(material: m))),
            onDelete: () => context.read<PanelStore>().change(method: 'DELETE', path: 'admin/materials/${m.ref}', table: 'materials', deletes: m.key, label: m.s('name')),
          ),
        ]),
      ),
    );
  }
}

class _Detail {
  _Detail(this.m, this.purchases, this.used, this.projects, this.accounts, this.currencies);
  final R? m;
  final List<R> purchases;
  final List<R> used;
  final Map<int, R> projects;
  final Map<int, Account> accounts;
  final Map<int, Currency> currencies;
}

/// One material: stock, prices, its purchases and the projects it went to.
class MaterialScreen extends StatelessWidget {
  const MaterialScreen({super.key, required this.materialKey});
  final String materialKey;

  @override
  Widget build(BuildContext context) {
    final panel = context.read<PanelStore>();
    final repo = context.read<Repo>();
    return Loader<_Detail>(
      load: () async {
        final m = await panel.one('materials', materialKey);
        bool mine(R r) => m != null && (r.d['material_id'] == m.id || r.d['material_id'] == m.ref);
        final purchases = (await panel.all('material_purchases', where: mine))..sort((a, b) => b.s('purchase_date').compareTo(a.s('purchase_date')));
        return _Detail(m, purchases, await panel.all('project_materials', where: mine), await panel.byId('projects'), await repo.accountsById(), await repo.currenciesById());
      },
      builder: (context, d) {
        final m = d.m;
        if (m == null) return Scaffold(appBar: AppBar(), body: EmptyState(icon: Icons.inventory_2_outlined, text: t(context, 'needs_sync_first')));
        final code = d.currencies[m.i('currency_id')]?.code ?? '';
        return Scaffold(
          appBar: AppBar(title: Text(m.s('name')), actions: [
            IconButton(tooltip: t(context, 'edit'), icon: const Icon(Icons.edit_outlined), onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => MaterialForm(material: m)))),
            IconButton(
              tooltip: t(context, 'delete'),
              icon: const Icon(Icons.delete_outline),
              onPressed: () async {
                if (await confirm(context, t(context, 'delete_confirm_any')) && context.mounted) {
                  final ok = await saveAndSend(context, () => panel.change(method: 'DELETE', path: 'admin/materials/${m.ref}', table: 'materials', deletes: m.key, label: m.s('name')), pop: false);
                  if (ok && context.mounted) Navigator.pop(context);
                }
              },
            ),
          ]),
          floatingActionButton: FloatingActionButton.extended(
            heroTag: 'material-buy',
            icon: const Icon(Icons.add_shopping_cart),
            label: Text(t(context, 'new_purchase')),
            onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => PurchaseForm(materialId: m.id))),
          ),
          body: ListView(padding: const EdgeInsets.fromLTRB(16, 8, 16, 96), children: [
            Panel(
              child: Column(children: [
                InfoRow(t(context, 'stock'), '${money(m.n('available_items'))} ${m.s('unit')}', bold: true),
                const Divider(indent: 14, endIndent: 14),
                InfoRow(t(context, 'purchase_price'), money(m.n('purchase_price'), code)),
                const Divider(indent: 14, endIndent: 14),
                InfoRow(t(context, 'sale_price'), money(m.n('sale_price'), code)),
                if (m.sn('description') != null) ...[const Divider(indent: 14, endIndent: 14), Padding(padding: const EdgeInsets.all(14), child: Text(m.s('description')))],
              ]),
            ),
            SectionTitle(t(context, 'purchases')),
            Panel(
              child: d.purchases.isEmpty
                  ? EmptyState(icon: Icons.shopping_cart_outlined, text: t(context, 'no_data'))
                  : Column(children: [
                      for (final (rowIndex, p) in d.purchases.indexed)
                        Numbered(no: rowIndex + 1, child: PurchaseTile(p: p, materialName: m.s('name'), vendor: d.accounts[p.i('vendor_account_id')]?.name, code: d.currencies[p.i('currency_id')]?.code ?? code)),
                    ]),
            ),
            SectionTitle(t(context, 'used_in_projects')),
            Panel(
              child: d.used.isEmpty
                  ? EmptyState(icon: Icons.apartment_outlined, text: t(context, 'no_data'))
                  : Column(children: [
                      for (final (rowIndex, u) in d.used.indexed)
                        Numbered(no: rowIndex + 1, child: ListTile(
                          title: Text(d.projects[u.i('project_id')]?.s('name') ?? t(context, 'project')),
                          subtitle: Text(ltr('${money(u.n('quantity'))} ${m.s('unit')} × ${money(u.n('unit_price'))}')),
                          trailing: Num(money(u.n('total_cost'), code), style: const TextStyle(fontWeight: FontWeight.w700)),
                        )),
                    ]),
            ),
          ]),
        );
      },
    );
  }
}

/// A new material or a change to one (the website's material form).
class MaterialForm extends StatefulWidget {
  const MaterialForm({super.key, this.material});
  final R? material;

  @override
  State<MaterialForm> createState() => _MaterialFormState();
}

class _MaterialFormState extends State<MaterialForm> {
  final _form = GlobalKey<FormState>();
  late final _name = TextEditingController(text: widget.material?.s('name'));
  late final _unit = TextEditingController(text: widget.material?.s('unit'));
  late final _buy = TextEditingController(text: widget.material == null ? '' : money(widget.material!.n('purchase_price')).replaceAll(',', ''));
  late final _sell = TextEditingController(text: widget.material == null ? '' : money(widget.material!.n('sale_price')).replaceAll(',', ''));
  late final _description = TextEditingController(text: widget.material?.s('description'));
  late int? _currency = widget.material?.i('currency_id');
  List<Currency> _currencies = [];
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    context.read<Repo>().currencies().then((c) => mounted ? setState(() {
          _currencies = c;
          _currency ??= c.isEmpty ? null : c.first.id;
        }) : null);
  }

  Future<void> _save() async {
    if (!_form.currentState!.validate()) return;
    setState(() => _busy = true);
    final body = {
      'name': _name.text.trim(),
      'unit': _unit.text.trim().isEmpty ? null : _unit.text.trim(),
      'purchase_price': NumIn.parse(_buy.text),
      'sale_price': NumIn.parse(_sell.text),
      'currency_id': _currency,
      'description': _description.text.trim().isEmpty ? null : _description.text.trim(),
    };
    final m = widget.material;
    final panel = context.read<PanelStore>();
    await saveAndSend(
      context,
      () => m == null
          ? panel.change(method: 'POST', path: 'admin/materials', body: body, table: 'materials', creates: 'materials', local: {...body, 'available_items': 0, 'is_active': 1}, label: _name.text.trim())
          : panel.change(method: 'POST', path: 'admin/materials/${m.ref}', body: body, table: 'materials', updates: m.key, local: body, label: _name.text.trim()),
    );
    if (mounted) setState(() => _busy = false);
  }

  @override
  Widget build(BuildContext context) => FormPage(
        title: t(context, widget.material == null ? 'new_material' : 'edit_material'),
        formKey: _form,
        busy: _busy,
        onSave: _save,
        children: [
          TextIn(_name, t(context, 'material'), icon: Icons.inventory_2_outlined, required: true),
          TextIn(_unit, '${t(context, 'unit')} (${t(context, 'optional')})', icon: Icons.straighten),
          Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
            Expanded(child: NumIn(_buy, t(context, 'purchase_price'))),
            const SizedBox(width: 10),
            Expanded(child: NumIn(_sell, t(context, 'sale_price'))),
          ]),
          ChoiceIn<int>(label: t(context, 'currency'), value: _currency, items: {for (final c in _currencies) c.id: c.code}, onChanged: (v) => setState(() => _currency = v)),
          TextIn(_description, t(context, 'description'), icon: Icons.notes, lines: 2),
        ],
      );
}

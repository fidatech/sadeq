import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../data/models.dart';
import '../data/repo.dart';
import '../data/session.dart';
import '../data/sync.dart';
import '../l10n.dart';
import '../theme.dart';
import '../widgets/common.dart';
import '../widgets/loader.dart';
import 'transaction_form_screen.dart';
import 'transaction_sheet.dart';

class _Data {
  _Data(this.txns, this.totals, this.currencies);
  final List<Txn> txns;
  final List<Totals> totals;
  final List<Currency> currencies;
}

enum _Period { today, week, month, all }

/// All transactions, like the website's Transactions page (today by default).
class TransactionsScreen extends StatefulWidget {
  const TransactionsScreen({super.key, this.journal = false});

  /// Opened from Reports as the Journal (its own page, without the New button).
  final bool journal;

  @override
  State<TransactionsScreen> createState() => _TransactionsScreenState();
}

class _TransactionsScreenState extends State<TransactionsScreen> {
  _Period _period = _Period.today;
  String? _type;
  int? _currency;
  String _query = '';
  bool _searching = false;

  DateTime? get _from {
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    return switch (_period) {
      _Period.today => today,
      _Period.week => today.subtract(const Duration(days: 6)),
      _Period.month => today.subtract(const Duration(days: 29)),
      _Period.all => null,
    };
  }

  @override
  Widget build(BuildContext context) {
    final repo = context.read<Repo>();
    final canAdd = context.watch<Session>().can('create transactions');
    return Scaffold(
      appBar: AppBar(
        title: _searching
            ? TextField(
                autofocus: true,
                decoration: InputDecoration(hintText: t(context, 'search'), border: InputBorder.none, filled: false),
                onChanged: (v) => setState(() => _query = v),
              )
            : Text(t(context, widget.journal ? 'journal' : 'transactions')),
        actions: [
          IconButton(
            tooltip: t(context, _searching ? 'clear' : 'search'),
            icon: Icon(_searching ? Icons.close : Icons.search),
            onPressed: () => setState(() {
              _searching = !_searching;
              _query = '';
            }),
          ),
          const SyncChip(),
        ],
      ),
      floatingActionButton: canAdd && !widget.journal
          ? FloatingActionButton.extended(
              heroTag: 'tx-fab',
              icon: const Icon(Icons.add),
              label: Text(t(context, 'new_transaction')),
              onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const TransactionFormScreen())),
            )
          : null,
      body: RefreshIndicator(
        onRefresh: () => context.read<SyncService>().syncNow(),
        child: Loader<_Data>(
          deps: [_period, _type, _currency, _query],
          load: () async {
            final from = _from;
            return _Data(
              await repo.transactions(from: from, type: _type, currencyId: _currency, query: _query, limit: 500),
              await repo.totals(from: from, type: _type, currencyId: _currency),
              await repo.currencies(),
            );
          },
          builder: (context, d) => ListView(
            padding: const EdgeInsets.fromLTRB(16, 0, 16, 96),
            children: [
              _chips([
                (t(context, 'today'), _period == _Period.today, () => setState(() => _period = _Period.today)),
                (t(context, 'last_7_days'), _period == _Period.week, () => setState(() => _period = _Period.week)),
                (t(context, 'last_30_days'), _period == _Period.month, () => setState(() => _period = _Period.month)),
                (t(context, 'all'), _period == _Period.all, () => setState(() => _period = _Period.all)),
              ]),
              _chips([
                (t(context, 'all'), _type == null && _currency == null, () => setState(() {
                      _type = null;
                      _currency = null;
                    })),
                (t(context, 'credit'), _type == 'credit', () => setState(() => _type = _type == 'credit' ? null : 'credit')),
                (t(context, 'debit'), _type == 'debit', () => setState(() => _type = _type == 'debit' ? null : 'debit')),
                for (final c in d.currencies) (c.code, _currency == c.id, () => setState(() => _currency = _currency == c.id ? null : c.id)),
              ]),
              if (d.totals.isNotEmpty) ...[
                const SizedBox(height: 4),
                SizedBox(
                  height: 92,
                  child: ListView.separated(
                    scrollDirection: Axis.horizontal,
                    itemCount: d.totals.length,
                    separatorBuilder: (_, __) => const SizedBox(width: 10),
                    itemBuilder: (context, i) => _SummaryCard(totals: d.totals[i]),
                  ),
                ),
              ],
              const SizedBox(height: 12),
              Panel(
                child: d.txns.isEmpty
                    ? EmptyState(icon: Icons.swap_horiz, text: t(context, 'no_data'))
                    : Column(children: [
                        for (final (rowIndex, x) in d.txns.indexed) ...[
                          Numbered(no: rowIndex + 1, child: TxnTile(txn: x, onTap: () => showTransaction(context, x.key), menu: txnMenu(context, x))),
                          if (x != d.txns.last) const Divider(indent: 66),
                        ],
                      ]),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _chips(List<(String, bool, VoidCallback)> items) => SingleChildScrollView(scrollDirection: Axis.horizontal, child: Row(children: [
          for (final (label, selected, onTap) in items)
            Padding(
              padding: const EdgeInsetsDirectional.only(end: 8),
              child: ChoiceChip(label: Text(label), selected: selected, onSelected: (_) => onTap()),
            ),
        ]),
      );
}

class _SummaryCard extends StatelessWidget {
  const _SummaryCard({required this.totals});
  final Totals totals;

  @override
  Widget build(BuildContext context) => SizedBox(
        width: 230,
        child: Panel(
          padding: const EdgeInsets.all(12),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, mainAxisAlignment: MainAxisAlignment.center, children: [
            Row(children: [
              Text(totals.currencyCode, style: const TextStyle(fontWeight: FontWeight.w800, color: AppColors.primary)),
              const Spacer(),
              Num(money(totals.balance), style: TextStyle(fontWeight: FontWeight.w800, color: totals.balance < 0 ? AppColors.debit : AppColors.heading)),
            ]),
            const SizedBox(height: 6),
            Row(children: [
              const Icon(Icons.south_west, size: 14, color: AppColors.credit),
              const SizedBox(width: 4),
              Num(money(totals.credit), style: const TextStyle(fontSize: 12.5, color: AppColors.credit, fontWeight: FontWeight.w600)),
              const Spacer(),
              const Icon(Icons.north_east, size: 14, color: AppColors.debit),
              const SizedBox(width: 4),
              Num(money(totals.debit), style: const TextStyle(fontSize: 12.5, color: AppColors.debit, fontWeight: FontWeight.w600)),
            ]),
          ]),
        ),
      );
}

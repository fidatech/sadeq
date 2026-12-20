import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';

import '../data/models.dart';
import '../data/repo.dart';
import '../data/session.dart';
import '../data/sync.dart';
import '../l10n.dart';
import '../theme.dart';
import '../widgets/common.dart';
import '../widgets/loader.dart';
import '../widgets/forms.dart';
import 'account_form_screen.dart';
import 'accounts_screen.dart' show confirmAccountDelete, deleteAccountApproved;
import 'transaction_form_screen.dart';
import 'transaction_sheet.dart';

class _Data {
  _Data(this.account, this.totals, this.txns, this.currencies);
  final Account? account;
  final List<Totals> totals;
  final List<Txn> txns;
  final List<Currency> currencies;
}

/// One account: its balance in each currency and its statement.
class AccountDetailScreen extends StatefulWidget {
  const AccountDetailScreen({super.key, required this.accountKey});
  final String accountKey;

  @override
  State<AccountDetailScreen> createState() => _AccountDetailScreenState();
}

class _AccountDetailScreenState extends State<AccountDetailScreen> {
  int? _currency;
  late String _key = widget.accountKey;

  @override
  Widget build(BuildContext context) {
    final repo = context.read<Repo>();
    final session = context.watch<Session>();
    final canAdd = session.can('create transactions');
    return Loader<_Data>(
      deps: [_currency, _key],
      load: () async {
        var account = await repo.account(_key);
        // an account made on the phone got its server id while this screen was open
        if (account == null && _key.startsWith('uuid:')) {
          final rows = await repo.db.query('accounts', columns: ['key'], where: 'uuid = ?', whereArgs: [_key.substring(5)]);
          if (rows.isNotEmpty) {
            _key = '${rows.first['key']}';
            account = await repo.account(_key);
          }
        }
        return _Data(account, await repo.totals(accountKey: _key), await repo.transactions(accountKey: _key, currencyId: _currency, limit: 1000),
            await repo.currencies());
      },
      builder: (context, d) {
        final a = d.account;
        if (a == null) {
          return Scaffold(appBar: AppBar(), body: EmptyState(icon: Icons.person_off_outlined, text: t(context, 'no_data')));
        }
        return Scaffold(
          appBar: AppBar(title: Text(a.name, overflow: TextOverflow.ellipsis), actions: [
            const SyncChip(),
            if (session.can('update customers') || session.can('delete customers'))
              PopupMenuButton<String>(
                tooltip: t(context, 'actions'),
                onSelected: (v) async {
                  if (v == 'edit') {
                    await Navigator.push(context, MaterialPageRoute(builder: (_) => AccountFormScreen(account: a)));
                    if (context.mounted) setState(() {});
                  } else if (v == 'delete' && await confirmAccountDelete(context, a) && context.mounted) {
                    await saveAndSend(context, () => deleteAccountApproved(context, a));
                  }
                },
                itemBuilder: (c) => [
                  if (session.can('update customers'))
                    PopupMenuItem(value: 'edit', child: ListTile(leading: const Icon(Icons.edit_outlined), title: Text(t(c, 'edit')))),
                  if (session.can('delete customers') && !a.isProtected)
                    PopupMenuItem(value: 'delete', child: ListTile(leading: const Icon(Icons.delete_outline, color: AppColors.debit), title: Text(t(c, 'delete')))),
                ],
              ),
          ]),
          bottomNavigationBar: canAdd
              ? SafeArea(
                  child: Padding(
                    padding: const EdgeInsets.fromLTRB(16, 8, 16, 10),
                    child: Row(children: [
                      Expanded(child: _actionButton(context, a, 'credit', AppColors.credit, Icons.south_west)),
                      const SizedBox(width: 10),
                      Expanded(child: _actionButton(context, a, 'debit', AppColors.debit, Icons.north_east)),
                    ]),
                  ),
                )
              : null,
          body: RefreshIndicator(
            onRefresh: () => context.read<SyncService>().syncNow(),
            child: ListView(
              padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
              children: [
                _Header(account: a),
                if (d.totals.isNotEmpty) ...[
                  SectionTitle(t(context, 'balance')),
                  for (final total in d.totals) Padding(padding: const EdgeInsets.only(bottom: 10), child: TotalsCard(totals: total)),
                ],
                SectionTitle(t(context, 'statement')),
                if (d.currencies.length > 1)
                  SingleChildScrollView(scrollDirection: Axis.horizontal, child: Row(children: [
                      Padding(
                        padding: const EdgeInsetsDirectional.only(end: 8),
                        child: ChoiceChip(label: Text(t(context, 'all')), selected: _currency == null, onSelected: (_) => setState(() => _currency = null)),
                      ),
                      for (final c in d.currencies)
                        Padding(
                          padding: const EdgeInsetsDirectional.only(end: 8),
                          child: ChoiceChip(label: Text(c.code), selected: _currency == c.id, onSelected: (_) => setState(() => _currency = c.id)),
                        ),
                    ]),
                  ),
                const SizedBox(height: 8),
                Panel(
                  child: d.txns.isEmpty
                      ? EmptyState(icon: Icons.receipt_long_outlined, text: t(context, 'no_data'))
                      : Column(children: [
                          for (final (rowIndex, x) in d.txns.indexed) ...[
                            Numbered(no: rowIndex + 1, child: TxnTile(txn: x, showAccount: false, onTap: () => showTransaction(context, x.key), menu: txnMenu(context, x))),
                            if (x != d.txns.last) const Divider(indent: 66),
                          ],
                        ]),
                ),
              ],
            ),
          ),
        );
      },
    );
  }

  Widget _actionButton(BuildContext context, Account a, String type, Color color, IconData icon) => FilledButton.icon(
        style: FilledButton.styleFrom(backgroundColor: color),
        icon: Icon(icon, size: 18),
        label: Text(t(context, type)),
        onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => TransactionFormScreen(initialType: type, accountKey: a.key))),
      );
}

class _Header extends StatelessWidget {
  const _Header({required this.account});
  final Account account;

  @override
  Widget build(BuildContext context) {
    final details = <(IconData, String)>[
      if ((account.contact ?? '').isNotEmpty) (Icons.phone_outlined, account.contact!),
      if ((account.company ?? '').isNotEmpty) (Icons.business_outlined, account.company!),
      if ((account.address ?? '').isNotEmpty) (Icons.place_outlined, account.address!),
    ];
    return Panel(
      padding: const EdgeInsets.all(16),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Row(children: [
          AccountAvatar(initials: account.initials, color: account.profileBg, size: 54),
          const SizedBox(width: 14),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(account.name, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800, color: AppColors.heading)),
              const SizedBox(height: 4),
              Wrap(spacing: 6, runSpacing: 4, children: [
                if (account.code.isNotEmpty) _tag(account.code, AppColors.primarySoft, AppColors.primary),
                if (account.subCategory != null) _tag(account.subCategory!, const Color(0xFFF1F3F7), AppColors.text),
                if (account.pending) _tag(t(context, 'pending_account'), AppColors.warningSoft, AppColors.warning),
              ]),
            ]),
          ),
        ]),
        if (details.isNotEmpty) ...[
          const SizedBox(height: 12),
          const Divider(),
          const SizedBox(height: 6),
          for (final (icon, text) in details)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 4),
              child: InkWell(
                onLongPress: () {
                  Clipboard.setData(ClipboardData(text: text));
                  toast(context, text);
                },
                child: Row(children: [
                  Icon(icon, size: 18, color: AppColors.muted),
                  const SizedBox(width: 10),
                  Expanded(child: Text(text, textDirection: icon == Icons.phone_outlined ? TextDirection.ltr : null, textAlign: TextAlign.start)),
                ]),
              ),
            ),
        ],
      ]),
    );
  }

  Widget _tag(String text, Color bg, Color fg) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
        decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(8)),
        child: Text(text, style: TextStyle(fontSize: 12.5, color: fg, fontWeight: FontWeight.w600)),
      );
}

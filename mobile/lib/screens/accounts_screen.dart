import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../data/models.dart';
import '../data/repo.dart';
import '../data/session.dart';
import '../data/sync.dart';
import '../l10n.dart';
import '../theme.dart';
import '../widgets/common.dart';
import '../widgets/forms.dart';
import '../widgets/loader.dart';
import 'account_detail_screen.dart';
import 'account_form_screen.dart';

class _Data {
  _Data(this.accounts, this.balances, this.categories);
  final List<Account> accounts;
  final Map<String, Map<String, Totals>> balances;
  final List<NamedItem> categories;
}

class AccountsScreen extends StatefulWidget {
  const AccountsScreen({super.key});

  @override
  State<AccountsScreen> createState() => _AccountsScreenState();
}

class _AccountsScreenState extends State<AccountsScreen> {
  final _search = TextEditingController();
  String _query = '';
  int? _category;

  @override
  void dispose() {
    _search.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final repo = context.read<Repo>();
    final canCreate = context.watch<Session>().can('create customers');
    return Scaffold(
      appBar: AppBar(title: Text(t(context, 'accounts')), actions: const [SyncChip()]),
      floatingActionButton: canCreate
          ? FloatingActionButton(
              heroTag: 'accounts-fab',
              tooltip: t(context, 'create_account'),
              onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const AccountFormScreen())),
              child: const Icon(Icons.person_add_alt),
            )
          : null,
      body: Column(children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 4, 16, 8),
          child: TextField(
            controller: _search,
            onChanged: (v) => setState(() => _query = v),
            decoration: InputDecoration(
              hintText: t(context, 'search'),
              prefixIcon: const Icon(Icons.search),
              suffixIcon: _query.isEmpty
                  ? null
                  : IconButton(
                      tooltip: t(context, 'clear'),
                      icon: const Icon(Icons.close),
                      onPressed: () {
                        _search.clear();
                        setState(() => _query = '');
                      }),
            ),
          ),
        ),
        Expanded(
          child: RefreshIndicator(
            onRefresh: () => context.read<SyncService>().syncNow(),
            child: Loader<_Data>(
              deps: [_query, _category],
              load: () async => _Data(await repo.accounts(query: _query, categoryId: _category), await repo.balancesByAccount(), await repo.accountCategories()),
              builder: (context, d) => ListView(
                padding: const EdgeInsets.fromLTRB(16, 0, 16, 96),
                children: [
                  SingleChildScrollView(scrollDirection: Axis.horizontal, child: Row(children: [
                      Padding(
                        padding: const EdgeInsetsDirectional.only(end: 8),
                        child: ChoiceChip(label: Text(t(context, 'all')), selected: _category == null, onSelected: (_) => setState(() => _category = null)),
                      ),
                      for (final c in d.categories)
                        Padding(
                          padding: const EdgeInsetsDirectional.only(end: 8),
                          child: ChoiceChip(label: Text(c.name), selected: _category == c.id, onSelected: (_) => setState(() => _category = c.id)),
                        ),
                    ]),
                  ),
                  const SizedBox(height: 8),
                  if (d.accounts.isEmpty)
                    EmptyState(icon: Icons.people_alt_outlined, text: t(context, _query.isEmpty ? 'no_data' : 'no_results'))
                  else
                    Panel(
                      child: Column(children: [
                        for (final (rowIndex, a) in d.accounts.indexed) ...[
                          Numbered(no: rowIndex + 1, child: _AccountTile(account: a, balances: d.balances[a.key])),
                          if (a != d.accounts.last) const Divider(indent: 70),
                        ],
                      ]),
                    ),
                ],
              ),
            ),
          ),
        ),
      ]),
    );
  }
}

class _AccountTile extends StatelessWidget {
  const _AccountTile({required this.account, this.balances});
  final Account account;
  final Map<String, Totals>? balances;

  @override
  Widget build(BuildContext context) {
    final list = balances?.values.where((b) => b.balance.abs() >= 0.005).toList() ?? [];
    final session = context.watch<Session>();
    return InkWell(
      onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => AccountDetailScreen(accountKey: account.key))),
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
        child: Row(children: [
          AccountAvatar(initials: account.initials, color: account.profileBg),
          const SizedBox(width: 12),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              TitleText(account.name, pending: account.pending, style: const TextStyle(fontWeight: FontWeight.w700, color: AppColors.heading)),
              const SizedBox(height: 2),
              Row(children: [
                if (account.code.isNotEmpty) Flexible(child: Num(account.code, style: const TextStyle(fontSize: 12.5, color: AppColors.muted))),
                if (account.code.isNotEmpty && account.subCategory != null) const Text('  ·  ', style: TextStyle(fontSize: 12.5, color: AppColors.muted)),
                if (account.subCategory != null) Flexible(child: Text(account.subCategory!, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12.5, color: AppColors.muted))),
              ]),
            ]),
          ),
          const SizedBox(width: 8),
          Column(crossAxisAlignment: CrossAxisAlignment.end, children: [
            if (list.isEmpty) const Num('0', style: TextStyle(color: AppColors.muted, fontWeight: FontWeight.w600)),
            for (final b in list.take(2))
              Num(money(b.balance, b.currencyCode), style: TextStyle(fontSize: 13, fontWeight: FontWeight.w700, color: b.balance < 0 ? AppColors.debit : AppColors.credit)),
          ]),
          RowMenu(
            onEdit: session.can('update customers') ? () => Navigator.push(context, MaterialPageRoute(builder: (_) => AccountFormScreen(account: account))) : null,
            onDelete: session.can('delete customers') && !account.isProtected ? () => deleteAccountApproved(context, account) : null,
            confirmDelete: () => confirmAccountDelete(context, account),
          ),
        ]),
      ),
    );
  }
}

/// Deleting an account asks first; when it has transactions, an admin must approve deleting them too.
Future<bool> confirmAccountDelete(BuildContext context, Account a) async {
  if (!await confirm(context, t(context, 'delete_account_confirm')) || !context.mounted) return false;
  final n = await context.read<Repo>().accountTxnCount(a.key);
  if (n == 0 || !context.mounted) return n == 0;
  return confirm(context, t(context, 'delete_account_approval', {'n': n}), action: t(context, 'approve_delete'));
}

/// The delete itself, approved when the account has transactions (asked in [confirmAccountDelete]).
Future<String> deleteAccountApproved(BuildContext context, Account a) async {
  final repo = context.read<Repo>();
  return repo.deleteAccount(a, approveTransactions: await repo.accountTxnCount(a.key) > 0);
}

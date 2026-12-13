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
import 'transaction_form_screen.dart';

/// The details of one transaction, with Edit and Delete for the ones entered by hand.
Future<void> showTransaction(BuildContext context, String key) async {
  final txn = await context.read<Repo>().transaction(key);
  if (txn == null || !context.mounted) return;
  await showModalBottomSheet(
    context: context,
    useSafeArea: true,
    showDragHandle: true,
    backgroundColor: Colors.white,
    isScrollControlled: true,
    builder: (_) => _TransactionSheet(txn: txn),
  );
}

class _TransactionSheet extends StatelessWidget {
  const _TransactionSheet({required this.txn});
  final Txn txn;

  @override
  Widget build(BuildContext context) {
    final session = context.watch<Session>();
    final color = txn.isCredit ? AppColors.credit : AppColors.debit;
    final canEdit = txn.editable && session.can('update transactions');
    final canDelete = txn.editable && session.can('delete transactions');
    return Padding(
      padding: const EdgeInsets.fromLTRB(20, 0, 20, 20),
      child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        Center(
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
            decoration: BoxDecoration(color: color.withValues(alpha: .1), borderRadius: BorderRadius.circular(20)),
            child: Text(t(context, txn.type), style: TextStyle(color: color, fontWeight: FontWeight.w700)),
          ),
        ),
        const SizedBox(height: 10),
        Center(child: Num(money(txn.amount, txn.currencyCode), style: TextStyle(fontSize: 30, fontWeight: FontWeight.w800, color: color))),
        if (txn.pending)
          Center(
            child: Padding(
              padding: const EdgeInsets.only(top: 6),
              child: Row(mainAxisSize: MainAxisSize.min, children: [
                const PendingBadge(),
                const SizedBox(width: 6),
                Text(t(context, 'not_sent'), style: const TextStyle(color: AppColors.warning, fontSize: 12.5)),
              ]),
            ),
          ),
        const SizedBox(height: 16),
        Panel(
          child: Column(children: [
            _row(context, Icons.person_outline, t(context, 'account'), Text(txn.accountName, style: const TextStyle(fontWeight: FontWeight.w600))),
            const Divider(),
            _row(context, Icons.schedule, t(context, 'date'), Num(dateTime(txn.createdAt))),
            if ((txn.note ?? '').isNotEmpty) ...[
              const Divider(),
              _row(context, Icons.notes, t(context, 'note'), Text(txn.note!)),
            ],
            if (txn.isCash) ...[
              const Divider(),
              _row(context, Icons.payments_outlined, t(context, 'cash'), const Icon(Icons.check, color: AppColors.credit, size: 18)),
            ],
          ]),
        ),
        if (!txn.editable)
          Padding(
            padding: const EdgeInsets.only(top: 12),
            child: Text(t(context, 'linked_transaction'), style: const TextStyle(color: AppColors.muted, fontSize: 12.5)),
          ),
        if (canEdit || canDelete) ...[
          const SizedBox(height: 16),
          Row(children: [
            if (canDelete)
              Expanded(
                child: OutlinedButton.icon(
                  style: OutlinedButton.styleFrom(foregroundColor: AppColors.debit),
                  icon: const Icon(Icons.delete_outline),
                  label: Text(t(context, 'delete')),
                  onPressed: () => _delete(context),
                ),
              ),
            if (canDelete && canEdit) const SizedBox(width: 10),
            if (canEdit)
              Expanded(
                child: FilledButton.icon(
                  style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(46)),
                  icon: const Icon(Icons.edit_outlined),
                  label: Text(t(context, 'edit')),
                  onPressed: () {
                    Navigator.pop(context);
                    Navigator.push(context, MaterialPageRoute(builder: (_) => TransactionFormScreen(editing: txn)));
                  },
                ),
              ),
          ]),
        ],
      ]),
    );
  }

  Widget _row(BuildContext context, IconData icon, String label, Widget value) => Padding(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
        child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: [
          Icon(icon, size: 18, color: AppColors.muted),
          const SizedBox(width: 10),
          SizedBox(width: 90, child: Text(label, style: const TextStyle(color: AppColors.muted))),
          Expanded(child: Align(alignment: AlignmentDirectional.centerEnd, child: value)),
        ]),
      );

  Future<void> _delete(BuildContext context) async {
    final ok = await showDialog<bool>(
      context: context,
      builder: (c) => AlertDialog(
        content: Text(t(c, 'delete_confirm')),
        actions: [
          TextButton(onPressed: () => Navigator.pop(c, false), child: Text(t(c, 'cancel'))),
          FilledButton(style: FilledButton.styleFrom(backgroundColor: AppColors.debit, minimumSize: const Size(90, 42)), onPressed: () => Navigator.pop(c, true), child: Text(t(c, 'delete'))),
        ],
      ),
    );
    if (ok != true || !context.mounted) return;
    final repo = context.read<Repo>();
    final sync = context.read<SyncService>();
    final messenger = ScaffoldMessenger.of(context);
    final lang = Localizations.localeOf(context).languageCode;
    Navigator.pop(context);
    await repo.deleteTransaction(txn);
    final sent = await sync.sendSoon(txn.key);
    messenger.showSnackBar(SnackBar(content: Text(tr(lang, sent ? 'saved_online' : 'saved_offline'))));
  }
}

/// The ⋮ Edit / Delete button of a transaction row, when the user may change it.
Widget txnMenu(BuildContext context, Txn txn) {
  final session = context.watch<Session>();
  final canEdit = txn.editable && session.can('update transactions');
  final canDelete = txn.editable && session.can('delete transactions');
  return RowMenu(
    onEdit: canEdit ? () => Navigator.push(context, MaterialPageRoute(builder: (_) => TransactionFormScreen(editing: txn))) : null,
    onDelete: canDelete
        ? () async {
            await context.read<Repo>().deleteTransaction(txn);
            return txn.key;
          }
        : null,
    deleteQuestion: t(context, 'delete_confirm'),
  );
}

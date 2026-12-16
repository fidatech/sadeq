import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../data/models.dart';
import '../data/repo.dart';
import '../data/sync.dart';
import '../l10n.dart';
import '../theme.dart';
import '../widgets/common.dart';

/// The changes waiting for internet, and the ones the server refused (with its reason).
class SyncScreen extends StatefulWidget {
  const SyncScreen({super.key});

  @override
  State<SyncScreen> createState() => _SyncScreenState();
}

class _SyncScreenState extends State<SyncScreen> {
  List<OutboxItem> _items = [];

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    final items = await context.read<Repo>().outbox();
    if (mounted) setState(() => _items = items);
  }

  @override
  Widget build(BuildContext context) {
    final sync = context.watch<SyncService>();
    // reload when a sync finished
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted && !sync.syncing && _items.length != sync.pending + sync.rejected) _load();
    });
    return Scaffold(
      appBar: AppBar(title: Text(t(context, 'sync')), actions: const [SyncChip()]),
      body: RefreshIndicator(
        onRefresh: () async {
          await sync.syncNow();
          await _load();
        },
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Panel(
              padding: const EdgeInsets.all(16),
              child: Row(children: [
                Icon(sync.net == NetState.offline ? Icons.cloud_off_outlined : Icons.cloud_done_outlined,
                    size: 32, color: sync.net == NetState.offline ? AppColors.muted : AppColors.credit),
                const SizedBox(width: 14),
                Expanded(
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    Text(t(context, sync.syncing ? 'syncing' : sync.net == NetState.offline ? 'offline' : (sync.pending == 0 ? 'synced' : 'online')),
                        style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
                    Wrap(children: [
                      Text('${t(context, 'last_sync')}: ', style: const TextStyle(color: AppColors.muted, fontSize: 12.5)),
                      sync.lastSync == null
                          ? Text(t(context, 'never'), style: const TextStyle(color: AppColors.muted, fontSize: 12.5))
                          : Num(dateTime(sync.lastSync!), style: const TextStyle(color: AppColors.muted, fontSize: 12.5)),
                    ]),
                    if (sync.lastError != null) Text(sync.lastError!, style: const TextStyle(color: AppColors.debit, fontSize: 12.5)),
                  ]),
                ),
              ]),
            ),
            const SizedBox(height: 12),
            FilledButton.icon(
              onPressed: sync.syncing
                  ? null
                  : () async {
                      await sync.syncNow();
                      await _load();
                    },
              icon: const Icon(Icons.sync),
              label: Text(t(context, 'sync_now')),
            ),
            if (_items.any((i) => i.state == 'rejected')) ...[
              const SizedBox(height: 10),
              OutlinedButton.icon(
                onPressed: sync.syncing
                    ? null
                    : () async {
                        await context.read<Repo>().retryAll();
                        await sync.touch();
                        await _load();
                        await sync.syncNow(full: true);
                        await _load();
                      },
                icon: const Icon(Icons.replay),
                label: Text(t(context, 'retry_all')),
              ),
            ],
            if (_items.isEmpty)
              EmptyState(icon: Icons.cloud_done_outlined, text: t(context, 'synced'))
            else ...[
              SectionTitle(t(context, 'pending_changes')),
              Panel(
                child: Column(children: [
                  for (final item in _items) ...[
                    _OutboxTile(item: item, onChanged: () async {
                      await sync.touch();
                      await _load();
                      if (item.state == 'rejected') unawaitedSync(sync);
                    }),
                    if (item != _items.last) const Divider(indent: 16, endIndent: 16),
                  ],
                ]),
              ),
            ],
          ],
        ),
      ),
    );
  }

  void unawaitedSync(SyncService sync) => sync.syncNow(full: true);
}

class _OutboxTile extends StatelessWidget {
  const _OutboxTile({required this.item, required this.onChanged});
  final OutboxItem item;
  final Future<void> Function() onChanged;

  IconData get _icon => switch (item.type) {
        'account.create' => Icons.person_add_alt,
        'expense.create' => Icons.receipt_long,
        'transaction.delete' => Icons.delete_outline,
        'transaction.update' => Icons.edit_outlined,
        _ => Icons.swap_horiz,
      };

  String _label(BuildContext context) => switch (item.type) {
        'account.create' => t(context, 'create_account'),
        'expense.create' => t(context, 'add_expense'),
        'transaction.delete' => t(context, 'delete'),
        'transaction.update' => t(context, 'edit_transaction'),
        _ => t(context, 'new_transaction'),
      };

  @override
  Widget build(BuildContext context) {
    final rejected = item.state == 'rejected';
    final repo = context.read<Repo>();
    return Padding(
      padding: const EdgeInsets.all(14),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
        Row(children: [
          Icon(_icon, color: rejected ? AppColors.debit : AppColors.warning),
          const SizedBox(width: 10),
          Expanded(
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
              Text(_label(context), style: const TextStyle(fontWeight: FontWeight.w700)),
              if (item.summary.isNotEmpty) Text(item.summary, style: const TextStyle(fontSize: 12.5, color: AppColors.text)),
              Num(dateTime(item.createdAt), style: const TextStyle(fontSize: 12.5, color: AppColors.muted)),
            ]),
          ),
          Text(t(context, rejected ? 'rejected' : 'not_sent'), style: TextStyle(fontSize: 12.5, color: rejected ? AppColors.debit : AppColors.warning, fontWeight: FontWeight.w600)),
        ]),
        if (rejected) ...[
          if ((item.message ?? '').isNotEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 8),
              child: Container(
                width: double.infinity,
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(color: AppColors.debitSoft, borderRadius: BorderRadius.circular(10)),
                child: Text(refusalText(context, item.message), style: const TextStyle(color: AppColors.debit, fontSize: 12.5)),
              ),
            ),
          const SizedBox(height: 8),
          Row(children: [
            Expanded(
              child: OutlinedButton(
                onPressed: () async {
                  await repo.discard(item);
                  await onChanged();
                },
                child: Text(t(context, 'discard')),
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: FilledButton(
                style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(46)),
                onPressed: () async {
                  await repo.retry(item);
                  await onChanged();
                },
                child: Text(t(context, 'retry')),
              ),
            ),
          ]),
        ],
      ]),
    );
  }
}

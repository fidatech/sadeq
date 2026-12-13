import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../data/session.dart';
import '../data/settings.dart';
import '../data/sync.dart';
import '../data/updater.dart';
import '../l10n.dart';
import '../theme.dart';
import '../widgets/common.dart';
import '../widgets/update_dialog.dart';
import 'expenses_screen.dart';
import 'reports/reports_screen.dart';
import 'staff/attendance_screen.dart';
import 'staff/employees_screen.dart';
import 'staff/payroll_screen.dart';
import 'stock/materials_screen.dart';
import 'stock/purchases_screen.dart';
import 'sync_screen.dart';


class MoreScreen extends StatelessWidget {
  const MoreScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final session = context.watch<Session>();
    final settings = context.watch<AppSettings>();
    final sync = context.watch<SyncService>();
    return Scaffold(
      appBar: AppBar(title: Text(t(context, 'more')), actions: const [SyncChip()]),
      body: RefreshIndicator(
        onRefresh: session.refreshProfile,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 4, 16, 24),
          children: [
            Panel(
              padding: const EdgeInsets.all(16),
              child: Row(children: [
                AccountAvatar(initials: session.name.isEmpty ? '?' : session.name.substring(0, 1).toUpperCase(), size: 52),
                const SizedBox(width: 14),
                Expanded(
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [
                    Text(session.name, style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: AppColors.heading)),
                    Num('@${session.username}', style: const TextStyle(color: AppColors.muted)),
                    const SizedBox(height: 4),
                    Text('${session.company['name'] ?? ''}', style: const TextStyle(fontSize: 12.5, color: AppColors.text)),
                  ]),
                ),
              ]),
            ),
            SectionTitle(t(context, 'more')),
            Panel(
              child: Column(children: [
                _item(context, Icons.account_balance_wallet_outlined, AppColors.warning, 'expenses', const ExpensesScreen()),
                _item(context, Icons.inventory_2_outlined, AppColors.primary, 'products', const MaterialsScreen()),
                _item(context, Icons.shopping_cart_outlined, AppColors.primaryDeep, 'material_purchases', const PurchasesScreen()),
                _item(context, Icons.badge_outlined, AppColors.text, 'employees', const EmployeesScreen()),
                _item(context, Icons.fact_check_outlined, AppColors.credit, 'attendance', const AttendanceScreen()),
                _item(context, Icons.payments_outlined, AppColors.credit, 'payroll', const PayrollScreen()),
                _item(context, Icons.query_stats, AppColors.debit, 'reports', const ReportsScreen(), last: true),
              ]),
            ),
            SectionTitle(t(context, 'sync')),
            Panel(
              child: Column(children: [
                ListTile(
                  leading: Icon(sync.net == NetState.offline ? Icons.cloud_off_outlined : Icons.cloud_done_outlined,
                      color: sync.net == NetState.offline ? AppColors.muted : AppColors.credit),
                  title: Text(t(context, sync.net == NetState.offline ? 'offline' : 'online')),
                  subtitle: Wrap(children: [
                    Text('${t(context, 'last_sync')}: '),
                    sync.lastSync == null ? Text(t(context, 'never')) : Num(dateTime(sync.lastSync!)),
                  ]),
                  trailing: sync.syncing
                      ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2.4))
                      : IconButton(icon: const Icon(Icons.sync), tooltip: t(context, 'sync_now'), onPressed: () => sync.syncNow()),
                ),
                const Divider(indent: 16, endIndent: 16),
                ListTile(
                  leading: const Icon(Icons.cloud_upload_outlined),
                  title: Text(t(context, 'pending_changes')),
                  trailing: Row(mainAxisSize: MainAxisSize.min, children: [
                    if (sync.pending + sync.rejected > 0) _count(sync.pending + sync.rejected, sync.rejected > 0),
                    const Icon(Icons.chevron_right),
                  ]),
                  onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const SyncScreen())),
                ),
              ]),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(6, 10, 6, 0),
              child: Text(t(context, 'made_offline_note'), style: const TextStyle(fontSize: 12.5, color: AppColors.muted)),
            ),
            SectionTitle(t(context, 'language')),
            Panel(
              child: Column(children: [
                for (final entry in supportedLanguages.entries) ...[
                  ListTile(
                    title: Text(entry.value),
                    trailing: settings.language == entry.key ? const Icon(Icons.check_circle, color: AppColors.primary) : null,
                    onTap: () => settings.setLanguage(entry.key),
                  ),
                  if (entry.key != supportedLanguages.keys.last) const Divider(indent: 16, endIndent: 16),
                ],
              ]),
            ),
            const SizedBox(height: 12),
            Panel(
              child: Builder(builder: (context) {
                final u = context.watch<Updater>();
                final rel = u.available;
                return ListTile(
                  leading: Icon(Icons.system_update_outlined, color: rel != null ? AppColors.primary : AppColors.muted),
                  title: Text(rel != null ? '${t(context, 'update_available')}: ${rel.version}' : t(context, 'check_updates'),
                      style: TextStyle(color: rel != null ? AppColors.primary : null)),
                  subtitle: Text('${t(context, 'version')} $appVersion'),
                  onTap: () async {
                    final messenger = ScaffoldMessenger.of(context);
                    final lang = settings.language;
                    final found = await u.check(force: true);
                    if (!context.mounted) return;
                    if (found != null) {
                      await showUpdateDialog(context);
                    } else {
                      messenger.showSnackBar(SnackBar(content: Text(tr(lang, 'up_to_date'))));
                    }
                  },
                );
              }),
            ),
            const SizedBox(height: 20),
            OutlinedButton.icon(
              style: OutlinedButton.styleFrom(foregroundColor: AppColors.debit),
              icon: const Icon(Icons.logout),
              label: Text(t(context, 'sign_out')),
              onPressed: () => _signOut(context),
            ),
            const SizedBox(height: 16),
            Center(child: Text('${t(context, 'version')} $appVersion · Fida Technologies', style: const TextStyle(fontSize: 12.5, color: AppColors.muted))),
          ],
        ),
      ),
    );
  }

  Widget _item(BuildContext context, IconData icon, Color color, String key, Widget page, {bool last = false}) => Column(children: [
        ListTile(
          leading: Container(
            width: 38,
            height: 38,
            decoration: BoxDecoration(color: color.withValues(alpha: .12), borderRadius: BorderRadius.circular(10)),
            child: Icon(icon, color: color, size: 20),
          ),
          title: Text(t(context, key), style: const TextStyle(fontWeight: FontWeight.w600)),
          trailing: const Icon(Icons.chevron_right),
          onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => page)),
        ),
        if (!last) const Divider(indent: 66),
      ]);

  Widget _count(int n, bool error) => Container(
        margin: const EdgeInsetsDirectional.only(end: 6),
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
        decoration: BoxDecoration(color: error ? AppColors.debitSoft : AppColors.warningSoft, borderRadius: BorderRadius.circular(10)),
        child: Text('$n', style: TextStyle(color: error ? AppColors.debit : AppColors.warning, fontWeight: FontWeight.w700)),
      );

  Future<void> _signOut(BuildContext context) async {
    final sync = context.read<SyncService>();
    final waiting = sync.pending + sync.rejected > 0;
    final ok = await showDialog<bool>(
      context: context,
      builder: (c) => AlertDialog(
        content: Text(t(c, waiting ? 'sign_out_pending' : 'sign_out_confirm')),
        actions: [
          TextButton(onPressed: () => Navigator.pop(c, false), child: Text(t(c, 'cancel'))),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: AppColors.debit, minimumSize: const Size(90, 42)),
            onPressed: () => Navigator.pop(c, true),
            child: Text(t(c, 'sign_out')),
          ),
        ],
      ),
    );
    if (ok == true && context.mounted) await context.read<Session>().signOut();
  }
}

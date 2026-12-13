import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../data/updater.dart';
import '../l10n.dart';
import '../theme.dart';
import 'common.dart';

/// "A new version is ready": downloads it in the app and opens Android's installer.
Future<void> showUpdateDialog(BuildContext context) => showDialog<void>(
      context: context,
      barrierDismissible: false,
      builder: (_) => ChangeNotifierProvider.value(value: context.read<Updater>(), child: const _UpdateDialog()),
    );

class _UpdateDialog extends StatelessWidget {
  const _UpdateDialog();

  @override
  Widget build(BuildContext context) {
    final u = context.watch<Updater>();
    final rel = u.available;
    return AlertDialog(
      icon: const Icon(Icons.system_update_outlined, color: AppColors.primary, size: 36),
      title: Text(t(context, 'update_available')),
      content: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
        Text(t(context, 'update_text'), style: const TextStyle(height: 1.6)),
        const SizedBox(height: 8),
        Num('$appVersion  →  ${rel?.version ?? ''}', style: const TextStyle(color: AppColors.muted, fontWeight: FontWeight.w600)),
        if (u.downloading) ...[
          const SizedBox(height: 16),
          LinearProgressIndicator(value: u.progress == 0 ? null : u.progress, minHeight: 6, borderRadius: BorderRadius.circular(6)),
          const SizedBox(height: 6),
          Num('${((u.progress ?? 0) * 100).round()}%', style: const TextStyle(color: AppColors.muted)),
        ],
        if (u.error != null) ...[
          const SizedBox(height: 12),
          Text(t(context, 'update_failed'), style: const TextStyle(color: AppColors.debit)),
        ],
      ]),
      actions: [
        TextButton(onPressed: u.downloading ? null : () => Navigator.pop(context), child: Text(t(context, 'later'))),
        FilledButton.icon(
          style: FilledButton.styleFrom(minimumSize: const Size(110, 46)),
          onPressed: u.downloading ? null : () => u.install(),
          icon: const Icon(Icons.download_outlined),
          label: Text(t(context, 'update_now')),
        ),
      ],
    );
  }
}

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';

import '../data/models.dart';
import '../data/sync.dart';
import '../l10n.dart';
import '../theme.dart';
import 'account_picker.dart';
import 'common.dart';
import 'shamsi_picker.dart';

/// A form page with a Save button at the bottom.
class FormPage extends StatelessWidget {
  const FormPage({super.key, required this.title, required this.formKey, required this.children, required this.onSave, this.busy = false, this.saveLabel, this.actions});

  final String title;
  final GlobalKey<FormState> formKey;
  final List<Widget> children;
  final VoidCallback onSave;
  final bool busy;
  final String? saveLabel;
  final List<Widget>? actions;

  @override
  Widget build(BuildContext context) => Scaffold(
        appBar: AppBar(title: Text(title), actions: actions),
        body: Form(
          key: formKey,
          child: ListView(padding: const EdgeInsets.fromLTRB(16, 8, 16, 24), children: [
            for (final c in children) Padding(padding: const EdgeInsets.only(bottom: 14), child: c),
            const SizedBox(height: 6),
            FilledButton(
              onPressed: busy ? null : onSave,
              child: busy ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2.4, color: Colors.white)) : Text(saveLabel ?? t(context, 'save')),
            ),
          ]),
        ),
      );
}

/// Save a change, try to send it, tell the person what happened (with the server's reason if refused),
/// and close the page when it was accepted or is waiting for internet.
Future<bool> saveAndSend(BuildContext context, Future<String> Function() save, {bool pop = true}) async {
  final sync = context.read<SyncService>();
  final messenger = ScaffoldMessenger.of(context);
  final navigator = Navigator.of(context);
  final lang = Localizations.localeOf(context).languageCode;
  final key = await save();
  await sync.sendSoon(key);
  final outcome = await sync.outcome(key);
  if (outcome != null && outcome.isNotEmpty) {
    // refused by the website's rules: stay on the form so it can be corrected
    messenger
      ..hideCurrentSnackBar()
      ..showSnackBar(SnackBar(backgroundColor: AppColors.debit, duration: const Duration(seconds: 6), content: Text('${tr(lang, 'rejected')}: $outcome')));
    await sync.touch();
    return false;
  }
  messenger
    ..hideCurrentSnackBar()
    ..showSnackBar(SnackBar(
      backgroundColor: outcome == null ? AppColors.heading : AppColors.warning,
      content: Text(tr(lang, outcome == null ? 'saved_online' : 'saved_offline')),
    ));
  if (pop && navigator.canPop()) navigator.pop(true);
  return true;
}

Future<bool> confirm(BuildContext context, String text, {String? action, bool danger = true}) async =>
    await showDialog<bool>(
      context: context,
      builder: (c) => AlertDialog(
        content: Text(text),
        actions: [
          TextButton(onPressed: () => Navigator.pop(c, false), child: Text(t(c, 'cancel'))),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: danger ? AppColors.debit : AppColors.primary, minimumSize: const Size(90, 42)),
            onPressed: () => Navigator.pop(c, true),
            child: Text(action ?? t(c, 'delete')),
          ),
        ],
      ),
    ) ==
    true;

class TextIn extends StatelessWidget {
  const TextIn(this.controller, this.label, {super.key, this.icon, this.required = false, this.lines = 1, this.ltr = false, this.keyboard});
  final TextEditingController controller;
  final String label;
  final IconData? icon;
  final bool required;
  final int lines;
  final bool ltr;
  final TextInputType? keyboard;

  @override
  Widget build(BuildContext context) => TextFormField(
        controller: controller,
        minLines: lines,
        maxLines: lines == 1 ? 1 : lines + 2,
        keyboardType: keyboard,
        textDirection: ltr ? TextDirection.ltr : null,
        decoration: InputDecoration(labelText: label, prefixIcon: icon == null ? null : Icon(icon)),
        validator: required ? (v) => (v ?? '').trim().isEmpty ? t(context, 'required') : null : null,
      );
}

class NumIn extends StatelessWidget {
  const NumIn(this.controller, this.label, {super.key, this.min = 0, this.allowZero = true, this.suffix, this.integer = false, this.onChanged});
  final TextEditingController controller;
  final String label;
  final double min;
  final bool allowZero;
  final String? suffix;
  final bool integer;
  final ValueChanged<String>? onChanged;

  static double? parse(String s) => double.tryParse(s.replaceAll(',', '').trim());

  @override
  Widget build(BuildContext context) => TextFormField(
        controller: controller,
        keyboardType: TextInputType.numberWithOptions(decimal: !integer),
        textDirection: TextDirection.ltr,
        inputFormatters: [FilteringTextInputFormatter.allow(RegExp(integer ? r'[0-9]' : r'[0-9.,]'))],
        onChanged: onChanged,
        style: const TextStyle(fontWeight: FontWeight.w700),
        decoration: InputDecoration(labelText: label, suffixText: suffix),
        validator: (v) {
          final n = parse(v ?? '');
          if (n == null || n < min || (!allowZero && n <= 0)) return t(context, 'invalid_amount');
          return null;
        },
      );
}

/// A date chosen with the calendar.
class DateIn extends StatelessWidget {
  const DateIn({super.key, required this.label, required this.value, required this.onChanged, this.optional = false});
  final String label;
  final DateTime? value;
  final ValueChanged<DateTime?> onChanged;
  final bool optional;

  @override
  Widget build(BuildContext context) => InkWell(
        borderRadius: BorderRadius.circular(12),
        onTap: () async {
          final d = await showShamsiDatePicker(context, initial: value ?? DateTime.now());
          if (d != null) onChanged(d);
        },
        child: InputDecorator(
          decoration: InputDecoration(
            labelText: label,
            prefixIcon: const Icon(Icons.event_outlined),
            suffixIcon: optional && value != null ? IconButton(tooltip: t(context, 'clear'), icon: const Icon(Icons.close), onPressed: () => onChanged(null)) : null,
          ),
          isEmpty: value == null,
          child: value == null ? null : Num(shortDate(value!)),
        ),
      );
}

/// One choice from a list, in a dropdown.
class ChoiceIn<T> extends StatelessWidget {
  const ChoiceIn({super.key, required this.label, required this.value, required this.items, required this.onChanged, this.required = true, this.icon});
  final String label;
  final T? value;
  final Map<T, String> items;
  final ValueChanged<T?> onChanged;
  final bool required;
  final IconData? icon;

  @override
  Widget build(BuildContext context) => DropdownButtonFormField<T>(
        value: items.containsKey(value) ? value : null,
        isExpanded: true,
        decoration: InputDecoration(labelText: label, prefixIcon: icon == null ? null : Icon(icon)),
        items: [for (final e in items.entries) DropdownMenuItem(value: e.key, child: Text(e.value, overflow: TextOverflow.ellipsis))],
        onChanged: onChanged,
        validator: required ? (v) => v == null ? t(context, 'required') : null : null,
      );
}

/// An account, chosen from the searchable list (optionally only safes).
class AccountIn extends StatelessWidget {
  const AccountIn({super.key, required this.label, required this.value, required this.onChanged, this.required = true, this.safesOnly = false});
  final String label;
  final Account? value;
  final ValueChanged<Account?> onChanged;
  final bool required;
  final bool safesOnly;

  @override
  Widget build(BuildContext context) => FormField<Account>(
        initialValue: value,
        validator: (_) => required && value == null ? t(context, 'select_account') : null,
        builder: (state) => InkWell(
          borderRadius: BorderRadius.circular(12),
          onTap: () async {
            final a = await pickAccount(context, safesOnly: safesOnly);
            if (a != null) {
              onChanged(a);
              state.didChange(a);
            }
          },
          child: InputDecorator(
            decoration: InputDecoration(
              labelText: label,
              prefixIcon: const Icon(Icons.person_outline),
              suffixIcon: !required && value != null
                  ? IconButton(tooltip: t(context, 'clear'), icon: const Icon(Icons.close), onPressed: () {
                      onChanged(null);
                      state.didChange(null);
                    })
                  : const Icon(Icons.unfold_more),
              errorText: state.errorText,
            ),
            isEmpty: value == null,
            child: value == null ? null : Text(value!.name, overflow: TextOverflow.ellipsis, style: const TextStyle(fontWeight: FontWeight.w600)),
          ),
        ),
      );
}

/// A small coloured label (status, payment status...).
class Tag extends StatelessWidget {
  const Tag(this.text, this.color, {super.key});
  final String text;
  final Color color;

  @override
  Widget build(BuildContext context) => Container(
        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
        decoration: BoxDecoration(color: color.withValues(alpha: .12), borderRadius: BorderRadius.circular(8)),
        child: Text(text, style: TextStyle(color: color, fontSize: 12.5, fontWeight: FontWeight.w700)),
      );
}

/// A row of label and value in a details card.
class InfoRow extends StatelessWidget {
  const InfoRow(this.label, this.value, {super.key, this.color, this.bold = false});
  final String label;
  final String value;
  final Color? color;
  final bool bold;

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
        child: Row(children: [
          Expanded(child: Text(label, style: const TextStyle(color: AppColors.muted))),
          Flexible(child: Num(value, textAlign: TextAlign.end, style: TextStyle(color: color ?? AppColors.heading, fontWeight: bold ? FontWeight.w800 : FontWeight.w600))),
        ]),
      );
}

/// The ⋮ button of a row: Edit and Delete, always visible next to the row.
/// [onDelete] makes the change and gives its outbox key; it is asked for first and sent at once.
class RowMenu extends StatelessWidget {
  const RowMenu({super.key, this.onEdit, this.onDelete, this.deleteQuestion, this.deleteLabel, this.confirmDelete});
  final VoidCallback? onEdit;
  final Future<String> Function()? onDelete;
  final String? deleteQuestion;
  final String? deleteLabel;
  /// Asks before deleting in place of the plain question (e.g. a second, admin approval step).
  final Future<bool> Function()? confirmDelete;

  @override
  Widget build(BuildContext context) {
    if (onEdit == null && onDelete == null) return const SizedBox.shrink();
    return PopupMenuButton<String>(
      tooltip: t(context, 'actions'),
      icon: const Icon(Icons.more_vert, color: AppColors.muted),
      onSelected: (v) async {
        if (v == 'edit') onEdit!();
        if (v == 'delete' && await (confirmDelete?.call() ?? confirm(context, deleteQuestion ?? t(context, 'delete_confirm_any'), action: deleteLabel)) && context.mounted) {
          await saveAndSend(context, onDelete!, pop: false);
        }
      },
      itemBuilder: (c) => [
        if (onEdit != null)
          PopupMenuItem(value: 'edit', child: Row(children: [const Icon(Icons.edit_outlined, size: 20), const SizedBox(width: 12), Text(t(c, 'edit'))])),
        if (onDelete != null)
          PopupMenuItem(
            value: 'delete',
            child: Row(children: [
              const Icon(Icons.delete_outline, size: 20, color: AppColors.debit),
              const SizedBox(width: 12),
              Text(deleteLabel ?? t(c, 'delete'), style: const TextStyle(color: AppColors.debit)),
            ]),
          ),
      ],
    );
  }
}

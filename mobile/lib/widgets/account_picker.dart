import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../data/models.dart';
import '../data/repo.dart';
import '../l10n.dart';
import '../theme.dart';
import 'common.dart';

/// Choose an account from a searchable sheet.
Future<Account?> pickAccount(BuildContext context, {bool safesOnly = false}) => showModalBottomSheet<Account>(
      context: context,
      isScrollControlled: true,
      useSafeArea: true,
      showDragHandle: true,
      backgroundColor: Colors.white,
      builder: (_) => _AccountPicker(safesOnly: safesOnly),
    );

class _AccountPicker extends StatefulWidget {
  const _AccountPicker({this.safesOnly = false});
  final bool safesOnly;

  @override
  State<_AccountPicker> createState() => _AccountPickerState();
}

class _AccountPickerState extends State<_AccountPicker> {
  List<Account> _all = [];
  String _query = '';

  @override
  void initState() {
    super.initState();
    context.read<Repo>().accounts(safesOnly: widget.safesOnly).then((list) {
      if (mounted) setState(() => _all = list);
    });
  }

  @override
  Widget build(BuildContext context) {
    final q = _query.trim().toLowerCase();
    final list = q.isEmpty
        ? _all
        : _all.where((a) => '${a.name} ${a.code} ${a.contact ?? ''} ${a.company ?? ''}'.toLowerCase().contains(q)).toList();
    return SizedBox(
      height: MediaQuery.of(context).size.height * .82,
      child: Column(children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 0, 16, 8),
          child: TextField(
            autofocus: true,
            onChanged: (v) => setState(() => _query = v),
            decoration: InputDecoration(hintText: t(context, 'select_account'), prefixIcon: const Icon(Icons.search)),
          ),
        ),
        Expanded(
          child: list.isEmpty
              ? EmptyState(icon: Icons.person_search_outlined, text: t(context, 'no_results'))
              : ListView.separated(
                  padding: EdgeInsets.only(bottom: MediaQuery.of(context).viewInsets.bottom + 16),
                  itemCount: list.length,
                  separatorBuilder: (_, __) => const Divider(indent: 72),
                  itemBuilder: (context, i) {
                    final a = list[i];
                    return ListTile(
                      leading: AccountAvatar(initials: a.initials, color: a.profileBg, size: 40),
                      title: Text(a.name, style: const TextStyle(fontWeight: FontWeight.w600)),
                      subtitle: Row(children: [
                        if (a.code.isNotEmpty) Num(a.code, style: const TextStyle(fontSize: 12.5, color: AppColors.muted)),
                        if (a.code.isNotEmpty) const SizedBox(width: 8),
                        Flexible(child: Text(a.subCategory ?? '', overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 12.5))),
                      ]),
                      trailing: a.pending ? const PendingBadge() : null,
                      onTap: () => Navigator.pop(context, a),
                    );
                  },
                ),
        ),
      ]),
    );
  }
}

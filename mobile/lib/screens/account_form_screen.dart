import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../data/models.dart';
import '../data/repo.dart';
import '../data/sync.dart';
import '../l10n.dart';
import '../widgets/common.dart';
import 'account_detail_screen.dart';

/// A new account, with the fields of the website's "Create Account" form.
class AccountFormScreen extends StatefulWidget {
  const AccountFormScreen({super.key});

  @override
  State<AccountFormScreen> createState() => _AccountFormScreenState();
}

class _AccountFormScreenState extends State<AccountFormScreen> {
  final _form = GlobalKey<FormState>();
  final _name = TextEditingController();
  final _contact = TextEditingController(text: '+93');
  final _address = TextEditingController();
  final _company = TextEditingController();
  List<NamedItem> _types = [];
  int? _type;
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    context.read<Repo>().accountTypes().then((types) {
      if (mounted) setState(() => _types = types);
    });
  }

  @override
  void dispose() {
    for (final c in [_name, _contact, _address, _company]) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _save() async {
    if (!_form.currentState!.validate()) return;
    setState(() => _busy = true);
    final repo = context.read<Repo>();
    final sync = context.read<SyncService>();
    final contact = _contact.text.trim() == '+93' ? null : _contact.text;
    final key = await repo.createAccount(name: _name.text.trim(), typeId: _type!, contact: contact, address: _address.text, company: _company.text);
    final sent = await sync.sendSoon(key);
    if (!mounted) return;
    toast(context, t(context, sent ? 'saved_online' : 'saved_offline'), warn: !sent);
    // open the new account, under its server id if it has one now
    var opened = key;
    if (sent) {
      final rows = await repo.db.query('accounts', columns: ['key'], where: 'uuid = ?', whereArgs: [key.substring(5)]);
      if (rows.isNotEmpty) opened = '${rows.first['key']}';
    }
    if (!mounted) return;
    Navigator.pushReplacement(context, MaterialPageRoute(builder: (_) => AccountDetailScreen(accountKey: opened)));
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(t(context, 'create_account'))),
      body: Form(
        key: _form,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            TextFormField(
              controller: _name,
              textCapitalization: TextCapitalization.words,
              decoration: InputDecoration(labelText: t(context, 'account_name'), prefixIcon: const Icon(Icons.person_outline)),
              validator: (v) => (v ?? '').trim().isEmpty ? t(context, 'required') : null,
            ),
            const SizedBox(height: 14),
            DropdownButtonFormField<int>(
              value: _type,
              decoration: InputDecoration(labelText: t(context, 'account_type'), prefixIcon: const Icon(Icons.category_outlined)),
              items: [for (final x in _types) DropdownMenuItem(value: x.id, child: Text(x.name))],
              onChanged: (v) => setState(() => _type = v),
              validator: (v) => v == null ? t(context, 'required') : null,
            ),
            const SizedBox(height: 14),
            TextFormField(
              controller: _contact,
              keyboardType: TextInputType.phone,
              textDirection: TextDirection.ltr,
              decoration: InputDecoration(labelText: t(context, 'contact'), prefixIcon: const Icon(Icons.phone_outlined)),
            ),
            const SizedBox(height: 14),
            TextFormField(
              controller: _company,
              decoration: InputDecoration(labelText: t(context, 'company'), prefixIcon: const Icon(Icons.business_outlined)),
            ),
            const SizedBox(height: 14),
            TextFormField(
              controller: _address,
              minLines: 2,
              maxLines: 4,
              decoration: InputDecoration(labelText: t(context, 'address'), prefixIcon: const Icon(Icons.place_outlined)),
            ),
            const SizedBox(height: 24),
            FilledButton(
              onPressed: _busy ? null : _save,
              child: _busy ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2.4, color: Colors.white)) : Text(t(context, 'save')),
            ),
          ],
        ),
      ),
    );
  }
}

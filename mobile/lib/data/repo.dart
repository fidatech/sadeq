import 'dart:convert';

import 'package:intl/intl.dart' show NumberFormat;
import 'package:sqflite/sqflite.dart';
import 'package:uuid/uuid.dart';

import 'db.dart';
import 'models.dart';

/// Reads from the phone's database, and saves changes there with a copy in the outbox,
/// which sync.dart sends to the server (straight away when there is internet).
class Repo {
  Repo(this._db);

  final AppDb _db;
  Database get db => _db.db;
  static const _uuid = Uuid();

  // ---------------------------------------------------------------- look-ups

  Future<List<Currency>> currencies() async =>
      (await db.query('currencies', where: 'is_active = 1 OR is_active IS NULL', orderBy: "code = 'AFN' DESC, is_default DESC, id")).map(Currency.fromRow).toList();

  Future<List<NamedItem>> accountTypes() async {
    // the types the website offers when it creates an account
    final rows = await db.query('account_sub_categories', where: 'id IN (1, 2, 3, 5)', orderBy: 'id');
    return rows.map((r) => NamedItem(r['id'] as int, '${r['name']}', r['category_id'] as int?)).toList();
  }

  Future<List<NamedItem>> accountCategories() async =>
      (await db.query('account_categories', orderBy: 'id')).map((r) => NamedItem(r['id'] as int, '${r['name']}')).toList();

  Future<List<NamedItem>> expenseCategories() async =>
      (await db.query('expense_categories', orderBy: 'name')).map((r) => NamedItem(r['id'] as int, '${r['name']}')).toList();

  // ---------------------------------------------------------------- accounts

  static const _accountSelect = '''
    SELECT a.*, s.name AS sub_category, c.name AS category
    FROM accounts a
    LEFT JOIN account_sub_categories s ON s.id = a.sub_category_id
    LEFT JOIN account_categories c ON c.id = s.category_id''';

  Future<List<Account>> accounts({String query = '', int? categoryId, bool safesOnly = false}) async {
    final where = <String>['(a.is_active = 1 OR a.is_active IS NULL)'];
    final args = <Object>[];
    if (query.trim().isNotEmpty) {
      where.add('(a.name LIKE ? OR a.code LIKE ? OR a.contact LIKE ? OR a.company LIKE ?)');
      final q = '%${query.trim()}%';
      args.addAll([q, q, q, q]);
    }
    if (categoryId != null) {
      where.add('s.category_id = ?');
      args.add(categoryId);
    }
    if (safesOnly) where.add('a.is_safe = 1');
    final rows = await db.rawQuery('$_accountSelect WHERE ${where.join(' AND ')} ORDER BY a.pending DESC, a.name COLLATE NOCASE', args);
    return rows.map(Account.fromRow).toList();
  }

  Future<Account?> account(String key) async {
    final rows = await db.rawQuery('$_accountSelect WHERE a.key = ?', [key]);
    return rows.isEmpty ? null : Account.fromRow(rows.first);
  }

  Future<int> accountCount() async => Sqflite.firstIntValue(await db.rawQuery('SELECT COUNT(*) FROM accounts')) ?? 0;

  /// Balances of every account, by currency: {accountKey: {AFN: Totals}}.
  Future<Map<String, Map<String, Totals>>> balancesByAccount() async {
    final rows = await db.rawQuery('''
      SELECT t.account_key, c.code,
             SUM(CASE WHEN t.type = 'credit' THEN t.amount ELSE 0 END) AS credit,
             SUM(CASE WHEN t.type = 'debit' THEN t.amount ELSE 0 END) AS debit
      FROM transactions t JOIN currencies c ON c.id = t.currency_id
      WHERE t.deleted = 0 GROUP BY t.account_key, c.code''');
    final out = <String, Map<String, Totals>>{};
    for (final r in rows) {
      final code = '${r['code']}';
      (out['${r['account_key']}'] ??= {})[code] = Totals(code, (r['credit'] as num?)?.toDouble() ?? 0, (r['debit'] as num?)?.toDouble() ?? 0);
    }
    return out;
  }

  Future<String> createAccount({required String name, required int typeId, String? contact, String? address, String? company}) async {
    final uuid = _uuid.v4();
    final key = 'uuid:$uuid';
    final now = DateTime.now().toUtc().toIso8601String();
    await db.transaction((tx) async {
      await tx.insert('accounts', {
        'key': key, 'uuid': uuid, 'name': name, 'code': '', 'contact': _blank(contact), 'address': _blank(address),
        'company': _blank(company), 'sub_category_id': typeId, 'is_active': 1, 'is_safe': typeId == 2 ? 1 : 0,
        'created_at': now, 'pending': 1,
      });
      await _enqueue(tx, uuid, 'account.create', key, {
        'name': name, 'account_sub_category_id': typeId, 'contact': _blank(contact), 'address': _blank(address), 'company': _blank(company),
      });
    });
    return key;
  }

  /// Edit an account: kept on the phone at once, sent as the website's own edit (PUT admin/accounts/{id}).
  Future<String> updateAccount(Account a, {required String name, required int typeId, String? contact, String? address, String? company}) async {
    await db.transaction((tx) async {
      await tx.update('accounts', {
        'name': name, 'contact': _blank(contact), 'address': _blank(address), 'company': _blank(company), 'pending': 1,
      }, where: 'key = ?', whereArgs: [a.key]);
      await _web(tx, 'accounts|${a.key}', 'PUT', 'admin/accounts/${_pathRef(a.key)}', {
        'name': name, 'code': a.code, 'create_account_sub_category_id': typeId,
        'contact': _blank(contact), 'address': _blank(address), 'company': _blank(company),
      }, name);
    });
    return 'accounts|${a.key}';
  }

  /// How many transactions an account has here (asked before deleting it).
  Future<int> accountTxnCount(String key) async =>
      (await db.rawQuery('SELECT COUNT(*) AS n FROM transactions WHERE account_key = ? AND deleted = 0', [key])).first['n'] as int? ?? 0;

  /// Delete an account. With transactions, the website deletes them too, but only when an admin
  /// approved it ([approveTransactions]); otherwise it refuses and the account comes back at the next sync.
  Future<String> deleteAccount(Account a, {bool approveTransactions = false}) async {
    await db.transaction((tx) async {
      await tx.delete('accounts', where: 'key = ?', whereArgs: [a.key]);
      await tx.delete('transactions', where: 'account_key = ?', whereArgs: [a.key]);
      await _web(tx, 'accounts|${a.key}', 'DELETE', 'admin/accounts/${_pathRef(a.key)}',
          {'approve_transactions': approveTransactions ? 1 : 0}, a.name);
    });
    return 'accounts|${a.key}';
  }

  // ------------------------------------------------------------ transactions

  static const _txSelect = '''
    SELECT t.*, a.name AS account_name, a.code AS account_code, a.profile_bg AS account_bg, c.code AS currency_code
    FROM transactions t
    LEFT JOIN accounts a ON a.key = t.account_key
    LEFT JOIN currencies c ON c.id = t.currency_id''';

  Future<List<Txn>> transactions({String? accountKey, DateTime? from, int? currencyId, String? type, String query = '', int limit = 300}) async {
    final where = <String>['t.deleted = 0'];
    final args = <Object>[];
    if (accountKey != null) {
      where.add('t.account_key = ?');
      args.add(accountKey);
    }
    if (from != null) {
      where.add('t.created_at >= ?');
      args.add(from.toUtc().toIso8601String());
    }
    if (currencyId != null) {
      where.add('t.currency_id = ?');
      args.add(currencyId);
    }
    if (type != null) {
      where.add('t.type = ?');
      args.add(type);
    }
    if (query.trim().isNotEmpty) {
      where.add('(a.name LIKE ? OR t.note LIKE ? OR a.code LIKE ?)');
      final q = '%${query.trim()}%';
      args.addAll([q, q, q]);
    }
    final rows = await db.rawQuery('$_txSelect WHERE ${where.join(' AND ')} ORDER BY t.created_at DESC, t.id DESC LIMIT $limit', args);
    return rows.map(Txn.fromRow).toList();
  }

  Future<Txn?> transaction(String key) async {
    final rows = await db.rawQuery('$_txSelect WHERE t.key = ?', [key]);
    return rows.isEmpty ? null : Txn.fromRow(rows.first);
  }

  /// Credit, debit and balance by currency, for all transactions or the ones that match.
  Future<List<Totals>> totals({String? accountKey, DateTime? from, int? currencyId, String? type}) async {
    final where = <String>['t.deleted = 0'];
    final args = <Object>[];
    if (accountKey != null) {
      where.add('t.account_key = ?');
      args.add(accountKey);
    }
    if (from != null) {
      where.add('t.created_at >= ?');
      args.add(from.toUtc().toIso8601String());
    }
    if (currencyId != null) {
      where.add('t.currency_id = ?');
      args.add(currencyId);
    }
    if (type != null) {
      where.add('t.type = ?');
      args.add(type);
    }
    final rows = await db.rawQuery('''
      SELECT c.code,
             SUM(CASE WHEN t.type = 'credit' THEN t.amount ELSE 0 END) AS credit,
             SUM(CASE WHEN t.type = 'debit' THEN t.amount ELSE 0 END) AS debit
      FROM transactions t JOIN currencies c ON c.id = t.currency_id
      WHERE ${where.join(' AND ')} GROUP BY c.code ORDER BY c.is_default DESC, c.code''', args);
    return rows.map((r) => Totals('${r['code']}', (r['credit'] as num?)?.toDouble() ?? 0, (r['debit'] as num?)?.toDouble() ?? 0)).toList();
  }

  Future<String> createTransaction({
    required String accountKey,
    required int currencyId,
    required double amount,
    required String type,
    required bool isCash,
    String? note,
  }) async {
    final uuid = _uuid.v4();
    final key = 'uuid:$uuid';
    final now = DateTime.now().toUtc().toIso8601String();
    await db.transaction((tx) async {
      await tx.insert('transactions', {
        'key': key, 'uuid': uuid, 'account_key': accountKey, 'currency_id': currencyId, 'amount': amount, 'type': type,
        'is_cash': isCash ? 1 : 0, 'note': _blank(note), 'created_at': now, 'pending': 1,
      });
      await _enqueue(tx, uuid, 'transaction.create', key, {
        ..._accountRef(accountKey), 'currency_id': currencyId, 'amount': amount, 'transaction_type': type,
        'is_cash': isCash, 'note': _blank(note), 'made_at': now,
      });
    });
    return key;
  }

  Future<void> updateTransaction(Txn old, {required String accountKey, required int currencyId, required double amount, required String type, required bool isCash, String? note}) async {
    await db.transaction((tx) async {
      await tx.update('transactions', {
        'account_key': accountKey, 'currency_id': currencyId, 'amount': amount, 'type': type,
        'is_cash': isCash ? 1 : 0, 'note': _blank(note), 'pending': 1,
      }, where: 'key = ?', whereArgs: [old.key]);
      // a transaction not sent yet: change the waiting "create" instead of adding an update
      final waiting = await tx.query('outbox', where: "entity_key = ? AND type = 'transaction.create' AND state = 'pending'", whereArgs: [old.key]);
      final data = {
        ..._accountRef(accountKey), 'currency_id': currencyId, 'amount': amount, 'transaction_type': type,
        'is_cash': isCash, 'note': _blank(note),
      };
      if (waiting.isNotEmpty) {
        final previous = jsonDecode('${waiting.first['data']}') as Map<String, dynamic>;
        await tx.update('outbox', {'data': jsonEncode({...previous, ...data})}, where: 'seq = ?', whereArgs: [waiting.first['seq']]);
      } else {
        await _enqueue(tx, _uuid.v4(), 'transaction.update', old.key, {..._ref(old), ...data});
      }
    });
  }

  Future<void> deleteTransaction(Txn old) async {
    await db.transaction((tx) async {
      final waiting = await tx.query('outbox', where: "entity_key = ? AND type = 'transaction.create' AND state = 'pending'", whereArgs: [old.key]);
      if (waiting.isNotEmpty) {
        // never sent: forget it here, nothing to tell the server
        await tx.delete('outbox', where: 'entity_key = ?', whereArgs: [old.key]);
        await tx.delete('transactions', where: 'key = ?', whereArgs: [old.key]);
        return;
      }
      await tx.update('transactions', {'deleted': 1, 'pending': 1}, where: 'key = ?', whereArgs: [old.key]);
      await _enqueue(tx, _uuid.v4(), 'transaction.delete', old.key, _ref(old));
    });
  }

  // ---------------------------------------------------------------- expenses

  Future<List<Expense>> expenses({DateTime? from, String? type}) async {
    final where = <String>['1 = 1'];
    final args = <Object>[];
    if (from != null) {
      where.add('e.expense_date >= ?');
      args.add(_day(from));
    }
    if (type != null) {
      where.add('e.expense_type = ?');
      args.add(type);
    }
    final rows = await db.rawQuery('''
      SELECT e.*, ec.name AS category, c.code AS currency_code FROM expenses e
      LEFT JOIN expense_categories ec ON ec.id = e.category_id
      LEFT JOIN currencies c ON c.id = e.currency_id
      WHERE ${where.join(' AND ')} ORDER BY e.expense_date DESC, e.created_at DESC LIMIT 500''', args);
    return rows.map(Expense.fromRow).toList();
  }

  /// The currency the website uses for expenses: the first one.
  Future<Currency?> expenseCurrency() async {
    // AFN first, as every form
    final rows = await db.query('currencies', orderBy: "code = 'AFN' DESC, is_default DESC, id", limit: 1);
    return rows.isEmpty ? null : Currency.fromRow(rows.first);
  }

  Future<String> createExpense({required String type, int? categoryId, required DateTime date, required double amount, String? description}) async {
    final uuid = _uuid.v4();
    final key = 'uuid:$uuid';
    final currency = await expenseCurrency();
    await db.transaction((tx) async {
      await tx.insert('expenses', {
        'key': key, 'uuid': uuid, 'expense_type': type, 'category_id': categoryId, 'currency_id': currency?.id, 'amount': amount,
        'expense_date': _day(date), 'description': _blank(description), 'status': 'approved',
        'created_at': DateTime.now().toUtc().toIso8601String(), 'pending': 1,
      });
      await _enqueue(tx, uuid, 'expense.create', key, {
        'expense_type': type, 'expense_category_id': categoryId, 'expense_date': _day(date), 'amount': amount, 'description': _blank(description),
      });
    });
    return key;
  }

  Future<String> updateExpense(Expense e, {required String type, int? categoryId, required DateTime date, required double amount, String? description}) async {
    await db.transaction((tx) async {
      await tx.update('expenses', {
        'expense_type': type, 'category_id': categoryId, 'expense_date': _day(date), 'amount': amount, 'description': _blank(description), 'pending': 1,
      }, where: 'key = ?', whereArgs: [e.key]);
      await _web(tx, 'expenses|${e.key}', 'PUT', 'admin/expenses/${_pathRef(e.key)}', {
        'expense_type': type, 'expense_category_id': categoryId, 'expense_date': _day(date), 'amount': amount, 'description': _blank(description),
      }, description ?? e.category ?? '');
    });
    return 'expenses|${e.key}';
  }

  Future<String> deleteExpense(Expense e) async {
    await db.transaction((tx) async {
      await tx.delete('expenses', where: 'key = ?', whereArgs: [e.key]);
      await _web(tx, 'expenses|${e.key}', 'DELETE', 'admin/expenses/${_pathRef(e.key)}', const {}, e.description ?? e.category ?? '');
    });
    return 'expenses|${e.key}';
  }

  static Object _pathRef(String key) => key.startsWith('id:') ? int.parse(key.substring(3)) : '{ref:${key.substring(5)}}';

  Future<void> _web(Transaction tx, String entity, String method, String path, Map<String, Object?> body, String label) => tx.insert('outbox', {
        'uuid': _uuid.v4(), 'type': 'web', 'entity_key': entity,
        'data': jsonEncode({'method': method, 'path': path, 'body': body, 'creates': null, 'label': label}),
        'created_at': DateTime.now().toUtc().toIso8601String(),
      });

  // ------------------------------------------------------------------ outbox

  /// The company's name, address, contact and its logo (kept on the phone).
  Future<(Map<String, dynamic>, List<int>?)> company() async {
    final c = await _db.meta('company');
    final logo = await _db.meta('logo_data');
    return (c == null ? <String, dynamic>{} : jsonDecode(c) as Map<String, dynamic>, logo == null ? null : base64Decode(logo));
  }

  Future<int> pendingCount() async => Sqflite.firstIntValue(await db.rawQuery("SELECT COUNT(*) FROM outbox WHERE state = 'pending'")) ?? 0;

  Future<List<OutboxItem>> outbox() async {
    final rows = await db.query('outbox', orderBy: 'seq');
    return rows.map((r) {
      final data = jsonDecode('${r['data']}') as Map<String, dynamic>;
      final amount = data['amount'] is num ? NumberFormat('#,##0.##', 'en').format(data['amount']) : data['amount'];
      final summary = [data['label'], data['name'], amount, data['transaction_type'] ?? data['expense_type'], data['note'] ?? data['description']]
          .where((v) => v != null && '$v'.isNotEmpty)
          .join(' · ');
      return OutboxItem(r['seq'] as int, '${r['uuid']}', '${r['type']}', '${r['state']}', r['message'] as String?,
          DateTime.tryParse('${r['created_at']}')?.toLocal() ?? DateTime.now(), summary);
    }).toList();
  }

  /// Drop a change the server refused, with the row it made on the phone.
  Future<void> discard(OutboxItem item) async {
    await db.transaction((tx) async {
      final rows = await tx.query('outbox', where: 'seq = ?', whereArgs: [item.seq]);
      if (rows.isEmpty) return;
      final key = '${rows.first['entity_key']}';
      await tx.delete('outbox', where: 'seq = ?', whereArgs: [item.seq]);
      if (item.type == 'web') {
        // a panel change: a row made on the phone goes, a changed one waits for the server's version
        if (key.contains('|')) {
          final table = key.split('|').first;
          final rowKey = key.substring(table.length + 1);
          if (table == 'accounts' || table == 'expenses') {
            await tx.update(table, {'pending': 0}, where: 'key = ?', whereArgs: [rowKey]);
            await tx.delete('meta', where: 'k = ?', whereArgs: ['since']);
          } else if (rowKey.startsWith('uuid:') || table.startsWith('_')) {
            await tx.delete('rows', where: 'tbl = ? AND key = ?', whereArgs: [table, rowKey]);
          } else {
            await tx.update('rows', {'pending': 0, 'deleted': 0}, where: 'tbl = ? AND key = ?', whereArgs: [table, rowKey]);
          }
        }
      } else if (item.type.endsWith('.create')) {
        final table = item.type.startsWith('account') ? 'accounts' : item.type.startsWith('expense') ? 'expenses' : 'transactions';
        await tx.delete(table, where: 'key = ? AND id IS NULL', whereArgs: [key]);
        if (table == 'accounts') {
          // its transactions not sent yet go with it
          final orphans = await tx.query('transactions', columns: ['key'], where: 'account_key = ? AND id IS NULL', whereArgs: [key]);
          for (final o in orphans) {
            await tx.delete('outbox', where: 'entity_key = ?', whereArgs: [o['key']]);
          }
          await tx.delete('transactions', where: 'account_key = ? AND id IS NULL', whereArgs: [key]);
        }
      } else {
        // an update or delete: the next full sync puts back the server's version
        await tx.update('transactions', {'pending': 0, 'deleted': 0}, where: 'key = ?', whereArgs: [key]);
      }
    });
  }

  /// Sends every refused change again.
  Future<int> retryAll() => db.update('outbox', {'state': 'pending', 'message': null}, where: "state = 'rejected'");

  Future<void> retry(OutboxItem item) => db.update('outbox', {'state': 'pending', 'message': null}, where: 'seq = ?', whereArgs: [item.seq]);

  /// Expenses of one project (as the website lists them), with the account paid from and the vendor.
  Future<List<Map<String, Object?>>> projectExpenses(int projectId) => db.rawQuery('''
      SELECT e.*, pf.name AS paid_from_name, v.name AS vendor_name, c.code AS currency_code FROM expenses e
      LEFT JOIN accounts pf ON pf.id = e.paid_from_account_id
      LEFT JOIN accounts v ON v.id = e.vendor_account_id
      LEFT JOIN currencies c ON c.id = e.currency_id
      WHERE e.project_id = ? ORDER BY e.expense_date DESC, e.id DESC''', [projectId]);

  /// Accounts by server id, for names in the panel's lists.
  Future<Map<int, Account>> accountsById() async {
    final rows = await db.rawQuery('$_accountSelect WHERE a.id IS NOT NULL');
    return {for (final r in rows) r['id'] as int: Account.fromRow(r)};
  }

  Future<Map<int, Currency>> currenciesById() async => {for (final c in await currencies()) c.id: c};

  // ----------------------------------------------------------------- helpers

  Future<void> _enqueue(Transaction tx, String uuid, String type, String entityKey, Map<String, Object?> data) => tx.insert('outbox', {
        'uuid': uuid, 'type': type, 'entity_key': entityKey, 'data': jsonEncode(data),
        'created_at': DateTime.now().toUtc().toIso8601String(),
      });

  /// An account in a change: its server id, or the uuid of an account made on the phone.
  Map<String, Object> _accountRef(String accountKey) => accountKey.startsWith('id:')
      ? {'account_id': int.parse(accountKey.substring(3))}
      : {'account_uuid': accountKey.substring(5)};

  Map<String, Object> _ref(Txn t) => t.id != null ? {'id': t.id!} : {'transaction_uuid': t.key.substring(5)};

  static String? _blank(String? s) => s == null || s.trim().isEmpty ? null : s.trim();

  static String _day(DateTime d) => '${d.year.toString().padLeft(4, '0')}-${d.month.toString().padLeft(2, '0')}-${d.day.toString().padLeft(2, '0')}';
}

import 'dart:async';
import 'dart:convert';

import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:flutter/foundation.dart';
import 'package:sqflite/sqflite.dart';

import 'api.dart';
import 'db.dart';
import 'repo.dart';

enum NetState { unknown, online, offline }

/// Keeps the phone's database in step with sadeq.fida.af.
///
/// Offline first: every screen reads the phone's database and every change is saved there first,
/// with a copy in the outbox. Online preferred: as soon as there is internet the outbox is sent and
/// the latest data pulled, right after each change, when a screen opens, when the connection comes
/// back, and every minute while the app is open.
class SyncService extends ChangeNotifier {
  SyncService(this._db, this._api, this._repo);

  final AppDb _db;
  final Api _api;
  final Repo _repo;

  NetState net = NetState.unknown;
  bool syncing = false;
  DateTime? lastSync;
  int pending = 0;
  int rejected = 0;
  String? lastError;

  /// Set by the session: called when the server no longer accepts the token.
  VoidCallback? onUnauthorized;

  /// Bumped after every pull that changed something, so screens reload.
  int revision = 0;

  Future<void>? _running;
  bool _again = false;
  Timer? _timer;
  StreamSubscription<List<ConnectivityResult>>? _connectivity;

  Database get _sql => _db.db;

  Future<void> start() async {
    stop();
    final last = await _db.meta('last_sync');
    lastSync = last == null ? null : DateTime.tryParse(last)?.toLocal();
    // a new build of the app (often with server fixes next to it): what was refused before is tried again
    const build = String.fromEnvironment('APP_VERSION', defaultValue: 'dev');
    if (await _db.meta('app_build') != build) {
      await _sql.update('outbox', {'state': 'pending', 'message': null}, where: "state = 'rejected'");
      await _db.setMeta('app_build', build);
    }
    await _counts();
    _connectivity = Connectivity().onConnectivityChanged.listen((results) {
      final none = results.isEmpty || results.every((r) => r == ConnectivityResult.none);
      if (none) {
        _setNet(NetState.offline);
      } else {
        // a network is back: try at once (online is decided by whether the server answers)
        unawaited(syncNow());
      }
    }, onError: (_) {});
    _timer = Timer.periodic(const Duration(seconds: 60), (_) => unawaited(syncNow()));
    unawaited(syncNow());
  }

  void stop() {
    _timer?.cancel();
    _connectivity?.cancel();
    _timer = null;
    _connectivity = null;
  }

  @override
  void dispose() {
    stop();
    super.dispose();
  }

  /// Something changed on the phone: screens reload.
  Future<void> touch() async {
    revision++;
    await _counts();
    notifyListeners();
  }

  /// Pull again if the last pull is older than [age] (when a screen opens).
  Future<void> refreshIfStale([Duration age = const Duration(seconds: 20)]) async {
    if (lastSync == null || DateTime.now().difference(lastSync!) > age) await syncNow();
  }

  /// Send the outbox, then pull. Calls made while one runs are merged into one more run.
  Future<void> syncNow({bool full = false}) {
    if (_running != null) {
      _again = true;
      return _running!;
    }
    final run = _run(full).whenComplete(() {
      _running = null;
      if (_again) {
        _again = false;
        unawaited(syncNow());
      }
    });
    _running = run;
    return run;
  }

  /// After saving a change: send it now if possible. True when the server has it.
  Future<bool> sendSoon(String entityKey) async {
    // show the change at once, also offline
    await touch();
    await syncNow().timeout(const Duration(seconds: 12), onTimeout: () {});
    final left = await _sql.query('outbox', where: 'entity_key = ?', whereArgs: [entityKey]);
    return left.isEmpty;
  }

  /// After saving a change and trying to send it: null when the server has it, the server's reason
  /// when it refused it, or '' when it waits for internet.
  Future<String?> outcome(String entityKey) async {
    final rows = await _sql.query('outbox', where: 'entity_key = ?', whereArgs: [entityKey], orderBy: 'seq DESC', limit: 1);
    if (rows.isEmpty) return null;
    return rows.first['state'] == 'rejected' ? '${rows.first['message'] ?? ''}' : '';
  }

  Future<void> _run(bool full) async {
    if (_api.token == null) return;
    syncing = true;
    notifyListeners();
    try {
      await _push();
      // a change the website refused stays on the phone (Sync screen), the rest still updates
      await _pull(full);
      _setNet(NetState.online, notify: false);
      lastError = null;
    } on ApiException catch (e) {
      if (e.unauthorized) {
        onUnauthorized?.call();
      } else if (e.offline) {
        _setNet(NetState.offline, notify: false);
      } else {
        _setNet(NetState.online, notify: false);
        lastError = e.message;
      }
    } catch (e) {
      lastError = '$e';
    } finally {
      syncing = false;
      await _counts();
      notifyListeners();
    }
  }

  void _setNet(NetState s, {bool notify = true}) {
    if (net == s) return;
    net = s;
    if (notify) notifyListeners();
  }

  Future<void> _counts() async {
    pending = await _repo.pendingCount();
    rejected = Sqflite.firstIntValue(await _sql.rawQuery("SELECT COUNT(*) FROM outbox WHERE state = 'rejected'")) ?? 0;
  }

  // -------------------------------------------------------------------- push

  /// Sends the waiting changes in the order they were made. False when some are still waiting.
  Future<bool> _push() async {
    while (true) {
      final rows = await _sql.query('outbox', where: "state = 'pending'", orderBy: 'seq', limit: 100);
      if (rows.isEmpty) return true;
      final ops = rows.map((r) => {'uuid': r['uuid'], 'type': r['type'], 'data': jsonDecode('${r['data']}')}).toList();
      final body = await _api.post('sync/push', {'ops': ops});
      final results = {for (final r in (body['results'] as List? ?? [])) '${r['uuid']}': r as Map};
      var stuck = false;
      for (final row in rows) {
        final result = results['${row['uuid']}'];
        final status = result?['status'];
        if (status == 'ok') {
          await _accepted(row, result!['id'] as int?);
        } else if (status == 'rejected') {
          await _sql.update('outbox', {'state': 'rejected', 'message': '${result!['message'] ?? ''}'}, where: 'seq = ?', whereArgs: [row['seq']]);
        } else if (result != null) {
          // the website failed on it: shown with its reason on the Sync screen, tried again with
          // "Retry all" or by itself after the next update of the app
          await _sql.update('outbox', {'state': 'rejected', 'message': '${result['message'] ?? 'Server error'}'}, where: 'seq = ?', whereArgs: [row['seq']]);
        } else {
          // no answer for it: keep it, and the order, for the next try
          stuck = true;
          break;
        }
      }
      if (stuck) return false;
    }
  }

  /// The server saved a change: give the row on the phone its server id.
  Future<void> _accepted(Map<String, Object?> row, int? id) async {
    final type = '${row['type']}';
    final key = '${row['entity_key']}';
    if (type == 'web') return _acceptedWeb(row, id);
    await _sql.transaction((tx) async {
      await tx.delete('outbox', where: 'seq = ?', whereArgs: [row['seq']]);
      final more = Sqflite.firstIntValue(await tx.rawQuery('SELECT COUNT(*) FROM outbox WHERE entity_key = ?', [key])) ?? 0;
      final table = type.startsWith('account') ? 'accounts' : type.startsWith('expense') ? 'expenses' : 'transactions';
      if (type == 'transaction.delete') {
        await tx.delete('transactions', where: 'key = ?', whereArgs: [key]);
        return;
      }
      var newKey = key;
      if (type.endsWith('.create') && id != null && key.startsWith('uuid:')) {
        newKey = 'id:$id';
        // a row with this id from an earlier pull would clash
        await tx.delete(table, where: 'key = ?', whereArgs: [newKey]);
        await tx.update(table, {'key': newKey, 'id': id}, where: 'key = ?', whereArgs: [key]);
        await tx.update('outbox', {'entity_key': newKey}, where: 'entity_key = ?', whereArgs: [key]);
        await tx.update('outbox', {'entity_key': '$table|$newKey'}, where: 'entity_key = ?', whereArgs: ['$table|$key']);
        if (table == 'accounts') {
          await tx.update('transactions', {'account_key': newKey}, where: 'account_key = ?', whereArgs: [key]);
        }
      }
      final edits = Sqflite.firstIntValue(await tx.rawQuery('SELECT COUNT(*) FROM outbox WHERE entity_key = ?', ['$table|$newKey'])) ?? 0;
      if (more == 0 && edits == 0) await tx.update(table, {'pending': 0}, where: 'key = ?', whereArgs: [newKey]);
    });
  }

  /// A panel action was done: the row made on the phone takes its server id (the pull then refreshes it).
  Future<void> _acceptedWeb(Map<String, Object?> row, int? id) async {
    final entity = '${row['entity_key']}';
    final data = jsonDecode('${row['data']}') as Map<String, dynamic>;
    await _sql.transaction((tx) async {
      await tx.delete('outbox', where: 'seq = ?', whereArgs: [row['seq']]);
      if (!entity.contains('|')) return;
      final table = entity.split('|').first;
      final key = entity.substring(table.length + 1);
      if (table == 'accounts' || table == 'expenses') {
        // an edit or delete of the phone's own tables: the pull that follows brings the server's version
        final more = Sqflite.firstIntValue(await tx.rawQuery('SELECT COUNT(*) FROM outbox WHERE entity_key IN (?, ?)', [entity, key])) ?? 0;
        if (more == 0) await tx.update(table, {'pending': 0}, where: 'key = ?', whereArgs: [key]);
        return;
      }
      if (table.startsWith('_')) {
        // a preview: the real row comes with the pull that follows
        final more = Sqflite.firstIntValue(await tx.rawQuery('SELECT COUNT(*) FROM outbox WHERE entity_key = ?', [entity])) ?? 0;
        if (more == 0) await tx.delete('rows', where: 'tbl = ? AND key = ?', whereArgs: [table, key]);
        return;
      }
      final row0 = await tx.query('rows', where: 'tbl = ? AND key = ?', whereArgs: [table, key]);
      if (row0.isEmpty) return;
      if (row0.first['deleted'] == 1) {
        await tx.delete('rows', where: 'tbl = ? AND key = ?', whereArgs: [table, key]);
        return;
      }
      var newKey = key;
      if (data['creates'] != null && id != null && key.startsWith('uuid:')) {
        newKey = 'id:$id';
        await tx.delete('rows', where: 'tbl = ? AND key = ?', whereArgs: [table, newKey]);
        await tx.update('rows', {'key': newKey, 'id': id}, where: 'tbl = ? AND key = ?', whereArgs: [table, key]);
        await tx.update('outbox', {'entity_key': '$table|$newKey'}, where: 'entity_key = ?', whereArgs: [entity]);
      }
      final more = Sqflite.firstIntValue(await tx.rawQuery('SELECT COUNT(*) FROM outbox WHERE entity_key = ?', ['$table|$newKey'])) ?? 0;
      if (more == 0) await tx.update('rows', {'pending': 0}, where: 'tbl = ? AND key = ?', whereArgs: [table, newKey]);
    });
  }

  // -------------------------------------------------------------------- pull

  Future<void> _pull(bool full) async {
    final since = full ? null : await _db.meta('since');
    final body = await _api.get('sync/pull', query: {if (since != null) 'since': since});
    final ids = body['ids'] as Map<String, dynamic>? ?? {};

    await _sql.transaction((tx) async {
      // small tables: replaced whole
      Future<void> replace(String table, List rows, Map<String, Object?> Function(Map r) map) async {
        await tx.delete(table);
        for (final r in rows) {
          await tx.insert(table, map(r as Map));
        }
      }

      await replace('currencies', body['currencies'] as List? ?? [], (r) => {
            'id': r['id'], 'name': r['name'], 'code': r['code'], 'symbol': r['symbol'], 'exchange_rate': double.tryParse('${r['exchange_rate'] ?? ''}'),
            'is_default': _flag(r['is_default']), 'is_active': r['is_active'] == null ? 1 : _flag(r['is_active']),
          });
      await replace('account_categories', body['account_categories'] as List? ?? [], (r) => {'id': r['id'], 'name': r['name']});
      await replace('account_sub_categories', body['account_sub_categories'] as List? ?? [],
          (r) => {'id': r['id'], 'category_id': r['account_category_id'], 'name': r['name']});
      await replace('expense_categories', body['expense_categories'] as List? ?? [], (r) => {'id': r['id'], 'name': r['name']});

      for (final r in (body['accounts'] as List? ?? []).cast<Map>()) {
        await _upsert(tx, 'accounts', r, {
          'name': r['name'], 'code': r['code'], 'contact': r['contact'], 'address': r['address'], 'company': r['company'],
          'sub_category_id': r['account_sub_category_id'], 'is_active': r['is_active'] == null ? 1 : _flag(r['is_active']),
          'is_safe': _flag(r['is_safe']), 'profile_bg': r['profile_bg'], 'created_at': _utc(r['created_at']),
        });
      }
      for (final r in (body['transactions'] as List? ?? []).cast<Map>()) {
        await _upsert(tx, 'transactions', r, {
          'account_key': 'id:${r['account_id']}', 'currency_id': r['currency_id'], 'amount': double.tryParse('${r['amount']}') ?? 0,
          'type': r['transaction_type'], 'is_cash': _flag(r['is_cash']), 'note': r['note'], 'table_name': r['table_name'],
          'created_at': _utc(r['created_at']), 'deleted': 0,
        });
      }
      for (final r in (body['expenses'] as List? ?? []).cast<Map>()) {
        await _upsert(tx, 'expenses', r, {
          'expense_type': r['expense_type'], 'category_id': r['expense_category_id'], 'currency_id': r['currency_id'],
          'amount': double.tryParse('${r['amount']}') ?? 0, 'expense_date': '${r['expense_date'] ?? ''}'.split(RegExp('[T ]')).first,
          'description': r['description'], 'status': r['status'], 'created_at': _utc(r['created_at']),
          'project_id': r['project_id'], 'employee_id': r['employee_id'], 'paid_from_account_id': r['paid_from_account_id'],
          'vendor_account_id': r['vendor_account_id'], 'transaction_id': r['transaction_id'],
        });
      }

      // the other tables of the panel
      final tables = (body['tables'] as Map?)?.cast<String, dynamic>() ?? {};
      for (final entry in tables.entries) {
        for (final r in (entry.value as List).cast<Map>()) {
          final id = r['id'] as int;
          final mine = await tx.query('rows', columns: ['pending'], where: 'tbl = ? AND key = ?', whereArgs: [entry.key, 'id:$id']);
          if (mine.isNotEmpty && mine.first['pending'] == 1) continue;
          await tx.insert('rows', {'tbl': entry.key, 'key': 'id:$id', 'id': id, 'data': jsonEncode(r), 'pending': 0, 'deleted': 0},
              conflictAlgorithm: ConflictAlgorithm.replace);
        }
      }
      for (final table in tables.keys) {
        final keep = (ids[table] as List?)?.map((e) => '$e').toSet();
        if (keep == null) continue;
        final local = await tx.query('rows', columns: ['key', 'id'], where: 'tbl = ? AND id IS NOT NULL AND pending = 0', whereArgs: [table]);
        for (final row in local) {
          if (!keep.contains('${row['id']}')) await tx.delete('rows', where: 'tbl = ? AND key = ?', whereArgs: [table, row['key']]);
        }
      }

      // rows deleted on the website (rows with a change waiting on the phone stay)
      for (final table in ['accounts', 'transactions', 'expenses']) {
        final keep = (ids[table] as List?)?.map((e) => '$e').toSet();
        if (keep == null) continue;
        final local = await tx.query(table, columns: ['key', 'id'], where: 'id IS NOT NULL AND pending = 0');
        for (final row in local) {
          if (!keep.contains('${row['id']}')) await tx.delete(table, where: 'key = ?', whereArgs: [row['key']]);
        }
      }
    });

    final company = body['company'];
    if (company is Map) await _saveCompany(company.cast<String, dynamic>());
    await _db.setMeta('since', '${body['server_time']}');
    lastSync = DateTime.now();
    await _db.setMeta('last_sync', lastSync!.toUtc().toIso8601String());
    revision++;
  }

  /// The company's name and details, and its logo kept on the phone for offline.
  Future<void> _saveCompany(Map<String, dynamic> company) async {
    await _db.setMeta('company', jsonEncode(company));
    final url = company['logo'] as String?;
    if (url == null) {
      await _db.setMeta('logo_url', null);
      await _db.setMeta('logo_data', null);
      return;
    }
    if (url == await _db.meta('logo_url') && await _db.meta('logo_data') != null) return;
    final bytes = await _api.bytes(url);
    if (bytes != null) {
      await _db.setMeta('logo_data', base64Encode(bytes));
      await _db.setMeta('logo_url', url);
    }
  }

  /// Insert or update a row from the server, unless the phone has a change of it waiting.
  Future<void> _upsert(Transaction tx, String table, Map r, Map<String, Object?> values) async {
    final id = r['id'] as int;
    final uuid = r['uuid'] as String?;
    if (uuid != null) {
      // made on this phone and already known under its uuid: becomes the server row
      await tx.delete(table, where: 'key = ? AND pending = 0', whereArgs: ['uuid:$uuid']);
    }
    final existing = await tx.query(table, columns: ['pending'], where: 'key = ?', whereArgs: ['id:$id']);
    if (existing.isNotEmpty && existing.first['pending'] == 1) return;
    await tx.insert(table, {'key': 'id:$id', 'id': id, 'uuid': uuid, ...values, 'pending': 0}, conflictAlgorithm: ConflictAlgorithm.replace);
  }

  static int _flag(Object? v) => v == true || v == 1 || v == '1' ? 1 : 0;

  static String? _utc(Object? v) => v == null ? null : (DateTime.tryParse('$v')?.toUtc().toIso8601String() ?? '$v');
}

import 'dart:convert';

import 'package:sqflite/sqflite.dart';
import 'package:uuid/uuid.dart';

import 'db.dart';

/// One row of a table of the admin panel (projects, materials, employees...) as the server sent it,
/// or as the phone made it before sending.
class R {
  R(this.table, this.key, this.id, this.d, {this.pending = false});

  final String table;
  final String key;
  final int? id;
  final Map<String, dynamic> d;
  final bool pending;

  String s(String k) => d[k] == null ? '' : '${d[k]}';
  String? sn(String k) => d[k] == null || '${d[k]}'.isEmpty ? null : '${d[k]}';
  double n(String k) => d[k] is num ? (d[k] as num).toDouble() : double.tryParse('${d[k] ?? ''}') ?? 0;
  int? i(String k) => d[k] is int ? d[k] as int : int.tryParse('${d[k] ?? ''}');
  bool b(String k) => d[k] == true || d[k] == 1 || d[k] == '1';
  DateTime? date(String k) => d[k] == null ? null : DateTime.tryParse('${d[k]}');

  /// How a change refers to this row: its id, or the uuid of the change that made it.
  Object get ref => id ?? '{ref:${key.substring(5)}}';
}

/// A row reference as a form value: 'id:12' → 12, 'uuid:…' → '{ref:…}'.
Object refOf(String key) => key.startsWith('id:') ? int.parse(key.substring(3)) : '{ref:${key.substring(5)}}';

/// The panel's tables on the phone, and changes to them made through the panel's own actions.
class PanelStore {
  PanelStore(this._db);

  final AppDb _db;
  Database get db => _db.db;
  static const _uuid = Uuid();

  Future<List<R>> all(String table, {bool Function(R r)? where}) async {
    // in the website's order: by id, rows made on the phone (no id yet) last
    final rows = await db.query('rows', where: 'tbl = ? AND deleted = 0', whereArgs: [table], orderBy: 'id IS NULL, id, rowid');
    final list = rows.map((r) => R(table, '${r['key']}', r['id'] as int?, jsonDecode('${r['data']}') as Map<String, dynamic>, pending: r['pending'] == 1)).toList();
    return where == null ? list : list.where(where).toList();
  }

  Future<R?> one(String table, String key) async {
    final rows = await db.query('rows', where: 'tbl = ? AND key = ?', whereArgs: [table, key]);
    if (rows.isEmpty) return null;
    final r = rows.first;
    return R(table, key, r['id'] as int?, jsonDecode('${r['data']}') as Map<String, dynamic>, pending: r['pending'] == 1);
  }

  /// By id, also for rows referred to from other rows (material_id, project_id...).
  Future<Map<int, R>> byId(String table) async => {for (final r in await all(table)) if (r.id != null) r.id!: r};

  /// A change through the panel's own action, saved on the phone first (a [table] starting with '_'
  /// holds previews of rows stored in another table, dropped once the server has the change):
  /// [creates] a new row of [table] (shown at once), [updates] or [deletes] the row [key].
  Future<String> change({
    required String method,
    required String path,
    Map<String, Object?> body = const {},
    String? table,
    String? creates,
    String? updates,
    String? deletes,
    Map<String, Object?> local = const {},
    String? label,
  }) async {
    final uuid = _uuid.v4();
    final now = DateTime.now().toUtc().toIso8601String();
    var entity = 'web:$uuid';
    await db.transaction((tx) async {
      if (table != null && table.startsWith('_')) {
        // a preview of a row kept elsewhere (an expense of a project): shown until the server answers
        entity = updates ?? deletes ?? 'uuid:$uuid';
        await tx.insert('rows', {'tbl': table, 'key': entity, 'data': jsonEncode({...local, if (deletes != null) '_deleted': true, 'created_at': now}), 'pending': 1},
            conflictAlgorithm: ConflictAlgorithm.replace);
      } else if (table != null && creates != null) {
        entity = 'uuid:$uuid';
        await tx.insert('rows', {'tbl': table, 'key': entity, 'data': jsonEncode({...local, 'created_at': now}), 'pending': 1},
            conflictAlgorithm: ConflictAlgorithm.replace);
      } else if (table != null && updates != null) {
        entity = updates;
        final old = await tx.query('rows', where: 'tbl = ? AND key = ?', whereArgs: [table, updates]);
        if (old.isNotEmpty) {
          final data = {...jsonDecode('${old.first['data']}') as Map<String, dynamic>, ...local};
          await tx.update('rows', {'data': jsonEncode(data), 'pending': 1}, where: 'tbl = ? AND key = ?', whereArgs: [table, updates]);
        }
      } else if (table != null && deletes != null) {
        entity = deletes;
        await tx.update('rows', {'deleted': 1, 'pending': 1}, where: 'tbl = ? AND key = ?', whereArgs: [table, deletes]);
        if (table == 'projects') await _hideProjectParts(tx, deletes);
      }
      await tx.insert('outbox', {
        'uuid': uuid,
        'type': 'web',
        'entity_key': table == null ? entity : '$table|$entity',
        'data': jsonEncode({'method': method, 'path': path, 'body': body, 'creates': creates, 'label': label}),
        'created_at': now,
      });
    });
    return table == null ? entity : '$table|$entity';
  }

  /// A deleted project takes everything of it along (the website deletes them too): hide them at once.
  Future<void> _hideProjectParts(Transaction tx, String projectKey) async {
    final row = await tx.query('rows', columns: ['data'], where: 'tbl = ? AND key = ?', whereArgs: ['projects', projectKey]);
    final id = row.isEmpty ? null : (jsonDecode('${row.first['data']}') as Map<String, dynamic>)['id'];
    if (id == null) return;
    final parts = await tx.query('rows', columns: ['tbl', 'key', 'data'], where: 'tbl <> ? AND deleted = 0', whereArgs: ['projects']);
    for (final r in parts) {
      final data = jsonDecode('${r['data']}');
      if (data is Map && '${data['project_id']}' == '$id') {
        await tx.update('rows', {'deleted': 1}, where: 'tbl = ? AND key = ?', whereArgs: [r['tbl'], r['key']]);
      }
    }
    await tx.delete('expenses', where: 'project_id = ?', whereArgs: [id]);
  }

  // ------------------------------------------------------------ server pages

  /// The last answer of a page the server works out (payroll), kept for offline.
  Future<(Map<String, dynamic>, DateTime)?> cached(String k) async {
    final r = await db.query('cache', where: 'k = ?', whereArgs: [k]);
    if (r.isEmpty) return null;
    return (jsonDecode('${r.first['v']}') as Map<String, dynamic>, DateTime.tryParse('${r.first['at']}')?.toLocal() ?? DateTime.now());
  }

  Future<void> cache(String k, Map<String, dynamic> v) =>
      db.insert('cache', {'k': k, 'v': jsonEncode(v), 'at': DateTime.now().toUtc().toIso8601String()}, conflictAlgorithm: ConflictAlgorithm.replace);
}

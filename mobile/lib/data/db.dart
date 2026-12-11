import 'package:path/path.dart' as p;
import 'package:sqflite/sqflite.dart';

/// The database on the phone. Everything the app shows is read from here, so it works offline;
/// sync.dart keeps it in step with the server.
///
/// Rows have a text `key`: `id:12` for a row the server knows, `uuid:...` for a row made on this
/// phone and not sent yet. `pending = 1` marks a row with a change still waiting in the outbox.
class AppDb {
  AppDb._(this.db);

  final Database db;

  static const _version = 1;

  static Future<AppDb> open({String name = 'sadeq.db'}) async {
    final path = p.join(await getDatabasesPath(), name);
    final db = await openDatabase(path, version: _version, onCreate: (db, v) async {
      final b = db.batch();
      b.execute('CREATE TABLE meta (k TEXT PRIMARY KEY, v TEXT)');
      b.execute('CREATE TABLE currencies (id INTEGER PRIMARY KEY, name TEXT, code TEXT, symbol TEXT, is_default INTEGER, is_active INTEGER)');
      b.execute('CREATE TABLE account_categories (id INTEGER PRIMARY KEY, name TEXT)');
      b.execute('CREATE TABLE account_sub_categories (id INTEGER PRIMARY KEY, category_id INTEGER, name TEXT)');
      b.execute('CREATE TABLE expense_categories (id INTEGER PRIMARY KEY, name TEXT)');
      b.execute('''CREATE TABLE accounts (
        key TEXT PRIMARY KEY, id INTEGER UNIQUE, uuid TEXT, name TEXT, code TEXT, contact TEXT, address TEXT,
        company TEXT, sub_category_id INTEGER, is_active INTEGER, is_safe INTEGER, profile_bg TEXT,
        created_at TEXT, pending INTEGER NOT NULL DEFAULT 0)''');
      b.execute('''CREATE TABLE transactions (
        key TEXT PRIMARY KEY, id INTEGER UNIQUE, uuid TEXT, account_key TEXT, currency_id INTEGER, amount REAL,
        type TEXT, is_cash INTEGER, note TEXT, table_name TEXT, created_at TEXT,
        pending INTEGER NOT NULL DEFAULT 0, deleted INTEGER NOT NULL DEFAULT 0)''');
      b.execute('CREATE INDEX tx_account ON transactions (account_key)');
      b.execute('CREATE INDEX tx_created ON transactions (created_at)');
      b.execute('''CREATE TABLE expenses (
        key TEXT PRIMARY KEY, id INTEGER UNIQUE, uuid TEXT, expense_type TEXT, category_id INTEGER, currency_id INTEGER,
        amount REAL, expense_date TEXT, description TEXT, status TEXT, created_at TEXT,
        pending INTEGER NOT NULL DEFAULT 0)''');
      b.execute('''CREATE TABLE outbox (
        seq INTEGER PRIMARY KEY AUTOINCREMENT, uuid TEXT UNIQUE, type TEXT, data TEXT, entity_key TEXT,
        state TEXT NOT NULL DEFAULT 'pending', message TEXT, created_at TEXT)''');
      await b.commit(noResult: true);
    });
    return AppDb._(db);
  }

  Future<String?> meta(String k) async {
    final r = await db.query('meta', where: 'k = ?', whereArgs: [k]);
    return r.isEmpty ? null : r.first['v'] as String?;
  }

  Future<void> setMeta(String k, String? v) async {
    if (v == null) {
      await db.delete('meta', where: 'k = ?', whereArgs: [k]);
    } else {
      await db.insert('meta', {'k': k, 'v': v}, conflictAlgorithm: ConflictAlgorithm.replace);
    }
  }

  /// Everything of the signed-in user; the language stays.
  Future<void> wipe() async {
    final lang = await meta('language');
    await db.transaction((tx) async {
      for (final table in ['meta', 'currencies', 'account_categories', 'account_sub_categories', 'expense_categories', 'accounts', 'transactions', 'expenses', 'outbox']) {
        await tx.delete(table);
      }
    });
    if (lang != null) await setMeta('language', lang);
  }
}

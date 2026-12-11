import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import 'api.dart';
import 'db.dart';
import 'sync.dart';

/// The signed-in user. The token is kept in the phone's secure storage; the rest in the database,
/// so the app opens signed in and works without internet.
class Session extends ChangeNotifier {
  Session(this._db, this.api, this.sync);

  final AppDb _db;
  final Api api;
  final SyncService sync;
  static const _storage = FlutterSecureStorage(aOptions: AndroidOptions(encryptedSharedPreferences: true));

  Map<String, dynamic>? user;
  bool expired = false;

  bool get signedIn => api.token != null && user != null;
  String get name => '${user?['name'] ?? ''}';
  String get username => '${user?['username'] ?? ''}';
  Map<String, dynamic> get company => (user?['company'] as Map?)?.cast<String, dynamic>() ?? {};
  Set<String> get permissions => ((user?['permissions'] as List?) ?? []).map((e) => '$e').toSet();
  bool can(String permission) => permissions.contains(permission);

  Future<void> restore() async {
    api.token = await _storage.read(key: 'token');
    final saved = await _db.meta('user');
    user = saved == null ? null : jsonDecode(saved) as Map<String, dynamic>;
    sync.onUnauthorized = _expire;
    if (signedIn) await sync.start();
  }

  Future<void> signIn(String username, String password) async {
    final body = await api.post('auth/login', {'username': username.trim(), 'password': password, 'device': 'Android app'});
    final newUser = body['user'] as Map<String, dynamic>;
    // another user on this phone: start from an empty database
    final previous = await _db.meta('user');
    if (previous != null && (jsonDecode(previous) as Map)['id'] != newUser['id']) {
      await _db.wipe();
    }
    api.token = '${body['token']}';
    await _storage.write(key: 'token', value: api.token);
    user = newUser;
    await _db.setMeta('user', jsonEncode(user));
    expired = false;
    sync.onUnauthorized = _expire;
    await sync.syncNow();
    await sync.start();
    notifyListeners();
  }

  /// Refresh the name, permissions and company (on the More screen).
  Future<void> refreshProfile() async {
    try {
      final body = await api.get('auth/me');
      user = body['user'] as Map<String, dynamic>;
      await _db.setMeta('user', jsonEncode(user));
      notifyListeners();
    } on ApiException catch (e) {
      if (e.unauthorized) _expire();
    }
  }

  Future<void> signOut() async {
    sync.stop();
    try {
      await api.post('auth/logout', {}, timeout: const Duration(seconds: 6));
    } catch (_) {
      // offline: the token is forgotten on the phone anyway
    }
    api.token = null;
    user = null;
    await _storage.delete(key: 'token');
    await _db.wipe();
    notifyListeners();
  }

  /// The server refused the token: sign in again; the data and waiting changes stay.
  void _expire() {
    sync.stop();
    api.token = null;
    expired = true;
    _storage.delete(key: 'token');
    notifyListeners();
  }
}

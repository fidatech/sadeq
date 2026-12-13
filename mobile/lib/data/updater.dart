import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:crypto/crypto.dart';
import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;
import 'package:open_filex/open_filex.dart';
import 'package:path_provider/path_provider.dart';

import 'api.dart';

/// This build's version (1.0.<n>), set when the release is built.
const appVersion = String.fromEnvironment('APP_VERSION', defaultValue: 'dev');

int _build(String v) => int.tryParse(v.split('.').last) ?? 0;

class AppRelease {
  AppRelease(this.version, this.size, this.sha256);
  final String version;
  final int size;
  final String sha256;
}

/// The in-app update: the website publishes downloads/sadeq-app.json next to the APK.
/// The app asks for it, and when it is newer downloads the APK (checking its sha256) and
/// opens Android's installer. The person confirms the install there.
class Updater extends ChangeNotifier {
  Updater({http.Client? client}) : _client = client ?? http.Client();
  final http.Client _client;

  AppRelease? available;
  double? progress; // 0..1 while downloading
  String? error;
  bool _checked = false;

  bool get downloading => progress != null;

  /// Asks the website once per start (or again when [force]); quiet when offline.
  Future<AppRelease?> check({bool force = false}) async {
    if (appVersion == 'dev' || (!force && _checked)) return available;
    _checked = true;
    try {
      final r = await _client.get(Uri.parse('$serverUrl/downloads/sadeq-app.json?t=${DateTime.now().millisecondsSinceEpoch}')).timeout(const Duration(seconds: 15));
      if (r.statusCode != 200) return available;
      final j = jsonDecode(r.body) as Map<String, dynamic>;
      final version = '${j['version'] ?? ''}';
      available = _build(version) > _build(appVersion) ? AppRelease(version, (j['size'] as num?)?.toInt() ?? 0, '${j['sha256'] ?? ''}') : null;
      notifyListeners();
    } catch (_) {
      // offline: try again next start
    }
    return available;
  }

  /// Downloads the new version and opens the installer. Returns an error text, or null.
  Future<String?> install() async {
    final rel = available;
    if (rel == null || downloading) return null;
    error = null;
    progress = 0;
    notifyListeners();
    try {
      final dir = await getTemporaryDirectory();
      final file = File('${dir.path}/sadeq-${rel.version}.apk');
      final req = http.Request('GET', Uri.parse('$serverUrl/downloads/sadeq.apk?v=${rel.version}'));
      final res = await _client.send(req).timeout(const Duration(seconds: 30));
      if (res.statusCode != 200) throw 'HTTP ${res.statusCode}';
      final total = res.contentLength ?? rel.size;
      final sink = file.openWrite();
      final hashOut = _Collect<Digest>();
      final hasher = sha256.startChunkedConversion(hashOut);
      var got = 0;
      await for (final chunk in res.stream) {
        sink.add(chunk);
        hasher.add(chunk);
        got += chunk.length;
        if (total > 0) {
          progress = got / total;
          notifyListeners();
        }
      }
      await sink.close();
      hasher.close();
      if (rel.sha256.isNotEmpty && hashOut.events.single.toString() != rel.sha256) throw 'checksum';
      progress = null;
      notifyListeners();
      final opened = await OpenFilex.open(file.path, type: 'application/vnd.android.package-archive');
      if (opened.type != ResultType.done) throw opened.message;
      return null;
    } catch (e) {
      progress = null;
      error = '$e';
      notifyListeners();
      return error;
    }
  }
}

/// Collects what a chunked converter gives out.
class _Collect<T> implements Sink<T> {
  final events = <T>[];
  @override
  void add(T event) => events.add(event);
  @override
  void close() {}
}

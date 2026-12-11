import 'package:flutter/widgets.dart';

import 'db.dart';

/// The language of the app (Pashto by default, like the website), kept on the phone.
class AppSettings extends ChangeNotifier {
  AppSettings(this._db, this._language);

  final AppDb _db;
  String _language;

  String get language => _language;
  Locale get locale => Locale(_language);
  bool get rtl => _language != 'en';

  static Future<AppSettings> load(AppDb db) async => AppSettings(db, await db.meta('language') ?? 'ps');

  Future<void> setLanguage(String code) async {
    if (code == _language) return;
    _language = code;
    await _db.setMeta('language', code);
    notifyListeners();
  }
}

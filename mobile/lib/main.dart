import 'package:flutter/cupertino.dart' show CupertinoLocalizations, DefaultCupertinoLocalizations;
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:provider/provider.dart';

import 'data/api.dart';
import 'data/db.dart';
import 'data/panel.dart';
import 'data/repo.dart';
import 'data/session.dart';
import 'data/settings.dart';
import 'data/sync.dart';
import 'data/updater.dart';
import 'screens/home_shell.dart';
import 'screens/login_screen.dart';
import 'theme.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  SystemChrome.setSystemUIOverlayStyle(const SystemUiOverlayStyle(statusBarColor: Colors.transparent, statusBarIconBrightness: Brightness.dark));

  final db = await AppDb.open();
  final settings = await AppSettings.load(db);
  final api = Api();
  final repo = Repo(db);
  final panel = PanelStore(db);
  final sync = SyncService(db, api, repo);
  final session = Session(db, api, sync);
  await session.restore();

  runApp(appWith(settings: settings, sync: sync, session: session, repo: repo, panel: panel, api: api));
}

/// The app with its services (also used by the screen tests).
Widget appWith({required AppSettings settings, required SyncService sync, required Session session, required Repo repo, required PanelStore panel, required Api api, Updater? updater}) => MultiProvider(
      providers: [
        Provider.value(value: panel),
        Provider.value(value: api),
        ChangeNotifierProvider<Updater>(create: (_) => updater ?? Updater()),
        ChangeNotifierProvider.value(value: settings),
        ChangeNotifierProvider.value(value: sync),
        ChangeNotifierProvider.value(value: session),
        Provider.value(value: repo),
      ],
      child: const SadeqApp(),
    );

class SadeqApp extends StatelessWidget {
  const SadeqApp({super.key});

  @override
  Widget build(BuildContext context) {
    final settings = context.watch<AppSettings>();
    final session = context.watch<Session>();
    return MaterialApp(
      title: 'Sadeq',
      debugShowCheckedModeBanner: false,
      theme: buildTheme(),
      locale: settings.locale,
      supportedLocales: const [Locale('ps'), Locale('fa'), Locale('en')],
      localizationsDelegates: const [
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
        _CupertinoFallback(),
      ],
      // Pashto and Dari read right to left, also where a delegate lacks the language
      builder: (context, child) => Directionality(textDirection: settings.rtl ? TextDirection.rtl : TextDirection.ltr, child: child!),
      home: session.signedIn ? const HomeShell() : const LoginScreen(),
    );
  }
}

/// Flutter has no Cupertino words for Pashto: a few iOS-style widgets use English there.
class _CupertinoFallback extends LocalizationsDelegate<CupertinoLocalizations> {
  const _CupertinoFallback();

  @override
  bool isSupported(Locale locale) => locale.languageCode == 'ps';

  @override
  Future<CupertinoLocalizations> load(Locale locale) => DefaultCupertinoLocalizations.load(locale);

  @override
  bool shouldReload(_CupertinoFallback old) => false;
}

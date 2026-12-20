// Drives the real app, screen by screen, against a real copy of the website (php artisan serve, seeded
// demo data) and checks that every add, edit and delete is accepted by the server.
//
//   flutter test test/live_test.dart --dart-define=SERVER=http://127.0.0.1:8000
//
// Skipped when SERVER is not given (the normal test run has no website).
import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:sadeq/data/api.dart';
import 'package:sadeq/data/db.dart';
import 'package:sadeq/data/panel.dart';
import 'package:sadeq/data/repo.dart';
import 'package:sadeq/data/session.dart';
import 'package:sadeq/data/settings.dart';
import 'package:sadeq/data/sync.dart';
import 'package:sadeq/main.dart';
import 'package:sqflite_common_ffi/sqflite_ffi.dart';

const _server = String.fromEnvironment('SERVER');

void main() {
  late SyncService sync;
  late Repo repo;
  late PanelStore panel;
  late Api api;
  final log = <String>[];

  setUpAll(() {
    sqfliteFfiInit();
    databaseFactory = databaseFactoryFfi;
  });

  testWidgets('every add, edit and delete reaches the website', skip: _server.isEmpty, timeout: const Timeout(Duration(minutes: 15)), (tester) async {
    // real network, not the test's stand-in
    HttpOverrides.global = null;
    FlutterSecureStorage.setMockInitialValues({});
    final messenger = tester.binding.defaultBinaryMessenger;
    messenger.setMockStreamHandler(const EventChannel('dev.fluttercommunity.plus/connectivity_status'),
        MockStreamHandler.inline(onListen: (args, sink) => sink.success(['wifi'])));
    messenger.setMockMethodCallHandler(const MethodChannel('dev.fluttercommunity.plus/connectivity'), (call) async => ['wifi']);

    late AppSettings settings;
    late Session session;
    await tester.runAsync(() async {
      final dbFile = File('${await getDatabasesPath()}/sadeq_live.db');
      if (dbFile.existsSync()) dbFile.deleteSync();
      final db = await AppDb.open(name: 'sadeq_live.db');
      await db.setMeta('language', 'en');
      settings = await AppSettings.load(db);
      api = Api(client: http.Client());
      repo = Repo(db);
      panel = PanelStore(db);
      sync = SyncService(db, api, repo);
      session = Session(db, api, sync);
      await session.restore();
    });
    tester.view.physicalSize = const Size(1080, 2340);
    tester.view.devicePixelRatio = 3;
    addTearDown(tester.view.reset);

    Future<void> settle([int rounds = 6]) async {
      for (var i = 0; i < rounds; i++) {
        await tester.runAsync(() => Future<void>.delayed(const Duration(milliseconds: 150)));
        await tester.pump(const Duration(milliseconds: 100));
      }
    }

    /// Waits until everything made on the phone has had its answer from the website.
    Future<void> idle() async {
      for (var i = 0; i < 80; i++) {
        await settle(2);
        final waiting = await tester.runAsync(() => repo.pendingCount()) ?? 1;
        if (waiting == 0 && !sync.syncing) break;
      }
      await settle(3);
    }

    /// Fails with the website's reasons when it refused something.
    Future<void> accepted(String step) async {
      await idle();
      final items = await tester.runAsync(() => repo.outbox()) ?? [];
      final refused = items.where((i) => i.state == 'rejected').map((i) => '${i.summary}: ${i.message}').toList();
      final waiting = items.where((i) => i.state != 'rejected').length;
      log.add('$step: ${refused.isEmpty && waiting == 0 ? 'ok' : 'refused $refused, waiting $waiting'}');
      // ignore: avoid_print
      print('STEP ${log.last}');
      expect(refused, isEmpty, reason: '$step was refused by the website');
      expect(waiting, 0, reason: '$step never reached the website (${sync.lastError})');
    }

    Future<void> tap(Finder f) async {
      // a message of the last save could cover the button
      final messengers = find.byType(ScaffoldMessenger);
      if (messengers.evaluate().isNotEmpty) tester.state<ScaffoldMessengerState>(messengers.first).removeCurrentSnackBar();
      await tester.pump();
      await tester.ensureVisible(f.first);
      await tester.pump();
      await tester.tap(f.first);
      await settle();
    }

    Future<void> type(String label, String text) async {
      final f = find.widgetWithText(TextFormField, label).first;
      await tester.ensureVisible(f);
      await tester.enterText(f, text);
      await tester.pump();
    }

    /// A button by its text, of any kind (FilledButton.icon is its own class).
    Finder button(String text) => find.ancestor(of: find.text(text), matching: find.byWidgetPredicate((w) => w is ButtonStyleButton));

    Future<void> save() => tap(find.widgetWithText(FilledButton, 'Save'));

    void back() => tester.state<NavigatorState>(find.byType(Navigator).first).pop();

    Future<void> tab(int i) async {
      await tester.tap(find.byType(NavigationDestination).at(i));
      await settle();
    }

    Future<void> more(String item) async {
      await tab(4);
      await tester.scrollUntilVisible(find.text(item), 200, scrollable: find.byType(Scrollable).last);
      await tap(find.text(item));
    }

    Future<void> menu(String action) async {
      // the page's own menu, not a row's
      await tap(find.descendant(of: find.byType(AppBar), matching: find.byTooltip('Actions')));
      await tap(find.text(action).last);
    }

    Future<void> confirmDelete() => tap(find.widgetWithText(FilledButton, 'Delete').last);

    await tester.pumpWidget(appWith(settings: settings, sync: sync, session: session, repo: repo, panel: panel, api: api));
    await settle();

    // ---------------------------------------------------------------- sign in
    await type('Username', 'sadeqzadran');
    await type('Password', 'Sadeq123');
    await tap(button('Sign in'));
    await idle();
    expect(find.byType(NavigationBar), findsOneWidget, reason: 'signed in (${sync.lastError})');
    await accepted('sign in');

    // -------------------------------------------------------------- accounts
    await tab(2);
    await tap(find.byType(FloatingActionButton));
    await type('Account Name', 'Live Test Customer');
    await tap(find.widgetWithText(DropdownButtonFormField<int>, 'Account Type'));
    await tap(find.text('Customer').last);
    await save();
    await accepted('account add');
    expect(find.text('Live Test Customer'), findsWidgets);

    await tap(button('Credit'));
    await type('Amount', '1500');
    await type('Note', 'live credit');
    await save();
    await accepted('transaction add');
    expect(find.text('live credit'), findsWidgets);

    await tap(find.text('live credit'));
    await tap(button('Edit'));
    await type('Amount', '1750');
    await type('Note', 'live credit edited');
    await save();
    await accepted('transaction edit');
    expect(find.text('live credit edited'), findsWidgets);

    await tap(find.text('live credit edited'));
    await tap(button('Delete'));
    await confirmDelete();
    await accepted('transaction delete');
    expect(find.text('live credit edited'), findsNothing);

    await menu('Edit');
    await type('Account Name', 'Live Test Customer Two');
    await save();
    await accepted('account edit');
    expect(find.text('Live Test Customer Two'), findsWidgets);

    await menu('Delete');
    await confirmDelete();
    await accepted('account delete');
    await tab(2);
    expect(find.text('Live Test Customer Two'), findsNothing);

    // -------------------------------------------------------------- expenses
    await more('Expenses');
    await tap(find.byType(FloatingActionButton));
    await type('Amount', '320');
    await type('Description', 'live expense');
    await save();
    await accepted('expense add');
    await tap(find.textContaining('live expense'));
    await type('Amount', '340');
    await type('Description', 'live expense edited');
    await save();
    await accepted('expense edit');
    expect(find.textContaining('live expense edited'), findsWidgets);
    // delete from the row's ⋮ menu
    await tap(find.byTooltip('Actions'));
    await tap(find.text('Delete').last);
    await confirmDelete();
    await accepted('expense delete (row menu)');
    expect(find.textContaining('live expense edited'), findsNothing);
    back();
    await settle();

    // ------------------------------------------------------------- materials
    await more('Materials');
    await tap(find.byType(FloatingActionButton));
    await type('Material', 'Live cable');
    await type('Purchase Price', '100');
    await type('Sale Price', '130');
    await save();
    await accepted('material add');
    await tap(find.text('Live cable'));
    await tap(find.byTooltip('Edit'));
    await type('Material', 'Live cable 2');
    await save();
    await accepted('material edit');
    expect(find.text('Live cable 2'), findsWidgets);

    // a purchase of it, on credit (no account paid from)
    await tap(find.byType(FloatingActionButton));
    await type('Qty', '10');
    await tap(find.text('On credit'));
    await tap(find.text('Vendor'));
    await tap(find.byType(ListTile).last);
    await save();
    await accepted('material purchase add');

    await tap(find.byTooltip('Delete'));
    await confirmDelete();
    await accepted('material delete');
    back();
    await settle();

    // ------------------------------------------------------------- employees
    await more('Employees');
    await tap(find.byType(FloatingActionButton));
    await type('Employee', 'Live worker');
    await type('Daily Wage', '800');
    await save();
    await accepted('employee add');
    await tap(find.text('Live worker'));
    await tap(find.byTooltip('Edit'));
    await type('Employee', 'Live worker 2');
    await save();
    await accepted('employee edit');
    expect(find.text('Live worker 2'), findsWidgets);
    await tap(find.byTooltip('Delete'));
    await confirmDelete();
    await accepted('employee delete');
    back();
    await settle();

    // -------------------------------------------------------------- projects
    await tab(1);
    await tap(find.byType(FloatingActionButton));
    await tap(find.text('New project'));
    await type('Project Name', 'Live project');
    await type('Contract Amount', '50000');
    await type('Location (optional)', 'Khost city, Matun road');
    await tap(find.text('Client'));
    await tap(find.byType(ListTile).last);
    await save();
    await accepted('project add');
    expect(find.text('Live project'), findsWidgets);
    expect(find.text('Khost city, Matun road'), findsWidgets, reason: 'the location is kept');

    await tap(find.text('Live project'));
    await tap(find.byType(Tab).at(1));
    await tap(find.text('Add Expense'));
    await type('Amount', '2000');
    await tap(find.text('Paid From'));
    await tap(find.byType(ListTile).last);
    await save();
    await accepted('project expense add');

    await tap(find.byType(Tab).at(3));
    await tap(find.text('Add payment'));
    await type('Amount', '5000');
    await save();
    await accepted('project payment add');

    await menu('Edit project');
    await type('Project Name', 'Live project 2');
    await save();
    await accepted('project edit');
    expect(find.text('Live project 2'), findsWidgets);

    await menu('Delete');
    await confirmDelete();
    await accepted('project delete');

    // every message, also when all went well
    // ignore: avoid_print
    print('LIVE RESULTS\n${log.join('\n')}');
    sync.stop();
  });
}

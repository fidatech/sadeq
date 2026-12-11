// Renders every screen of the app with the real code, a phone-sized window and a fake server,
// and saves pictures of them in test/goldens/ (flutter test --update-goldens test/screens_test.dart).
// It also checks the offline path: a change made without internet waits, then goes when it is back.
import 'dart:convert';
import 'dart:io';

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:sadeq/data/api.dart';
import 'package:sadeq/data/db.dart';
import 'package:sadeq/data/panel.dart';
import 'package:sadeq/data/repo.dart';
import 'package:sadeq/data/session.dart';
import 'package:sadeq/data/settings.dart';
import 'package:sadeq/data/sync.dart';
import 'package:sadeq/main.dart';
import 'package:sqflite_common_ffi/sqflite_ffi.dart';

/// A stand-in for sadeq.fida.af.
class FakeServer {
  bool online = true;
  final pushed = <Map<String, dynamic>>[];
  int _nextId = 500;

  final _now = DateTime.now().toUtc();
  String _ago(int hours) => _now.subtract(Duration(hours: hours)).toIso8601String();

  late final Map<String, dynamic> _pull = {
    'server_time': _now.toIso8601String(),
    'full': true,
    'currencies': [
      {'id': 1, 'name': 'Afghani', 'code': 'AFN', 'symbol': '؋', 'is_default': 0, 'is_active': 1},
      {'id': 2, 'name': 'US Dollar', 'code': 'USD', 'symbol': r'$', 'is_default': 1, 'is_active': 1},
    ],
    'account_categories': [
      {'id': 1, 'name': 'Client'},
      {'id': 2, 'name': 'Cash'},
      {'id': 3, 'name': 'Employee'},
    ],
    'account_sub_categories': [
      {'id': 1, 'account_category_id': 1, 'name': 'Customer'},
      {'id': 2, 'account_category_id': 1, 'name': 'Saraf'},
      {'id': 3, 'account_category_id': 1, 'name': 'Vendor'},
      {'id': 5, 'account_category_id': 2, 'name': 'Safe'},
      {'id': 13, 'account_category_id': 3, 'name': 'Employee'},
    ],
    'expense_categories': [
      {'id': 1, 'name': 'Office Rent'},
      {'id': 5, 'name': 'Transportation'},
      {'id': 13, 'name': 'Project Materials'},
    ],
    'accounts': [
      _acc(1, 'صندوق اصلي', '#SAFE1', 5, safe: true, bg: '#6BCB77'),
      _acc(2, 'حاجي ګل خان', '#00002', 1, contact: '+93 700 123 456', company: 'Gul Khan Traders', address: 'خوست، افغانستان', bg: '#FF6B6B'),
      _acc(3, 'Ahmadullah Rahmani', 'EMP-001', 13, bg: '#4D96FF'),
      _acc(4, 'Kabul Electric Supply', '#00004', 3, bg: '#9D4EDD'),
      _acc(5, 'زبیح الله', '#00005', 1, bg: '#00C2D1'),
    ],
    'transactions': [
      _tx(1, 1, 1, 250000, 'credit', 'Opening cash', 70),
      _tx(2, 1, 2, 4200, 'credit', 'Opening cash', 70),
      _tx(3, 2, 1, 48000, 'debit', 'د کېبل پیرود', 30),
      _tx(4, 2, 1, 20000, 'credit', 'لومړۍ قسط', 5),
      _tx(5, 3, 1, 15000, 'debit', 'Salary advance', 3),
      _tx(6, 4, 2, 1250, 'debit', 'Transformer parts', 2),
      _tx(7, 5, 1, 7500, 'credit', null, 1),
      _tx(8, 1, 1, 3500, 'credit', 'Expense Payment', 1, table: 'expenses'),
    ],
    'expenses': [
      {'id': 1, 'uuid': null, 'expense_type': 'company', 'expense_category_id': 1, 'currency_id': 1, 'amount': '3500.00', 'expense_date': _ago(24).substring(0, 10), 'description': 'December rent', 'status': 'approved', 'created_at': _ago(24), 'updated_at': _ago(24)},
      {'id': 2, 'uuid': null, 'expense_type': 'project', 'expense_category_id': 13, 'project_id': 1, 'paid_from_account_id': 1, 'currency_id': 1, 'amount': '12800.00', 'expense_date': _ago(48).substring(0, 10), 'description': 'Wire and breakers', 'status': 'approved', 'created_at': _ago(48), 'updated_at': _ago(48)},
    ],
    'tables': {
      'projects': [
        {'id': 1, 'name': 'Khost substation wiring', 'code': 'PRJ-2611', 'client_account_id': 2, 'start_date': '2026-11-01', 'end_date': null, 'status': 'in_progress',
         'currency_id': 1, 'contract_amount': '450000.00', 'total_expenses': '12800.00', 'total_profit': '0.00', 'description': 'Main panel and 400 m of cable'},
        {'id': 2, 'name': 'Matun clinic lighting', 'code': 'PRJ-2610', 'client_account_id': 5, 'start_date': '2026-10-05', 'end_date': '2026-11-20', 'status': 'completed',
         'currency_id': 1, 'contract_amount': '120000.00', 'total_expenses': '70000.00', 'total_profit': '50000.00', 'description': null},
      ],
      'project_employee': [
        {'id': 1, 'project_id': 1, 'employee_id': 1, 'role': 'Electrician', 'share_weight': 2, 'is_lead': 1},
        {'id': 2, 'project_id': 1, 'employee_id': 2, 'role': 'Helper', 'share_weight': 1, 'is_lead': 0},
      ],
      'project_profit_share_details': [
        {'id': 1, 'project_id': 2, 'employee_id': 1, 'share_weight': 2, 'share_percent': '10.00', 'amount': '5000.00'},
      ],
      'materials': [
        {'id': 1, 'name': 'Copper cable 10 mm', 'unit': 'm', 'purchase_price': '95.00', 'sale_price': '120.00', 'currency_id': 1, 'available_items': '600.00', 'description': null, 'is_active': 1},
        {'id': 2, 'name': 'Breaker 63A', 'unit': 'pcs', 'purchase_price': '850.00', 'sale_price': '1100.00', 'currency_id': 1, 'available_items': '0.00', 'description': null, 'is_active': 1},
      ],
      'employees': [
        {'id': 1, 'name': 'Ahmadullah Rahmani', 'phone': '+93 700 111 222', 'position': 'Electrician', 'salary_type': 'daily', 'daily_wage': '900.00', 'monthly_salary': null, 'joining_date': '2025-04-01', 'account_id': 3, 'is_active': 1},
        {'id': 2, 'name': 'Gul Agha', 'phone': null, 'position': 'Helper', 'salary_type': 'monthly', 'daily_wage': null, 'monthly_salary': '15000.00', 'joining_date': null, 'account_id': null, 'is_active': 1},
      ],
      'salary_payments': [
        {'id': 1, 'employee_id': 1, 'payment_date': '2026-11-21', 'present_days': 24, 'half_days': 1, 'absent_days': 1, 'salary_amount': '22050.00', 'month': '8', 'year': '1405'},
      ],
      'project_materials': [
        {'id': 1, 'project_id': 1, 'material_id': 1, 'quantity': '400.00', 'unit_price': '95.00', 'currency_id': 1, 'total_cost': '38000.00', 'created_at': _ago(72)},
      ],
      'project_payments': [
        {'id': 1, 'project_id': 1, 'client_account_id': 2, 'employee_id': null, 'currency_id': 1, 'amount': '20000.00', 'payment_date': _ago(5).substring(0, 10), 'note': 'لومړۍ قسط'},
        {'id': 2, 'project_id': 2, 'client_account_id': 5, 'employee_id': null, 'currency_id': 1, 'amount': '120000.00', 'payment_date': '2026-11-20', 'note': null},
      ],
      'material_purchases': [
        {'id': 1, 'material_id': 1, 'quantity': '1000.00', 'purchase_price': '95.00', 'sale_price': '120.00', 'total_cost': '95000.00', 'currency_id': 1,
         'vendor_account_id': 4, 'paid_from_account_id': 1, 'project_id': null, 'purchase_date': _ago(100).substring(0, 10), 'notes': null, 'payment_status': 'paid'},
      ],
      'employee_attendances': [
        {'id': 1, 'employee_id': 1, 'date': _now.toLocal().toIso8601String().substring(0, 10), 'status': 'present', 'project_id': 1},
      ],
    },
    'company': {'name': 'Sadeq Zadran Electric Company', 'logo': 'https://sadeq.fida.af/images/logo.png', 'contact': '+93 799 000 000', 'address': 'Khost, Afghanistan'},
    'ids': {
      'accounts': [1, 2, 3, 4, 5],
      'transactions': [1, 2, 3, 4, 5, 6, 7, 8],
      'expenses': [1, 2],
      'projects': [1, 2], 'project_employee': [1, 2], 'project_profit_share_details': [1], 'materials': [1, 2], 'employees': [1, 2],
      'salary_payments': [1], 'project_materials': [1], 'project_payments': [1, 2], 'material_purchases': [1], 'employee_attendances': [1],
    },
  };

  static Map<String, dynamic> _acc(int id, String name, String code, int sub, {bool safe = false, String? contact, String? company, String? address, String? bg}) => {
        'id': id, 'uuid': null, 'name': name, 'code': code, 'contact': contact, 'address': address, 'company': company,
        'account_sub_category_id': sub, 'is_active': 1, 'is_safe': safe ? 1 : 0, 'profile_bg': bg,
        'created_at': '2026-11-01T08:00:00.000000Z', 'updated_at': '2026-11-01T08:00:00.000000Z',
      };

  Map<String, dynamic> _tx(int id, int account, int currency, double amount, String type, String? note, int hoursAgo, {String? table}) => {
        'id': id, 'uuid': null, 'account_id': account, 'currency_id': currency, 'amount': amount.toStringAsFixed(2),
        'transaction_type': type, 'is_cash': 0, 'note': note, 'table_name': table, 'table_row_id': table == null ? null : 1,
        'created_by': 1, 'created_at': _ago(hoursAgo), 'updated_at': _ago(hoursAgo),
      };

  late final client = MockClient((request) async {
    if (!online) throw const SocketException('no internet');
    final path = request.url.path;
    Map<String, dynamic> body = {};
    if (path.endsWith('images/logo.png')) {
      return http.Response.bytes(File('assets/images/icon.png').readAsBytesSync(), 200, headers: {'content-type': 'image/png'});
    }
    if (path.endsWith('/web')) {
      body = {'month': 9, 'year': 1405, 'data': [
        {'employee_id': 1, 'employee_name': 'Ahmadullah Rahmani', 'salary_type': 'daily', 'present_days': 18, 'half_days': 1, 'absent_days': 0, 'salary_amount': 16650, 'is_paid': false, 'employee_account_id': 3},
        {'employee_id': 2, 'employee_name': 'Gul Agha', 'salary_type': 'monthly', 'present_days': 19, 'half_days': 0, 'absent_days': 0, 'salary_amount': 15000, 'is_paid': true, 'employee_account_id': null},
      ]};
    } else if (path.endsWith('auth/login')) {
      body = {'token': 'test-token', 'user': _user};
    } else if (path.endsWith('auth/me')) {
      body = {'user': _user};
    } else if (path.endsWith('sync/pull')) {
      body = _pull;
    } else if (path.endsWith('sync/push')) {
      final ops = (jsonDecode(request.body)['ops'] as List).cast<Map<String, dynamic>>();
      pushed.addAll(ops);
      body = {'results': [for (final op in ops) {'uuid': op['uuid'], 'status': 'ok', 'id': _nextId++}]};
    }
    return http.Response(jsonEncode(body), 200, headers: {'content-type': 'application/json; charset=utf-8'});
  });

  final _user = {
    'id': 1, 'name': 'Sadeq Zadran', 'username': 'sadeqzadran',
    'permissions': ['view dashboard', 'view customers', 'create customers', 'view transactions', 'create transactions', 'update transactions', 'delete transactions'],
    'company': {'name': 'Sadeq Zadran Electric Company', 'address': 'Khost, Afghanistan', 'logo': null},
  };
}

Future<void> _loadFonts() async {
  Future<ByteData> file(String path) async => ByteData.sublistView(await File(path).readAsBytes());
  final kufi = FontLoader('NotoKufi')
    ..addFont(file('assets/fonts/NotoKufiArabic_400Regular.ttf'))
    ..addFont(file('assets/fonts/NotoKufiArabic_600SemiBold.ttf'))
    ..addFont(file('assets/fonts/NotoKufiArabic_700Bold.ttf'));
  await kufi.load();
  final roboto = FontLoader('Roboto')
    ..addFont(file('test/fonts/Roboto_400Regular.ttf'))
    ..addFont(file('test/fonts/Roboto_700Bold.ttf'));
  await roboto.load();
  final root = Platform.environment['FLUTTER_ROOT'];
  if (root != null) {
    final icons = FontLoader('MaterialIcons')..addFont(file('$root/bin/cache/artifacts/material_fonts/MaterialIcons-Regular.otf'));
    await icons.load();
  }
}

void main() {
  late FakeServer server;
  late AppSettings settings;
  late SyncService sync;
  late Session session;
  late Repo repo;
  late PanelStore panel;
  late Api api;

  /// Lets the database answer (real time), then draws (fake time); a few rounds.
  Future<void> settle(WidgetTester tester) async {
    // no pumpAndSettle: a spinner would keep it waiting for ever
    for (var i = 0; i < 6; i++) {
      await tester.runAsync(() => Future<void>.delayed(const Duration(milliseconds: 120)));
      await tester.pump(const Duration(milliseconds: 100));
    }
    await tester.pump(const Duration(milliseconds: 400));
  }

  setUpAll(() async {
    sqfliteFfiInit();
    databaseFactory = databaseFactoryFfi;
    await _loadFonts();
  });

  Future<void> boot(WidgetTester tester, String lang) async {
    FlutterSecureStorage.setMockInitialValues({});
    // the phone says it has Wi-Fi
    final messenger = tester.binding.defaultBinaryMessenger;
    messenger.setMockStreamHandler(const EventChannel('dev.fluttercommunity.plus/connectivity_status'),
        MockStreamHandler.inline(onListen: (args, sink) => sink.success(['wifi'])));
    messenger.setMockMethodCallHandler(const MethodChannel('dev.fluttercommunity.plus/connectivity'), (call) async => ['wifi']);
    server = FakeServer();
    // the database works with real time, outside the test's fake clock
    await tester.runAsync(() async {
      final dbPath = await getDatabasesPath();
      final dbFile = File('$dbPath/sadeq_$lang.db');
      if (dbFile.existsSync()) dbFile.deleteSync();
      final db = await AppDb.open(name: 'sadeq_$lang.db');
      await db.setMeta('language', lang);
      settings = await AppSettings.load(db);
      api = Api(client: server.client);
      repo = Repo(db);
      panel = PanelStore(db);
      sync = SyncService(db, api, repo);
      session = Session(db, api, sync);
      await session.restore();
    });
    tester.view.physicalSize = const Size(1080, 2340);
    tester.view.devicePixelRatio = 3;
    await tester.pumpWidget(appWith(settings: settings, sync: sync, session: session, repo: repo, panel: panel, api: api));
    await settle(tester);
  }

  void back(WidgetTester tester) => tester.state<NavigatorState>(find.byType(Navigator).first).pop();

  Future<void> signIn(WidgetTester tester) async {
    await tester.runAsync(() => session.signIn('sadeqzadran', 'secret'));
    await settle(tester);
  }

  Future<void> shot(WidgetTester tester, String name) async {
    await settle(tester);
    await expectLater(find.byType(MaterialApp), matchesGoldenFile('goldens/$name.png'));
  }

  Future<void> tab(WidgetTester tester, int index) async {
    await tester.tap(find.byType(NavigationDestination).at(index));
    await settle(tester);
  }

  tearDown(() {
    sync.stop();
  });

  testWidgets('Pashto: every screen', timeout: const Timeout(Duration(minutes: 4)), (tester) async {
    await boot(tester, 'ps');
    await shot(tester, '01_login_ps');
    await signIn(tester);
    await shot(tester, '02_dashboard_ps');

    await tab(tester, 2);
    await shot(tester, '03_accounts_ps');
    await tester.tap(find.text('حاجي ګل خان'));
    await settle(tester);
    await shot(tester, '04_account_ps');
    await tester.tap(find.ancestor(of: find.text('کریډیټ'), matching: find.byWidgetPredicate((w) => w is FilledButton)).first);
    await settle(tester);
    await shot(tester, '05_transaction_form_ps');
    back(tester);
    await settle(tester);
    back(tester);
    await settle(tester);

    await tab(tester, 3);
    await tester.tap(find.byType(ChoiceChip).at(3));
    await settle(tester);
    await shot(tester, '06_transactions_ps');
    await tester.tap(find.text('د کېبل پیرود').first);
    await settle(tester);
    await shot(tester, '07_transaction_sheet_ps');
    await tester.tapAt(const Offset(20, 40));
    await settle(tester);

    // projects
    await tab(tester, 1);
    await shot(tester, '20_projects_ps');
    await tester.tap(find.text('Khost substation wiring'));
    await settle(tester);
    await shot(tester, '21_project_overview_ps');
    for (final (i, name) in [(1, '22_project_expenses_ps'), (2, '23_project_materials_ps'), (3, '24_project_payments_ps'), (4, '25_project_employees_ps'), (5, '26_project_attendance_ps')]) {
      await tester.tap(find.byType(Tab).at(i));
      await settle(tester);
      await shot(tester, name);
    }
    await tester.tap(find.byType(Tab).at(2));
    await settle(tester);
    await tester.tap(find.text('مواد اضافه کړئ'));
    await settle(tester);
    await shot(tester, '27_project_material_form_ps');
    back(tester);
    await settle(tester);
    back(tester);
    await settle(tester);
    await tester.tap(find.byType(FloatingActionButton));
    await settle(tester);
    await shot(tester, '28_project_form_ps');
    back(tester);
    await settle(tester);

    // the modules in More
    Future<void> open(String key, String name) async {
      await tab(tester, 4);
      await tester.scrollUntilVisible(find.text(key), 200, scrollable: find.byType(Scrollable).last);
      await tester.tap(find.text(key));
      await settle(tester);
      await shot(tester, name);
    }

    await open('لګښتونه', '08_expenses_ps');
    back(tester);
    await settle(tester);
    await open('مواد', '30_materials_ps');
    await tester.tap(find.text('Copper cable 10 mm'));
    await settle(tester);
    await shot(tester, '31_material_ps');
    back(tester);
    await settle(tester);
    back(tester);
    await settle(tester);
    await open('د موادو پېرود', '32_purchases_ps');
    await tester.tap(find.byType(FloatingActionButton));
    await settle(tester);
    await shot(tester, '33_purchase_form_ps');
    back(tester);
    await settle(tester);
    back(tester);
    await settle(tester);
    await open('کارکوونکي', '34_employees_ps');
    await tester.tap(find.text('Ahmadullah Rahmani'));
    await settle(tester);
    await shot(tester, '35_employee_ps');
    back(tester);
    await settle(tester);
    back(tester);
    await settle(tester);
    await open('حاضري', '36_attendance_ps');
    back(tester);
    await settle(tester);
    await open('معاشونه', '37_payroll_ps');
    back(tester);
    await settle(tester);
    await open('راپورونه', '38_reports_ps');
    await tester.tap(find.text('پوروال').first);
    await settle(tester);
    await shot(tester, '39_debtors_ps');
    back(tester);
    await settle(tester);
    back(tester);
    await settle(tester);

    await tab(tester, 4);
    await shot(tester, '10_more_ps');
  });

  testWidgets('English: offline change waits, then is sent', timeout: const Timeout(Duration(minutes: 4)), (tester) async {
    await boot(tester, 'en');
    await signIn(tester);

    // no internet: a new transaction stays on the phone
    server.online = false;
    final key = await tester.runAsync(() => repo.createTransaction(accountKey: 'id:2', currencyId: 1, amount: 9000, type: 'credit', isCash: true, note: 'Paid at the site'));
    await tester.runAsync(() => sync.sendSoon(key!));
    await settle(tester);
    expect(sync.pending, 1);
    expect(server.pushed, isEmpty);
    await shot(tester, '11_dashboard_offline_en');

    await tab(tester, 3);
    await shot(tester, '12_transactions_offline_en');
    await tester.tap(find.byType(NavigationDestination).at(4));
    await settle(tester);
    await tester.scrollUntilVisible(find.text('Waiting to send'), 200, scrollable: find.byType(Scrollable).last);
    await tester.tap(find.text('Waiting to send'));
    await settle(tester);
    await shot(tester, '13_sync_waiting_en');

    // internet is back
    server.online = true;
    await tester.runAsync(() => sync.syncNow());
    await settle(tester);
    expect(sync.pending, 0);
    expect(server.pushed.single['type'], 'transaction.create');
    expect(server.pushed.single['data']['account_id'], 2);
    final sent = await tester.runAsync(() => repo.transactions(accountKey: 'id:2'));
    expect(sent!.where((t) => t.pending), isEmpty);
    back(tester);
    await settle(tester);
    await tab(tester, 0);
    await shot(tester, '14_dashboard_en');
  });
}

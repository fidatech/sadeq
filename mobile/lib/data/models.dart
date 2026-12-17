/// Rows of the phone's database, as the screens use them.
library;

import 'package:characters/characters.dart';

int _i(Object? v) => v is int ? v : int.tryParse('$v') ?? 0;
double _d(Object? v) => v is num ? v.toDouble() : double.tryParse('$v') ?? 0;
bool _b(Object? v) => v == 1 || v == true || v == '1';

class Currency {
  Currency(this.id, this.code, this.name, this.symbol, this.isDefault, [this.rate = 1]);
  final int id;
  final String code;
  final String name;
  final String symbol;
  final bool isDefault;

  /// Units of this currency for 1 of the base currency (the website's exchange rate).
  final double rate;

  factory Currency.fromRow(Map<String, Object?> r) => Currency(_i(r['id']), '${r['code'] ?? ''}', '${r['name'] ?? ''}', '${r['symbol'] ?? ''}',
      _b(r['is_default']), (double.tryParse('${r['exchange_rate'] ?? ''}') ?? 1) <= 0 ? 1 : double.tryParse('${r['exchange_rate'] ?? ''}') ?? 1);
}

class NamedItem {
  NamedItem(this.id, this.name, [this.parentId]);
  final int id;
  final String name;
  final int? parentId;
}

class Account {
  /// Main cash (1) and Purchases (2): the system uses them, so they are never deleted.
  static const protectedIds = {1, 2};
  bool get isProtected => protectedIds.contains(id);

  Account({
    required this.key,
    this.id,
    required this.name,
    required this.code,
    this.contact,
    this.address,
    this.company,
    this.subCategoryId,
    this.subCategory,
    this.category,
    this.isSafe = false,
    this.profileBg,
    this.pending = false,
  });

  final String key;
  final int? id;
  final String name;
  final String code;
  final String? contact;
  final String? address;
  final String? company;
  final int? subCategoryId;
  final String? subCategory;
  final String? category;
  final bool isSafe;
  final String? profileBg;
  final bool pending;

  /// Two letters for the avatar: from the code when it starts with letters (EMP-001 → EM), else from the name.
  String get initials {
    final c = code.replaceAll(RegExp(r'[^A-Za-z]'), '');
    if (code.isNotEmpty && RegExp(r'^#?[A-Za-z]').hasMatch(code) && c.length >= 2) return c.substring(0, 2).toUpperCase();
    final words = name.trim().split(RegExp(r'\s+')).where((w) => w.isNotEmpty).toList();
    if (words.isEmpty) return '?';
    if (words.length == 1) return words.first.characters.take(2).toString().toUpperCase();
    return (words[0].characters.first + words[1].characters.first).toUpperCase();
  }

  factory Account.fromRow(Map<String, Object?> r) => Account(
        key: '${r['key']}',
        id: r['id'] == null ? null : _i(r['id']),
        name: '${r['name'] ?? ''}',
        code: '${r['code'] ?? ''}',
        contact: r['contact'] as String?,
        address: r['address'] as String?,
        company: r['company'] as String?,
        subCategoryId: r['sub_category_id'] == null ? null : _i(r['sub_category_id']),
        subCategory: r['sub_category'] as String?,
        category: r['category'] as String?,
        isSafe: _b(r['is_safe']),
        profileBg: r['profile_bg'] as String?,
        pending: _b(r['pending']),
      );
}

class Txn {
  Txn({
    required this.key,
    this.id,
    required this.accountKey,
    required this.accountName,
    required this.accountCode,
    this.accountBg,
    required this.currencyId,
    required this.currencyCode,
    required this.amount,
    required this.type,
    required this.isCash,
    this.note,
    this.tableName,
    required this.createdAt,
    this.pending = false,
  });

  final String key;
  final int? id;
  final String accountKey;
  final String accountName;
  final String accountCode;
  final String? accountBg;
  final int currencyId;
  final String currencyCode;
  final double amount;
  final String type;
  final bool isCash;
  final String? note;
  final String? tableName;
  final DateTime createdAt;
  final bool pending;

  bool get isCredit => type == 'credit';

  /// Entered by hand (not part of an expense, a project or a payroll), so it can change in the app.
  bool get editable => tableName == null || tableName!.isEmpty;

  factory Txn.fromRow(Map<String, Object?> r) => Txn(
        key: '${r['key']}',
        id: r['id'] == null ? null : _i(r['id']),
        accountKey: '${r['account_key']}',
        accountName: '${r['account_name'] ?? '?'}',
        accountCode: '${r['account_code'] ?? ''}',
        accountBg: r['account_bg'] as String?,
        currencyId: _i(r['currency_id']),
        currencyCode: '${r['currency_code'] ?? ''}',
        amount: _d(r['amount']),
        type: '${r['type']}',
        isCash: _b(r['is_cash']),
        note: r['note'] as String?,
        tableName: r['table_name'] as String?,
        createdAt: DateTime.tryParse('${r['created_at']}')?.toLocal() ?? DateTime.now(),
        pending: _b(r['pending']),
      );
}

class Expense {
  Expense({
    required this.key,
    required this.type,
    this.category,
    this.categoryId,
    required this.amount,
    required this.currencyCode,
    required this.date,
    this.description,
    this.pending = false,
  });

  final String key;
  final String type;
  final String? category;
  final int? categoryId;
  final double amount;
  final String currencyCode;
  final DateTime date;
  final String? description;
  final bool pending;

  factory Expense.fromRow(Map<String, Object?> r) => Expense(
        key: '${r['key']}',
        type: '${r['expense_type']}',
        category: r['category'] as String?,
        categoryId: r['category_id'] == null ? null : _i(r['category_id']),
        amount: _d(r['amount']),
        currencyCode: '${r['currency_code'] ?? ''}',
        date: DateTime.tryParse('${r['expense_date']}') ?? DateTime.now(),
        description: r['description'] as String?,
        pending: _b(r['pending']),
      );
}

/// credit, debit and balance (credit − debit) of one currency.
class Totals {
  Totals(this.currencyCode, this.credit, this.debit);
  final String currencyCode;
  final double credit;
  final double debit;
  double get balance => credit - debit;
}

/// A change waiting in the outbox (or refused by the server).
class OutboxItem {
  OutboxItem(this.seq, this.uuid, this.type, this.state, this.message, this.createdAt, this.summary);
  final int seq;
  final String uuid;
  final String type;
  final String state;
  final String? message;
  final DateTime createdAt;
  final String summary;
}

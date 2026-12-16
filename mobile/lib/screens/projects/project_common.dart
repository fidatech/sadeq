import 'package:flutter/material.dart';

import '../../data/models.dart';
import '../../data/panel.dart';
import '../../l10n.dart';
import '../../theme.dart';
import '../../widgets/forms.dart';

const projectStatuses = ['pending', 'in_progress', 'completed', 'cancelled'];

Color statusColor(String status) => switch (status) {
      'completed' => AppColors.credit,
      'in_progress' => AppColors.primary,
      'cancelled' => AppColors.debit,
      _ => AppColors.warning,
    };

class StatusTag extends StatelessWidget {
  const StatusTag(this.status, {super.key});
  final String status;

  @override
  Widget build(BuildContext context) => Tag(t(context, projectStatuses.contains(status) ? status : 'pending'), statusColor(status));
}

/// What the project pages show, worked out from the phone's tables.
///
/// All money is in the project's currency (amounts in another currency count at its rate), the same
/// way the website works it out (Project::financials):
///   received = payments, remaining = contract − received,
///   expenses = materials + other expenses, profit = contract − expenses, cash = received − expenses.
class ProjectFacts {
  ProjectFacts(this.project, this.payments, this.materials, this.client, this.currency, {this.other, this.currencies = const {}});
  final R project;
  final List<R> payments;
  final List<R> materials;
  final Account? client;
  final Currency? currency;

  /// The project's other expenses: (amount, currency id). Null on lists, which use the server's total.
  final List<(double, int?)>? other;
  final Map<int, Currency> currencies;

  double _in(double amount, int? currencyId) {
    final from = currencies[currencyId]?.rate ?? 1;
    final to = currency?.rate ?? 1;
    return currencyId == null || currencyId == currency?.id ? amount : amount / from * to;
  }

  double get contract => project.n('contract_amount');
  double get received => payments.fold(0, (s, p) => s + _in(p.n('amount'), p.i('currency_id')));
  double get remaining => contract - received;
  double get materialsCost => materials.fold(0, (s, m) => s + _in(m.n('total_cost'), m.i('currency_id')));
  double get otherCost => other?.fold<double>(0, (s, e) => s + _in(e.$1, e.$2)) ?? (project.n('total_expenses') - materialsCost);
  double get expenses => other == null ? project.n('total_expenses') : materialsCost + otherCost;
  double get profit => contract - expenses;
  double get cash => received - expenses;
  double get progress => contract <= 0 ? 0 : (received / contract).clamp(0, 1).toDouble();
  String get code => currency?.code ?? '';
}

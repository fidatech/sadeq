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
class ProjectFacts {
  ProjectFacts(this.project, this.payments, this.materials, this.client, this.currency);
  final R project;
  final List<R> payments;
  final List<R> materials;
  final Account? client;
  final Currency? currency;

  double get contract => project.n('contract_amount');
  double get received => payments.fold(0, (s, p) => s + p.n('amount'));
  double get remaining => contract - received;
  double get expenses => project.n('total_expenses');
  double get materialsCost => materials.fold(0, (s, m) => s + m.n('total_cost'));
  // as the website: profit counts once the project is completed
  double get profit => project.s('status') == 'completed' ? contract - expenses : 0;
  double get progress => contract <= 0 ? 0 : (received / contract).clamp(0, 1).toDouble();
  String get code => currency?.code ?? '';
}

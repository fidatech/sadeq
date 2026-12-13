import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

import '../data/settings.dart';
import '../l10n.dart';
import '../shamsi.dart';
import '../theme.dart';

/// A month calendar in Shamsi (solar Hijri): the week starts on Saturday, as in Afghanistan.
Future<DateTime?> showShamsiDatePicker(BuildContext context, {required DateTime initial}) {
  return showDialog<DateTime>(context: context, builder: (_) => _ShamsiPicker(initial: initial));
}

class _ShamsiPicker extends StatefulWidget {
  const _ShamsiPicker({required this.initial});
  final DateTime initial;

  @override
  State<_ShamsiPicker> createState() => _ShamsiPickerState();
}

class _ShamsiPickerState extends State<_ShamsiPicker> {
  late (int, int, int) _selected = toShamsi(widget.initial);
  late int _year = _selected.$1;
  late int _month = _selected.$2;

  static const _weekdays = {
    'fa': ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'],
    'ps': ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'],
    'en': ['Sa', 'Su', 'Mo', 'Tu', 'We', 'Th', 'Fr'],
  };

  void _shift(int months) => setState(() {
        var m = _month + months, y = _year;
        while (m < 1) {
          m += 12;
          y--;
        }
        while (m > 12) {
          m -= 12;
          y++;
        }
        _month = m;
        _year = y;
      });

  @override
  Widget build(BuildContext context) {
    final lang = context.read<AppSettings>().language;
    final months = shamsiMonths[lang] ?? shamsiMonths['fa']!;
    final today = toShamsi(DateTime.now());
    // Saturday = 0
    final lead = (fromShamsi(_year, _month, 1).weekday + 1) % 7;
    final days = shamsiMonthLength(_year, _month);
    final rtl = Directionality.of(context) == TextDirection.rtl;

    Widget day(int d) {
      final selected = _selected == (_year, _month, d);
      final isToday = today == (_year, _month, d);
      return Padding(
        padding: const EdgeInsets.all(2),
        child: Material(
          color: selected ? AppColors.primary : Colors.transparent,
          shape: CircleBorder(side: isToday && !selected ? const BorderSide(color: AppColors.primary) : BorderSide.none),
          child: InkWell(
            customBorder: const CircleBorder(),
            onTap: () => setState(() => _selected = (_year, _month, d)),
            child: Center(
              child: Text('$d',
                  style: TextStyle(fontSize: 15, fontWeight: selected || isToday ? FontWeight.w700 : FontWeight.w500, color: selected ? Colors.white : AppColors.heading)),
            ),
          ),
        ),
      );
    }

    final s = _selected;
    return Dialog(
      insetPadding: const EdgeInsets.symmetric(horizontal: 20, vertical: 24),
      child: ConstrainedBox(
        constraints: const BoxConstraints(maxWidth: 380),
        child: Padding(
          padding: const EdgeInsets.fromLTRB(16, 18, 16, 8),
          child: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            Text('${s.$3} ${months[s.$2 - 1]} ${s.$1}', style: Theme.of(context).textTheme.headlineSmall),
            const SizedBox(height: 10),
            Row(children: [
              IconButton(tooltip: t(context, 'previous_month'), onPressed: () => _shift(-1), icon: Icon(rtl ? Icons.chevron_right : Icons.chevron_left)),
              Expanded(
                child: Text('${months[_month - 1]} $_year', textAlign: TextAlign.center, style: Theme.of(context).textTheme.titleMedium),
              ),
              IconButton(tooltip: t(context, 'next_month'), onPressed: () => _shift(1), icon: Icon(rtl ? Icons.chevron_left : Icons.chevron_right)),
            ]),
            const SizedBox(height: 4),
            Row(children: [
              for (final w in _weekdays[lang] ?? _weekdays['fa']!)
                Expanded(child: Text(w, textAlign: TextAlign.center, style: const TextStyle(fontSize: 13, color: AppColors.muted, fontWeight: FontWeight.w600))),
            ]),
            const SizedBox(height: 4),
            GridView.count(
              crossAxisCount: 7,
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              children: [for (var i = 0; i < lead; i++) const SizedBox.shrink(), for (var d = 1; d <= days; d++) day(d)],
            ),
            Row(children: [
              TextButton(
                onPressed: () => setState(() {
                  _selected = today;
                  _year = today.$1;
                  _month = today.$2;
                }),
                child: Text(t(context, 'today')),
              ),
              const Spacer(),
              TextButton(onPressed: () => Navigator.pop(context), child: Text(t(context, 'cancel'))),
              FilledButton(
                style: FilledButton.styleFrom(minimumSize: const Size(80, 44)),
                onPressed: () => Navigator.pop(context, fromShamsi(s.$1, s.$2, s.$3)),
                child: Text(t(context, 'ok')),
              ),
            ]),
          ]),
        ),
      ),
    );
  }
}

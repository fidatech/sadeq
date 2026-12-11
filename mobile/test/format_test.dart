import 'package:flutter_test/flutter_test.dart';
import 'package:sadeq/l10n.dart';
import 'package:sadeq/widgets/common.dart';

void main() {
  test('amounts keep Latin digits and their currency', () {
    expect(money(12500.5, 'AFN'), '12,500.5 AFN');
    expect(money(-3), '-3');
  });

  test('every language has its words, with English as the fallback', () {
    expect(tr('ps', 'save'), 'ثبت');
    expect(tr('fa', 'save'), 'ذخیره');
    expect(tr('en', 'pending_count', {'n': 3}), '3 change(s) waiting for internet');
    expect(tr('ps', 'unknown_key'), 'unknown_key');
  });
}

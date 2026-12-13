/// The solar Hijri (Shamsi) calendar used in Afghanistan, for payroll months.
/// Conversion after the jalaali algorithm (Borkowski), valid for 1300–1600.
library;

const _breaks = [-61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210, 1635, 2060, 2097, 2192, 2262, 2324, 2394, 2456, 3178];

int _div(int a, int b) => a ~/ b;
int _mod(int a, int b) => a - _div(a, b) * b;

(int leap, int gy, int march) _cal(int jy) {
  var bl = _breaks.length, gy = jy + 621, leapJ = -14, jp = _breaks[0], jm = 0, jump = 0;
  for (var i = 1; i < bl; i++) {
    jm = _breaks[i];
    jump = jm - jp;
    if (jy < jm) break;
    leapJ = leapJ + _div(jump, 33) * 8 + _div(_mod(jump, 33), 4);
    jp = jm;
  }
  var n = jy - jp;
  leapJ = leapJ + _div(n, 33) * 8 + _div(_mod(n, 33) + 3, 4);
  if (_mod(jump, 33) == 4 && jump - n == 4) leapJ += 1;
  final leapG = _div(gy, 4) - _div((_div(gy, 100) + 1) * 3, 4) - 150;
  final march = 20 + leapJ - leapG;
  if (jump - n < 6) n = n - jump + _div(jump + 4, 33) * 33;
  var leap = _mod(_mod(n + 1, 33) - 1, 4);
  if (leap == -1) leap = 4;
  return (leap, gy, march);
}

int _g2d(int gy, int gm, int gd) {
  var d = _div((gy + _div(gm - 8, 6) + 100100) * 1461, 4) + _div(153 * _mod(gm + 9, 12) + 2, 5) + gd - 34840408;
  return d - _div(_div(gy + 100100 + _div(gm - 8, 6), 100) * 3, 4) + 752;
}

/// Shamsi (year, month, day) of a Gregorian date.
(int, int, int) toShamsi(DateTime date) {
  var jy = date.year - 621;
  final r = _cal(jy);
  final jdn1f = _g2d(r.$2, 3, r.$3);
  var k = _g2d(date.year, date.month, date.day) - jdn1f;
  if (k >= 0) {
    if (k <= 185) return (jy, 1 + _div(k, 31), _mod(k, 31) + 1);
    k -= 186;
  } else {
    jy -= 1;
    k += 179;
    if (r.$1 == 1) k += 1;
  }
  return (jy, 7 + _div(k, 30), _mod(k, 30) + 1);
}

const shamsiMonths = {
  'fa': ['حمل', 'ثور', 'جوزا', 'سرطان', 'اسد', 'سنبله', 'میزان', 'عقرب', 'قوس', 'جدی', 'دلو', 'حوت'],
  'ps': ['وری', 'غویی', 'غبرګولی', 'چنګاښ', 'زمری', 'وږی', 'تله', 'لړم', 'لیندۍ', 'مرغومی', 'سلواغه', 'کب'],
  'en': ['Hamal', 'Sawr', 'Jawza', 'Saratan', 'Asad', 'Sunbula', 'Mizan', 'Aqrab', 'Qaws', 'Jadi', 'Dalw', 'Hut'],
};

/// Gregorian date of a Shamsi (year, month, day).
DateTime fromShamsi(int jy, int jm, int jd) {
  final r = _cal(jy);
  final jdn = _g2d(r.$2, 3, r.$3) + (jm - 1) * 31 - _div(jm, 7) * (jm - 7) + jd - 1;
  // Julian day number to Gregorian
  var j = 4 * jdn + 139361631;
  j = j + _div(_div(4 * jdn + 183187720, 146097) * 3, 4) * 4 - 3908;
  final i = _div(_mod(j, 1461), 4) * 5 + 308;
  final gd = _div(_mod(i, 153), 5) + 1;
  final gm = _mod(_div(i, 153), 12) + 1;
  final gy = _div(j, 1461) - 100100 + _div(8 - gm, 6);
  return DateTime(gy, gm, gd);
}

bool isShamsiLeap(int jy) => _cal(jy).$1 == 0;

int shamsiMonthLength(int jy, int jm) => jm <= 6 ? 31 : (jm <= 11 ? 30 : (isShamsiLeap(jy) ? 30 : 29));

String _two(int n) => n.toString().padLeft(2, '0');

/// 1405/09/22
String shamsiText(DateTime d) {
  final (y, m, day) = toShamsi(d);
  return '$y/${_two(m)}/${_two(day)}';
}

/// The first day of the Shamsi month a date is in.
DateTime shamsiMonthStart(DateTime d) {
  final (y, m, _) = toShamsi(d);
  return fromShamsi(y, m, 1);
}

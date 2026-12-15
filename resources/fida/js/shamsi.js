/*
 * Shamsi (solar Hijri) dates for the whole panel, as used in Afghanistan.
 *
 * 1. Every date shown on a page (2026-12-13, 2026-12-13 10:30, 2026-12-13T10:30:00Z, 13 Dec 2026,
 *    Dec 13, 2026) is shown as 1405/09/22, also in tables filled later (DataTables, ajax): a
 *    MutationObserver converts new text as it arrives. Mark an element with data-no-shamsi to keep it.
 * 2. Every <input type="date"> gets a Shamsi calendar. The input itself stays in the form (hidden) and
 *    keeps the Gregorian yyyy-mm-dd the server expects; scripts that read or set it work unchanged.
 * 3. <input data-shamsi-range> is a date range picker: its value is "yyyy-mm-dd - yyyy-mm-dd"
 *    (Gregorian), shown in Shamsi; it fires "change" when picked or cleared.
 */
(function () {
    'use strict';

    // ------------------------------------------------------------ conversion (jalaali, Borkowski)
    var BREAKS = [-61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210, 1635, 2060, 2097, 2192, 2262, 2324, 2394, 2456, 3178];
    function div(a, b) { return ~~(a / b); }
    function mod(a, b) { return a - ~~(a / b) * b; }
    function jalCal(jy) {
        var bl = BREAKS.length, gy = jy + 621, leapJ = -14, jp = BREAKS[0], jm, jump = 0, n, leapG, march, leap, i;
        for (i = 1; i < bl; i += 1) {
            jm = BREAKS[i];
            jump = jm - jp;
            if (jy < jm) break;
            leapJ = leapJ + div(jump, 33) * 8 + div(mod(jump, 33), 4);
            jp = jm;
        }
        n = jy - jp;
        leapJ = leapJ + div(n, 33) * 8 + div(mod(n, 33) + 3, 4);
        if (mod(jump, 33) === 4 && jump - n === 4) leapJ += 1;
        leapG = div(gy, 4) - div((div(gy, 100) + 1) * 3, 4) - 150;
        march = 20 + leapJ - leapG;
        if (jump - n < 6) n = n - jump + div(jump + 4, 33) * 33;
        leap = mod(mod(n + 1, 33) - 1, 4);
        if (leap === -1) leap = 4;
        return { leap: leap, gy: gy, march: march };
    }
    function g2d(gy, gm, gd) {
        var d = div((gy + div(gm - 8, 6) + 100100) * 1461, 4) + div(153 * mod(gm + 9, 12) + 2, 5) + gd - 34840408;
        return d - div(div(gy + 100100 + div(gm - 8, 6), 100) * 3, 4) + 752;
    }
    function d2g(jdn) {
        var j = 4 * jdn + 139361631;
        j = j + div(div(4 * jdn + 183187720, 146097) * 3, 4) * 4 - 3908;
        var i = div(mod(j, 1461), 4) * 5 + 308;
        var gd = div(mod(i, 153), 5) + 1, gm = mod(div(i, 153), 12) + 1;
        return [div(j, 1461) - 100100 + div(8 - gm, 6), gm, gd];
    }
    function toJalali(gy, gm, gd) {
        var jy = gy - 621, r = jalCal(jy), k = g2d(gy, gm, gd) - g2d(r.gy, 3, r.march);
        if (k >= 0) {
            if (k <= 185) return [jy, 1 + div(k, 31), mod(k, 31) + 1];
            k -= 186;
        } else {
            jy -= 1;
            k += 179;
            if (r.leap === 1) k += 1;
        }
        return [jy, 7 + div(k, 30), mod(k, 30) + 1];
    }
    function toGregorian(jy, jm, jd) {
        var r = jalCal(jy);
        return d2g(g2d(r.gy, 3, r.march) + (jm - 1) * 31 - div(jm, 7) * (jm - 7) + jd - 1);
    }
    function monthLength(jy, jm) { return jm <= 6 ? 31 : jm <= 11 ? 30 : (jalCal(jy).leap === 0 ? 30 : 29); }
    function two(n) { return (n < 10 ? '0' : '') + n; }
    function iso(g) { return g[0] + '-' + two(g[1]) + '-' + two(g[2]); }
    function fmt(j) { return j[0] + '/' + two(j[1]) + '/' + two(j[2]); }
    function parseIso(v) {
        var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(v || '');
        return m ? [+m[1], +m[2], +m[3]] : null;
    }
    /** "1405/09/22" (or 1405-9-22) typed by a person, to Gregorian [y, m, d]. */
    function parseShamsi(v) {
        var m = /^\s*(1[2-5]\d\d)[\/\-.](\d{1,2})[\/\-.](\d{1,2})\s*$/.exec(toLatin(v || ''));
        if (!m || +m[2] < 1 || +m[2] > 12 || +m[3] < 1 || +m[3] > monthLength(+m[1], +m[2])) return null;
        return toGregorian(+m[1], +m[2], +m[3]);
    }
    function toLatin(s) {
        return String(s).replace(/[۰-۹]/g, function (c) { return c.charCodeAt(0) - 0x06F0; }).replace(/[٠-٩]/g, function (c) { return c.charCodeAt(0) - 0x0660; });
    }
    function today() { var d = new Date(); return [d.getFullYear(), d.getMonth() + 1, d.getDate()]; }

    var lang = (document.documentElement.lang || 'fa').slice(0, 2);
    var MONTHS = {
        fa: ['حمل', 'ثور', 'جوزا', 'سرطان', 'اسد', 'سنبله', 'میزان', 'عقرب', 'قوس', 'جدی', 'دلو', 'حوت'],
        ps: ['وری', 'غویی', 'غبرګولی', 'چنګاښ', 'زمری', 'وږی', 'تله', 'لړم', 'لیندۍ', 'مرغومی', 'سلواغه', 'کب'],
        en: ['Hamal', 'Sawr', 'Jawza', 'Saratan', 'Asad', 'Sunbula', 'Mizan', 'Aqrab', 'Qaws', 'Jadi', 'Dalw', 'Hut']
    }[lang] || null;
    if (!MONTHS) MONTHS = ['حمل', 'ثور', 'جوزا', 'سرطان', 'اسد', 'سنبله', 'میزان', 'عقرب', 'قوس', 'جدی', 'دلو', 'حوت'];
    var WEEK = lang === 'en' ? ['Sa', 'Su', 'Mo', 'Tu', 'We', 'Th', 'Fr'] : ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'];
    var WORDS = {
        fa: { today: 'امروز', clear: 'پاک کردن', month: 'این ماه', prev: 'ماه قبل', next: 'ماه بعد', from: 'از', to: 'تا', pickEnd: 'روز پایان را انتخاب کنید' },
        ps: { today: 'نن', clear: 'پاکول', month: 'دا میاشت', prev: 'تېره میاشت', next: 'بله میاشت', from: 'له', to: 'تر', pickEnd: 'د پای ورځ وټاکئ' },
        en: { today: 'Today', clear: 'Clear', month: 'This month', prev: 'Previous month', next: 'Next month', from: 'From', to: 'To', pickEnd: 'Pick the last day' }
    }[lang] || null;
    if (!WORDS) WORDS = { today: 'امروز', clear: 'پاک کردن', month: 'این ماه', prev: 'ماه قبل', next: 'ماه بعد', from: 'از', to: 'تا', pickEnd: 'روز پایان را انتخاب کنید' };

    // --------------------------------------------------------------------- dates shown as text
    var MON = { jan: 1, feb: 2, mar: 3, apr: 4, may: 5, jun: 6, jul: 7, aug: 8, sep: 9, oct: 10, nov: 11, dec: 12 };
    var RE_ISO = /(^|[^\d\/\-.])((?:19|20|21)\d\d)-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])(?:[ T](\d\d):(\d\d)(?::\d\d)?(?:\.\d+)?(Z|[+-]\d\d:?\d\d)?)?(?![\d\-])/g;
    var RE_DMY = /\b(\d{1,2}) (Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)[a-z]*,? ((?:19|20|21)\d\d)\b/g;
    var RE_MDY = /\b(Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)[a-z]* (\d{1,2}), ((?:19|20|21)\d\d)\b/g;

    function convertText(s) {
        if (!/\d{4}/.test(s)) return s;
        s = s.replace(RE_ISO, function (all, pre, y, m, d, hh, mm, zone) {
            var g = [+y, +m, +d], time = '';
            if (hh !== undefined) {
                if (zone) {
                    // a moment in UTC: the day and time where the person is
                    var dt = new Date(y + '-' + m + '-' + d + 'T' + hh + ':' + mm + ':00' + (zone === 'Z' ? 'Z' : zone));
                    if (!isNaN(dt)) {
                        g = [dt.getFullYear(), dt.getMonth() + 1, dt.getDate()];
                        hh = two(dt.getHours());
                        mm = two(dt.getMinutes());
                    }
                }
                time = ' ' + hh + ':' + mm;
            }
            // date and time stay in this order inside right-to-left text
            return pre + (time ? '\u2066' + fmt(toJalali(g[0], g[1], g[2])) + time + '\u2069' : fmt(toJalali(g[0], g[1], g[2])));
        });
        s = s.replace(RE_DMY, function (all, d, mon, y) { return fmt(toJalali(+y, MON[mon.toLowerCase()], +d)); });
        s = s.replace(RE_MDY, function (all, mon, d, y) { return fmt(toJalali(+y, MON[mon.toLowerCase()], +d)); });
        return s;
    }

    var SKIP = { SCRIPT: 1, STYLE: 1, TEXTAREA: 1, INPUT: 1, NOSCRIPT: 1, CODE: 1, PRE: 1, TEMPLATE: 1 };
    function skipped(el) {
        for (; el && el.nodeType === 1; el = el.parentNode) {
            if (SKIP[el.nodeName] || el.isContentEditable || (el.hasAttribute && el.hasAttribute('data-no-shamsi'))) return true;
        }
        return false;
    }
    function convertNode(root) {
        if (root.nodeType === 3) {
            if (!skipped(root.parentNode)) {
                var v = convertText(root.nodeValue);
                if (v !== root.nodeValue) root.nodeValue = v;
            }
            return;
        }
        if (root.nodeType !== 1 || skipped(root)) return;
        var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, null), n, list = [];
        while ((n = walker.nextNode())) if (/\d{4}/.test(n.nodeValue)) list.push(n);
        list.forEach(function (t) { convertNode(t); });
        // titles and tooltips
        if (root.querySelectorAll) {
            [root].concat([].slice.call(root.querySelectorAll('[title],[data-bs-original-title]'))).forEach(function (e) {
                ['title', 'data-bs-original-title'].forEach(function (a) {
                    var t = e.getAttribute && e.getAttribute(a);
                    if (t && /\d{4}/.test(t) && !skipped(e)) e.setAttribute(a, convertText(t));
                });
            });
        }
    }

    // ------------------------------------------------------------------------ the calendar
    var css = '' +
        '.sh-wrap{position:relative;display:block;flex:1 1 auto;min-width:0}' +
        '.input-group>.sh-wrap{width:1%}' +
        '.input-group>.sh-wrap>.sh-text{border-top-left-radius:0;border-bottom-left-radius:0}' +
        '[dir=rtl] .input-group>.sh-wrap>.sh-text{border-radius:0 var(--bs-border-radius,.375rem) var(--bs-border-radius,.375rem) 0}' +
        '.sh-hidden{position:absolute!important;opacity:0!important;pointer-events:none!important;width:1px!important;height:1px!important;padding:0!important;border:0!important;bottom:0;inset-inline-start:0}' +
        '.sh-text{cursor:pointer;background-color:var(--bs-body-bg,#fff)!important}' +
        '.sh-pop{position:absolute;z-index:2000;top:calc(100% + 4px);inset-inline-start:0;width:296px;background:#fff;border:1px solid #e3e7ee;border-radius:14px;box-shadow:0 12px 32px rgba(16,24,40,.16);padding:12px;font-size:14px;color:#111827}' +
        '.sh-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:6px}' +
        '.sh-head b{font-weight:700;font-size:15px}' +
        '.sh-nav{border:0;background:#f3f5f9;border-radius:10px;width:36px;height:36px;font-size:18px;line-height:1;color:#2a3342;cursor:pointer}' +
        '.sh-nav:hover{background:#e9f0fd;color:#2160d8}' +
        '.sh-grid{display:grid;grid-template-columns:repeat(7,1fr);gap:2px;text-align:center}' +
        '.sh-grid span{font-size:12px;color:#5b6577;font-weight:600;padding:4px 0}' +
        '.sh-grid button{border:0;background:none;height:36px;border-radius:10px;font-size:14px;color:#111827;cursor:pointer}' +
        '.sh-grid button:hover{background:#e9f0fd}' +
        '.sh-grid button.sh-today{box-shadow:inset 0 0 0 1px #2160d8;font-weight:700}' +
        '.sh-grid button.sh-in{background:#e9f0fd;border-radius:0}' +
        '.sh-grid button.sh-on{background:#2160d8;color:#fff;font-weight:700}' +
        '.sh-foot{display:flex;gap:6px;justify-content:space-between;margin-top:8px;flex-wrap:wrap}' +
        '.sh-foot button{border:1px solid #e3e7ee;background:#fff;border-radius:10px;padding:6px 10px;font-size:13px;color:#2160d8;cursor:pointer}' +
        '.sh-foot button:hover{background:#e9f0fd}' +
        '.sh-note{font-size:12px;color:#5b6577;margin-top:6px;text-align:center}';
    var style = document.createElement('style');
    style.textContent = css;
    document.head.appendChild(style);

    var open = null; // the picker showing now
    function closeOpen() { if (open) { open.pop.remove(); open = null; } }
    document.addEventListener('mousedown', function (e) {
        if (open && !open.pop.contains(e.target) && e.target !== open.text) closeOpen();
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeOpen(); });

    function el(tag, cls, txt) {
        var e = document.createElement(tag);
        if (cls) e.className = cls;
        if (txt !== undefined) e.textContent = txt;
        return e;
    }

    /**
     * A calendar under `text`. get(): [startIso, endIso|null]; set(startIso|null, endIso|null).
     */
    function showCalendar(text, range, get, set) {
        closeOpen();
        var cur = get(), start = parseIso(cur[0]), end = parseIso(cur[1]);
        var base = start ? toJalali(start[0], start[1], start[2]) : toJalali.apply(null, today());
        var view = [base[0], base[1]], picking = false;
        var pop = el('div', 'sh-pop');
        pop.setAttribute('role', 'dialog');
        text.parentNode.appendChild(pop);
        open = { pop: pop, text: text };
        var tj = toJalali.apply(null, today());

        function key(j) { return j[0] * 10000 + j[1] * 100 + j[2]; }
        function render() {
            pop.innerHTML = '';
            var head = el('div', 'sh-head');
            var prev = el('button', 'sh-nav', document.dir === 'rtl' ? '›' : '‹');
            var next = el('button', 'sh-nav', document.dir === 'rtl' ? '‹' : '›');
            prev.type = next.type = 'button';
            prev.title = WORDS.prev;
            next.title = WORDS.next;
            prev.onclick = function () { view = view[1] === 1 ? [view[0] - 1, 12] : [view[0], view[1] - 1]; render(); };
            next.onclick = function () { view = view[1] === 12 ? [view[0] + 1, 1] : [view[0], view[1] + 1]; render(); };
            head.appendChild(prev);
            head.appendChild(el('b', '', MONTHS[view[1] - 1] + ' ' + view[0]));
            head.appendChild(next);
            pop.appendChild(head);

            var grid = el('div', 'sh-grid');
            WEEK.forEach(function (w) { grid.appendChild(el('span', '', w)); });
            var g1 = toGregorian(view[0], view[1], 1);
            var lead = (new Date(g1[0], g1[1] - 1, g1[2]).getDay() + 1) % 7; // Saturday first
            for (var i = 0; i < lead; i++) grid.appendChild(el('i'));
            var sj = start ? key(toJalali(start[0], start[1], start[2])) : 0;
            var ej = end ? key(toJalali(end[0], end[1], end[2])) : 0;
            for (var d = 1, n = monthLength(view[0], view[1]); d <= n; d++) {
                (function (day) {
                    var b = el('button', '', String(day)), k = key([view[0], view[1], day]);
                    b.type = 'button';
                    if (k === key(tj)) b.classList.add('sh-today');
                    if (k === sj || k === ej) b.classList.add('sh-on');
                    else if (sj && ej && k > sj && k < ej) b.classList.add('sh-in');
                    b.onclick = function () {
                        var g = toGregorian(view[0], view[1], day);
                        if (!range) { set(iso(g), null); closeOpen(); return; }
                        if (!picking || !start) { start = g; end = null; picking = true; render(); return; }
                        if (key(toJalali(g[0], g[1], g[2])) < key(toJalali(start[0], start[1], start[2]))) { end = start; start = g; } else end = g;
                        picking = false;
                        set(iso(start), iso(end));
                        closeOpen();
                    };
                    grid.appendChild(b);
                })(d);
            }
            pop.appendChild(grid);
            if (range && picking) pop.appendChild(el('div', 'sh-note', WORDS.pickEnd));

            var foot = el('div', 'sh-foot');
            function btn(label, fn) { var b = el('button', '', label); b.type = 'button'; b.onclick = fn; foot.appendChild(b); }
            btn(WORDS.today, function () {
                var t = iso(today());
                set(t, range ? t : null);
                closeOpen();
            });
            if (range) {
                btn(WORDS.month, function () {
                    var n = monthLength(tj[0], tj[1]);
                    set(iso(toGregorian(tj[0], tj[1], 1)), iso(toGregorian(tj[0], tj[1], n)));
                    closeOpen();
                });
            }
            btn(WORDS.clear, function () { set(null, null); closeOpen(); });
            pop.appendChild(foot);
        }
        render();
    }

    var valueProp = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');

    /** Puts a Shamsi text box in front of a date (or range) input; the input keeps the Gregorian value. */
    function enhance(input, range) {
        if (input.__shamsi || input.hasAttribute('data-no-shamsi')) return;
        input.__shamsi = true;
        var wrap = el('span', 'sh-wrap');
        input.parentNode.insertBefore(wrap, input);
        var text = el('input');
        text.type = 'text';
        text.className = (input.className || 'form-control').replace(/\bsh-hidden\b/, '') + ' sh-text';
        text.setAttribute('autocomplete', 'off');
        text.setAttribute('inputmode', 'numeric');
        text.setAttribute('dir', 'ltr');
        text.placeholder = input.getAttribute('placeholder') || (range ? '1405/01/01 - 1405/01/31' : '1405/01/01');
        if (input.id) text.setAttribute('aria-describedby', input.id);
        var label = input.id && document.querySelector('label[for="' + input.id + '"]');
        if (label) { text.id = input.id + '__shamsi'; label.setAttribute('for', text.id); }
        if (input.disabled) text.disabled = true;
        if (input.readOnly) text.readOnly = true;
        wrap.appendChild(text);
        wrap.appendChild(input);
        if (range) input.type = 'hidden';
        else input.classList.add('sh-hidden');
        input.tabIndex = -1;
        input.setAttribute('aria-hidden', 'true');

        function show() {
            var v = valueProp.get.call(input), parts = range ? v.split(' - ') : [v];
            text.value = parts.map(function (p) { var g = parseIso(p); return g ? fmt(toJalali(g[0], g[1], g[2])) : ''; }).filter(Boolean).join(' - ');
        }
        // scripts that set the value ($('#d').val('2026-12-13'), form.reset()) update the Shamsi text
        Object.defineProperty(input, 'value', {
            configurable: true,
            get: function () { return valueProp.get.call(this); },
            set: function (v) {
                // a Shamsi date copied from a page into the input becomes Gregorian
                if (!range && v && !parseIso(v)) { var g = parseShamsi(v); if (g) v = iso(g); }
                valueProp.set.call(this, v);
                show();
            }
        });
        function setValue(a, b) {
            var v = !a ? '' : range ? a + ' - ' + (b || a) : a;
            valueProp.set.call(input, v);
            show();
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }
        text.addEventListener('click', function () {
            if (text.disabled || text.readOnly) return;
            if (open && open.text === text) { closeOpen(); return; }
            var v = valueProp.get.call(input), p = range ? v.split(' - ') : [v];
            showCalendar(text, range, function () { return [p[0] || null, p[1] || null]; }, setValue);
        });
        text.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === 'ArrowDown') { e.preventDefault(); text.click(); }
        });
        // typing a Shamsi date works too
        text.addEventListener('change', function (e) {
            e.stopPropagation();
            var parts = text.value.split(/\s+-\s+|\s*–\s*/), a = parseShamsi(parts[0]), b = range ? parseShamsi(parts[1] || parts[0]) : null;
            if (!text.value.trim()) setValue(null, null);
            else if (a) setValue(iso(a), b ? iso(b) : null);
            else show();
        });
        if (input.form) input.form.addEventListener('reset', function () { setTimeout(show, 0); });
        show();
    }

    /**
     * <input data-shamsi-date>: the box shows and is typed in Shamsi (1405/09/24); the website turns
     * it into Gregorian when the form is sent (ConvertShamsiDates). Scripts may still put a Gregorian
     * date in it ($('#d').val('2026-12-15')): it is shown in Shamsi.
     */
    function enhanceText(input) {
        if (input.__shamsi) return;
        input.__shamsi = true;
        var wrap = el('span', 'sh-wrap');
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);
        function norm(v) {
            var g = parseIso(v);
            return g ? fmt(toJalali(g[0], g[1], g[2])) : toLatin(v || '');
        }
        Object.defineProperty(input, 'value', {
            configurable: true,
            get: function () { return valueProp.get.call(this); },
            set: function (v) { valueProp.set.call(this, norm(v)); }
        });
        valueProp.set.call(input, norm(valueProp.get.call(input)));
        function setValue(a) {
            valueProp.set.call(input, a ? norm(a) : '');
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }
        function openIt() {
            if (input.disabled || input.readOnly || (open && open.text === input)) return;
            var g = parseShamsi(valueProp.get.call(input)) || parseIso(valueProp.get.call(input));
            showCalendar(input, false, function () { return [g ? iso(g) : null, null]; }, setValue);
        }
        input.addEventListener('click', openIt);
        input.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown') { e.preventDefault(); openIt(); }
            if (e.key === 'Tab') closeOpen();
        });
        input.addEventListener('blur', function () {
            var v = valueProp.get.call(input), g = parseShamsi(v) || parseIso(v);
            if (g) valueProp.set.call(input, fmt(toJalali(g[0], g[1], g[2])));
        });
    }

    function enhanceAll(root) {
        if (!root.querySelectorAll) return;
        var list = [].slice.call(root.querySelectorAll('input[type="date"], input[data-shamsi-range]'));
        if (root.matches && root.matches('input[type="date"], input[data-shamsi-range]')) list.push(root);
        list.forEach(function (i) { enhance(i, i.hasAttribute('data-shamsi-range')); });
        var boxes = [].slice.call(root.querySelectorAll('input[data-shamsi-date]'));
        if (root.matches && root.matches('input[data-shamsi-date]')) boxes.push(root);
        boxes.forEach(enhanceText);
    }

    function start() {
        convertNode(document.body);
        enhanceAll(document.body);
        new MutationObserver(function (records) {
            records.forEach(function (r) {
                if (r.type === 'characterData') convertNode(r.target);
                else r.addedNodes.forEach(function (n) { convertNode(n); enhanceAll(n); });
            });
        }).observe(document.body, { childList: true, subtree: true, characterData: true });
    }

    window.Shamsi = { toJalali: toJalali, toGregorian: toGregorian, text: function (v) { var g = parseIso(v); return g ? fmt(toJalali(g[0], g[1], g[2])) : v; }, convert: convertText };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();

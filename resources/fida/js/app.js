// Shell script of the fida-sarafi template, for sadeq.
// Source file. public/fida/js/app.js is generated from it by: php tools/build-assets.php
// Write comments on their own lines, starting with two slashes.
// The pages themselves keep jQuery, Bootstrap JS, DataTables and Select2. This file only runs the
// frame around them (sidebar, drawer, top bar menus, menu search), and uses its own data-erp-*
// attributes so that it never handles the same click as Bootstrap.
(function () {
    'use strict';

    var root = document.documentElement;
    var body = document.body;
    var ERP = (window.ERP = window.ERP || {});
    var SPRITE = root.getAttribute('data-icons') || '/fida/icons.svg';
    var T = window.ERP_TEXT || {};

    var $ = function (sel, scope) { return (scope || document).querySelector(sel); };
    var $$ = function (sel, scope) { return Array.prototype.slice.call((scope || document).querySelectorAll(sel)); };
    var mq = function (q) { return window.matchMedia(q).matches; };
    var appMode = function () { return mq('(max-width: 991.98px)'); };

    ERP.escape = function (s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    };
    ERP.icon = function (id, cls) {
        return '<i class="fi ' + (cls || '') + '"><svg aria-hidden="true"><use href="' + SPRITE + '#' + id + '"/></svg></i>';
    };
    function setIcon(el, id) {
        var use = el && $('use', el);
        if (use) use.setAttribute('href', SPRITE + '#' + id);
    }

    // ---------------------------------------------------------------- settings
    var settings = {};
    try { settings = JSON.parse(localStorage.getItem('erp.ui') || '{}'); } catch (e) { settings = {}; }
    function save() {
        try { localStorage.setItem('erp.ui', JSON.stringify(settings)); } catch (e) { return; }
    }
    // ----------------------------------------------------------------- sidebar
    function toggleLayout() {
        settings.layout = root.getAttribute('data-layout') === 'collapsed' ? 'vertical' : 'collapsed';
        root.setAttribute('data-layout', settings.layout);
        save();
    }
    function closeDrawer() { body.classList.remove('sidebar-open'); }
    document.addEventListener('click', function (e) {
        var t = e.target;
        if (t.closest('#sidebarToggle')) {
            if (appMode()) body.classList.toggle('sidebar-open'); else toggleLayout();
        } else if (t.closest('#tabMenu')) {
            body.classList.add('sidebar-open');
        } else if (t.closest('#sidebarBackdrop')) {
            closeDrawer();
        } else if (t.closest('#appBack')) {
            var same = false;
            try { same = !!document.referrer && new URL(document.referrer).origin === location.origin; } catch (err) { same = false; }
            if (history.length > 1 && same) history.back(); else location.href = root.getAttribute('data-home') || '/';
        }
    });

    // ------------------------------------------------------- groups of the menu
    function setGroup(link, open) {
        var target = $(link.getAttribute('href'));
        if (!target) return;
        target.classList.toggle('show', open);
        link.setAttribute('aria-expanded', open ? 'true' : 'false');
        var item = link.closest('.menu-item');
        if (item) item.classList.toggle('open', open);
    }
    document.addEventListener('click', function (e) {
        var link = e.target.closest('[data-erp-collapse]');
        if (!link) return;
        e.preventDefault();
        var open = link.getAttribute('aria-expanded') !== 'true';
        // the sidebar is an accordion: one open group at a time
        if (open) {
            $$('[data-erp-collapse][aria-expanded="true"]').forEach(function (other) { setGroup(other, false); });
        }
        setGroup(link, open);
    });

    // --------------------------------------------------- menus of the top bar
    function closeMenus(except) {
        $$('.dropdown-menu.erp-open').forEach(function (menu) {
            if (menu === except) return;
            menu.classList.remove('show', 'erp-open');
            // a bottom sheet was moved to <body>: put it back next to its button
            if (menu._home) { menu._home.appendChild(menu); menu._home = null; }
            var toggle = $('[data-erp-dropdown]', menu.parentNode);
            if (toggle) { toggle.classList.remove('show'); toggle.setAttribute('aria-expanded', 'false'); }
        });
        if (!except) $$('.sheet-backdrop').forEach(function (b) { b.remove(); });
    }
    document.addEventListener('click', function (e) {
        var toggle = e.target.closest('[data-erp-dropdown]');
        if (toggle) {
            e.preventDefault();
            var menu = $('.dropdown-menu', toggle.parentNode);
            if (!menu) return;
            var open = !menu.classList.contains('show');
            closeMenus();
            if (open) {
                menu.setAttribute('data-bs-popper', 'static');
                menu.classList.add('show', 'erp-open');
                toggle.classList.add('show');
                toggle.setAttribute('aria-expanded', 'true');
                // on phones and tablets the menu is a bottom sheet. It moves to <body>
                // because the blurred top bar would otherwise trap its fixed position.
                if (appMode()) {
                    var back = document.createElement('div');
                    back.className = 'sheet-backdrop';
                    body.appendChild(back);
                    menu._home = menu.parentNode;
                    body.appendChild(menu);
                }
            }
            return;
        }
        var inside = e.target.closest('.dropdown-menu.erp-open');
        if (inside && inside.getAttribute('data-erp-keep') !== null && !e.target.closest('a, button[type="submit"]')) return;
        closeMenus();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { closeMenus(); closeDrawer(); }
    });

    // ------------------------------------------------------- password show/hide
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-toggle-password]');
        if (!btn) return;
        var input = $('input', btn.closest('.auth-field, .input-group'));
        if (!input) return;
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        setIcon(btn, show ? 'r-eye-slash' : 'r-eye');
    });

    // ------------------------------------------------- search the menu (Ctrl K)
    var results = $('#searchResults');
    var input = $('#searchInput');
    var modal = $('#searchModal');
    if (results && input && modal) {
        var index = $$('#sidebarMenu a[href]').filter(function (a) { return a.getAttribute('href').charAt(0) !== '#'; }).map(function (a) {
            var group = a.closest('.has-sub');
            var text = $('.menu-text', a);
            var use = $('.menu-icon use', group || a);
            return {
                label: (text ? text.textContent : a.textContent).trim(),
                parent: group ? $('.menu-text', group).textContent.trim() : '',
                href: a.getAttribute('href'),
                icon: use ? use.getAttribute('href').split('#')[1] : 's-file',
            };
        });
        var focus = 0;
        var render = function (q) {
            q = (q || '').trim().toLowerCase();
            var hits = index.filter(function (i) { return !q || (i.label + ' ' + i.parent).toLowerCase().indexOf(q) > -1; }).slice(0, 30);
            focus = 0;
            results.innerHTML = hits.length ? hits.map(function (h, n) {
                return '<a class="search-item ' + (n === 0 ? 'focus' : '') + '" href="' + ERP.escape(h.href) + '"><span class="si-icon">' + ERP.icon(h.icon) + '</span>'
                    + '<span><strong>' + ERP.escape(h.label) + '</strong><small>' + ERP.escape(h.parent) + '</small></span>' + ERP.icon('s-arrow-right', 'si-go') + '</a>';
            }).join('') : '<div class="search-empty">' + ERP.escape(T.noResults || 'No results') + '</div>';
        };
        modal.addEventListener('show.bs.modal', function () { closeDrawer(); closeMenus(); input.value = ''; render(''); });
        modal.addEventListener('shown.bs.modal', function () { input.focus(); });
        input.addEventListener('input', function () { render(input.value); });
        input.addEventListener('keydown', function (e) {
            var items = $$('.search-item', results);
            if (!items.length) return;
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                focus = (focus + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length;
                items.forEach(function (a, n) { a.classList.toggle('focus', n === focus); });
                items[focus].scrollIntoView({ block: 'nearest' });
            } else if (e.key === 'Enter') {
                location.href = items[focus].getAttribute('href');
            }
        });
        document.addEventListener('keydown', function (e) {
            if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k' && window.bootstrap) {
                e.preventDefault();
                window.bootstrap.Modal.getOrCreateInstance(modal).show();
            }
        });
    }

    // a button or link that shows only an icon takes its name from its title
    $$('button, a').forEach(function (el) {
        if (el.getAttribute('aria-label') || el.getAttribute('aria-labelledby') || el.textContent.trim() !== '') return;
        var name = el.getAttribute('title') || el.getAttribute('data-bs-original-title');
        if (name) el.setAttribute('aria-label', name);
    });

    // -------------------------------------------------------------------- boot
    if (!$('.app-content h1, .app-content .page-header')) body.classList.add('no-large-title');
    var onScroll = function () { body.classList.toggle('is-scrolled', window.scrollY > 28); };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
    var active = $('#sidebarMenu .menu-sublink.active, #sidebarMenu .menu-item.active > .menu-link');
    var scroller = $('#sidebarScroll');
    if (active && scroller) scroller.scrollTop = Math.max(0, active.getBoundingClientRect().top - scroller.clientHeight / 2);
    body.classList.add('is-ready', 'app-ready');
})();

// ---------------------------------------------------------------------------------------------------
// One save at a time. While something is being saved (a form, or a change sent by a page script), its
// buttons are locked and show that it is working; the same change cannot be sent twice. On a slow
// connection a second click does nothing, instead of saving the record again.
(function () {
    'use strict';
    var css = document.createElement('style');
    css.textContent = '' +
        '.is-saving{pointer-events:none;opacity:.7;position:relative}' +
        '.is-saving::after{content:"";display:inline-block;width:.9em;height:.9em;margin-inline-start:.45em;vertical-align:-.12em;' +
        'border:2px solid currentColor;border-inline-end-color:transparent;border-radius:50%;animation:erp-spin .7s linear infinite}' +
        '@keyframes erp-spin{to{transform:rotate(360deg)}}' +
        '#erp-busy{position:fixed;top:0;inset-inline:0;height:3px;z-index:3000;background:linear-gradient(90deg,#2160d8,#4f3bc9);' +
        'transform-origin:left;transform:scaleX(0);transition:transform .4s;pointer-events:none}' +
        '#erp-busy.on{transform:scaleX(.85);transition:transform 8s cubic-bezier(.1,.7,.2,1)}';
    document.head.appendChild(css);

    var bar = null;
    function busyBar(on) {
        if (!bar) { bar = document.createElement('div'); bar.id = 'erp-busy'; document.body.appendChild(bar); }
        if (on) { bar.classList.remove('on'); void bar.offsetWidth; bar.classList.add('on'); }
        else { bar.classList.remove('on'); bar.style.transform = 'scaleX(1)'; setTimeout(function () { bar.style.transform = ''; }, 300); }
    }

    var lastClicked = null;
    document.addEventListener('click', function (e) {
        var b = e.target.closest && e.target.closest('button, .btn, a.btn, [type="submit"]');
        if (b) lastClicked = { el: b, at: Date.now() };
    }, true);

    function lock(els) {
        els.forEach(function (el) {
            if (!el || el.__locked) return;
            el.__locked = true;
            el.classList.add('is-saving');
            if ('disabled' in el) { el.__wasDisabled = el.disabled; el.disabled = true; }
            el.setAttribute('aria-busy', 'true');
        });
        return els;
    }
    function unlock(els) {
        (els || []).forEach(function (el) {
            if (!el || !el.__locked) return;
            el.__locked = false;
            el.classList.remove('is-saving');
            if ('disabled' in el) el.disabled = !!el.__wasDisabled;
            el.removeAttribute('aria-busy');
        });
    }
    // the buttons that belong to what is being saved: the clicked one, and the form's or dialog's own
    function buttonsFor(origin) {
        var list = [];
        if (origin) list.push(origin);
        var box = origin && origin.closest ? origin.closest('form, .modal, .swal2-popup') : null;
        if (box) box.querySelectorAll('button[type="submit"], input[type="submit"], .btn-primary, .btn-success, .btn-danger').forEach(function (b) { list.push(b); });
        return list;
    }

    // forms sent the ordinary way
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (e.defaultPrevented || form.method.toLowerCase() === 'get' || form.hasAttribute('data-no-lock')) return;
        if (form.__sending) { e.preventDefault(); return; }
        setTimeout(function () {
            if (e.defaultPrevented) return; // a page script sends it by ajax: handled below
            form.__sending = true;
            lock(buttonsFor(form.querySelector('[type="submit"]')));
            busyBar(true);
        }, 0);
    });

    if (!window.jQuery) return;
    var $ = window.jQuery;
    var inFlight = {};

    $.ajaxPrefilter(function (options, original, xhr) {
        var method = (options.type || options.method || 'GET').toUpperCase();
        if (method === 'GET' || options.allowRepeat) return;
        var data = typeof options.data === 'string' ? options.data : (options.data instanceof FormData ? '[form]' : JSON.stringify(options.data || ''));
        var key = method + ' ' + options.url + ' ' + data;
        // the same change is being sent already: do not send it again
        if (inFlight[key]) { xhr.abort(); return; }
        inFlight[key] = true;
        var origin = lastClicked && Date.now() - lastClicked.at < 3000 ? lastClicked.el : null;
        var locked = lock(buttonsFor(origin));
        busyBar(true);
        xhr.always(function () {
            delete inFlight[key];
            unlock(locked);
            if (!Object.keys(inFlight).length) busyBar(false);
        });
    });

    // a message the person can read when the connection is too slow or lost
    $(document).ajaxError(function (e, xhr, settings, error) {
        if (error === 'abort' || xhr.status !== 0 || settings.type === 'GET') return;
        if (window.Swal) Swal.fire({ icon: 'warning', title: document.documentElement.lang === 'en' ? 'No connection' : (document.documentElement.lang === 'ps' ? 'انټرنېټ نشته' : 'اتصال نیست'),
            text: document.documentElement.lang === 'en' ? 'It was not saved. Check the internet and try again.' : (document.documentElement.lang === 'ps' ? 'خوندي نه شو. انټرنېټ وګورئ او بیا هڅه وکړئ.' : 'ذخیره نشد. انترنت را بررسی کنید و دوباره کوشش کنید.') });
    });
})();

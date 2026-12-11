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

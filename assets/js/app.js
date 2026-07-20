/* =====================================================================
   İçerik Üreticisi Rehberi — Ana JavaScript (Vanilla JS + Fetch API)
   ===================================================================== */
(function () {
    'use strict';

    const App = window.App = {};

    App.csrf = function () {
        const m = document.querySelector('meta[name="csrf-token"]');
        return m ? m.content : '';
    };

    App.base = function () {
        // config app.base_url ile hizalı olması için body dataseti kullanılabilir; varsayılan ''
        return document.body.dataset.base || '';
    };

    /** Fetch API sarmalayıcı — CSRF ve JSON'u otomatik ekler. */
    App.post = async function (url, data) {
        const opts = {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': App.csrf() },
        };
        if (data instanceof FormData) {
            data.append('_csrf', App.csrf());
            opts.body = data;
        } else {
            opts.headers['Content-Type'] = 'application/json';
            opts.body = JSON.stringify(Object.assign({ _csrf: App.csrf() }, data || {}));
        }
        const res = await fetch(url, opts);
        const text = await res.text();
        try { return { ok: res.ok, status: res.status, data: JSON.parse(text) }; }
        catch (e) { return { ok: res.ok, status: res.status, data: { raw: text } }; }
    };

    App.toast = function (message, type) {
        let c = document.getElementById('toastC');
        if (!c) { c = document.createElement('div'); c.id = 'toastC'; c.style.cssText = 'position:fixed;top:16px;right:16px;z-index:9999;display:flex;flex-direction:column;gap:8px;max-width:340px'; document.body.appendChild(c); }
        const t = document.createElement('div');
        t.className = 'alert alert-' + (type || 'info');
        t.style.cssText = 'box-shadow:var(--shadow-lg);margin:0;animation:fadeIn .2s';
        t.textContent = message;
        c.appendChild(t);
        setTimeout(() => { t.style.opacity = '0'; t.style.transition = 'opacity .3s'; setTimeout(() => t.remove(), 300); }, 3200);
    };

    // ---- Tema ----
    App.setTheme = function (theme) {
        document.documentElement.setAttribute('data-theme', theme);
        try { localStorage.setItem('theme', theme); } catch (e) {}
        // Sunucuya kaydet (giriş yapılmışsa)
        if (document.querySelector('meta[name="csrf-token"]')) {
            App.post(App.base() + '/settings', { theme: theme, _only: 'theme' }).catch(() => {});
        }
    };

    function initTheme() {
        const btn = document.getElementById('themeToggle');
        if (!btn) return;
        btn.addEventListener('click', function () {
            const cur = document.documentElement.getAttribute('data-theme') || 'light';
            App.setTheme(cur === 'light' ? 'dark' : 'light');
        });
    }

    // ---- Sidebar ----
    function initSidebar() {
        const toggle = document.getElementById('menuToggle');
        const sidebar = document.getElementById('sidebar');
        const backdrop = document.getElementById('sidebarBackdrop');
        if (toggle && sidebar) {
            toggle.addEventListener('click', function () {
                sidebar.classList.toggle('open');
                if (backdrop) backdrop.classList.toggle('show');
            });
        }
        if (backdrop) {
            backdrop.addEventListener('click', function () {
                sidebar.classList.remove('open');
                backdrop.classList.remove('show');
            });
        }
        // Grup daralt/genişlet
        document.querySelectorAll('.nav-group-title').forEach(function (btn) {
            btn.addEventListener('click', function () {
                btn.closest('.nav-group').classList.toggle('collapsed');
            });
        });
    }

    // ---- Modal ----
    App.openModal = function (id) { const m = document.getElementById(id); if (m) m.classList.add('open'); };
    App.closeModal = function (id) { const m = document.getElementById(id); if (m) m.classList.remove('open'); };
    function initModals() {
        document.querySelectorAll('[data-modal-open]').forEach(function (el) {
            el.addEventListener('click', function () { App.openModal(el.dataset.modalOpen); });
        });
        document.querySelectorAll('[data-modal-close]').forEach(function (el) {
            el.addEventListener('click', function () {
                const m = el.closest('.modal-backdrop'); if (m) m.classList.remove('open');
            });
        });
        document.querySelectorAll('.modal-backdrop').forEach(function (bd) {
            bd.addEventListener('click', function (e) { if (e.target === bd) bd.classList.remove('open'); });
        });
    }

    // ---- Kopyala ----
    App.copy = function (text, btn) {
        navigator.clipboard.writeText(text).then(function () {
            App.toast('Panoya kopyalandı', 'success');
            if (btn) { const o = btn.textContent; btn.textContent = 'Kopyalandı ✓'; setTimeout(() => btn.textContent = o, 1500); }
        }).catch(() => App.toast('Kopyalanamadı', 'error'));
    };
    function initCopy() {
        document.querySelectorAll('[data-copy]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const target = btn.dataset.copy;
                const el = target ? document.querySelector(target) : null;
                App.copy(el ? (el.value || el.textContent) : btn.dataset.copyText || '', btn);
            });
        });
    }

    // ---- Onay ----
    function initConfirm() {
        document.querySelectorAll('form[data-confirm]').forEach(function (f) {
            f.addEventListener('submit', function (e) {
                if (!window.confirm(f.dataset.confirm)) e.preventDefault();
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        initTheme();
        initSidebar();
        initModals();
        initCopy();
        initConfirm();
        if (window.App.pageInit) window.App.pageInit();
    });
})();

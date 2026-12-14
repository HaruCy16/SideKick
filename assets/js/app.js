/* SideKick shared UI behaviour: theme, sidebar, dropdowns, modals, toasts. */
(function () {
  'use strict';

  const THEME_KEY = 'sidekick_theme';
  const SK = (window.SK = window.SK || {});

  /* ---------- Helpers ---------- */
  SK.esc = (s) =>
    String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  // The API stores text HTML-encoded (sanitize_input), so decode before re-escaping.
  SK.decode = (s) => {
    const t = document.createElement('textarea');
    t.innerHTML = String(s ?? '');
    return t.value;
  };
  SK.text = (s) => SK.esc(SK.decode(s));

  SK.fmtDate = (d, opts) => {
    if (!d) return '';
    const date = new Date(String(d).replace(' ', 'T'));
    if (isNaN(date)) return String(d);
    return date.toLocaleDateString('en-US', opts || { month: 'short', day: 'numeric', year: 'numeric' });
  };
  SK.money = (n) =>
    new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', maximumFractionDigits: 0 }).format(Number(n) || 0);
  SK.number = (n) => new Intl.NumberFormat('en-US').format(Number(n) || 0);
  SK.label = (s) => { const t = String(s || '').replace(/_/g, ' '); return t.charAt(0).toUpperCase() + t.slice(1); };

  /** fetch JSON; resolves to null when the endpoint is missing or not JSON. */
  SK.api = async (url, options = {}) => {
    try {
      const res = await fetch(url, {
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', ...(options.headers || {}) },
        ...options,
      });
      // Some endpoints echo JSON without a JSON content-type, so parse the body itself.
      const body = await res.text();
      let data;
      try { data = JSON.parse(body); } catch (_) { return null; }
      return { ok: res.ok, status: res.status, data };
    } catch (_) {
      return null;
    }
  };

  /** Marks the page as showing demo data (endpoint not built yet). */
  SK.markDemo = () => {
    const b = document.getElementById('demoBadge');
    if (b) b.hidden = false;
  };

  /* ---------- Theme ---------- */
  SK.isDark = () => document.documentElement.classList.contains('dark');
  SK.setTheme = (mode) => {
    // mode: 'light' | 'dark' | 'system'
    try {
      localStorage.removeItem('theme');
      if (mode === 'system') localStorage.removeItem(THEME_KEY);
      else localStorage.setItem(THEME_KEY, mode);
    } catch (_) {}
    const dark = mode === 'system' ? window.matchMedia('(prefers-color-scheme: dark)').matches : mode === 'dark';
    document.documentElement.classList.toggle('dark', dark);
    document.dispatchEvent(new CustomEvent('sk:themechange', { detail: { dark } }));
  };
  SK.themeMode = () => {
    try { return localStorage.getItem(THEME_KEY) || 'system'; } catch (_) { return 'system'; }
  };

  /* ---------- Toasts ---------- */
  SK.toast = (message, type = 'success') => {
    let region = document.getElementById('toastRegion');
    if (!region) {
      region = document.createElement('div');
      region.id = 'toastRegion';
      region.setAttribute('aria-live', 'polite');
      region.className = 'pointer-events-none fixed bottom-4 right-4 z-[60] flex w-[calc(100%-2rem)] max-w-sm flex-col gap-2';
      document.body.appendChild(region);
    }
    const styles = {
      success: ['ti-circle-check', 'text-emerald-500'],
      error: ['ti-alert-circle', 'text-red-500'],
      info: ['ti-info-circle', 'text-indigo-500'],
      warning: ['ti-alert-triangle', 'text-amber-500'],
    }[type] || ['ti-info-circle', 'text-indigo-500'];
    const el = document.createElement('div');
    el.setAttribute('role', type === 'error' ? 'alert' : 'status');
    el.className =
      'pointer-events-auto flex items-start gap-3 rounded-lg border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700 shadow-lg ' +
      'dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 transition-all duration-200 translate-y-2 opacity-0';
    el.innerHTML = `<i class="ti ${styles[0]} ${styles[1]} text-lg mt-px" aria-hidden="true"></i><span class="flex-1">${SK.esc(message)}</span>`;
    region.appendChild(el);
    requestAnimationFrame(() => el.classList.remove('translate-y-2', 'opacity-0'));
    setTimeout(() => {
      el.classList.add('opacity-0');
      setTimeout(() => el.remove(), 200);
    }, 3500);
  };

  /* ---------- Modals ---------- */
  const FOCUSABLE = 'a[href],button:not([disabled]),input:not([disabled]):not([type=hidden]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])';
  let lastFocus = null;

  SK.modal = {
    open(id) {
      const m = document.getElementById(id);
      if (!m) return;
      lastFocus = document.activeElement;
      m.hidden = false;
      document.body.classList.add('overflow-hidden');
      const first = m.querySelector('[autofocus]') || m.querySelector(FOCUSABLE);
      if (first) setTimeout(() => first.focus(), 30);
    },
    close(id) {
      const m = id ? document.getElementById(id) : document.querySelector('[data-modal]:not([hidden])');
      if (!m) return;
      m.hidden = true;
      document.body.classList.remove('overflow-hidden');
      if (lastFocus && lastFocus.focus) lastFocus.focus();
    },
  };

  /* ---------- Wiring ---------- */
  document.addEventListener('DOMContentLoaded', () => {
    // Theme toggle buttons
    document.querySelectorAll('[data-theme-toggle]').forEach((btn) =>
      btn.addEventListener('click', () => SK.setTheme(SK.isDark() ? 'light' : 'dark'))
    );

    // Mobile sidebar
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const toggle = document.getElementById('sidebarToggle');
    const setSidebar = (open) => {
      if (!sidebar) return;
      sidebar.classList.toggle('-translate-x-full', !open);
      if (overlay) overlay.classList.toggle('hidden', !open);
      if (toggle) toggle.setAttribute('aria-expanded', String(open));
      if (open) sidebar.querySelector('a, button')?.focus();
    };
    toggle?.addEventListener('click', () => setSidebar(true));
    document.querySelectorAll('[data-sidebar-close]').forEach((el) => el.addEventListener('click', () => setSidebar(false)));

    // Dropdowns
    const closeDropdowns = (except) =>
      document.querySelectorAll('[data-dropdown]').forEach((dd) => {
        if (dd === except) return;
        const menu = dd.querySelector('[data-dropdown-menu]');
        const trig = dd.querySelector('[data-dropdown-trigger]');
        if (menu) menu.hidden = true;
        if (trig) trig.setAttribute('aria-expanded', 'false');
      });
    document.querySelectorAll('[data-dropdown]').forEach((dd) => {
      const trig = dd.querySelector('[data-dropdown-trigger]');
      const menu = dd.querySelector('[data-dropdown-menu]');
      trig?.addEventListener('click', (e) => {
        e.stopPropagation();
        const open = menu.hidden;
        closeDropdowns(dd);
        menu.hidden = !open;
        trig.setAttribute('aria-expanded', String(open));
      });
    });
    document.addEventListener('click', (e) => {
      if (!e.target.closest('[data-dropdown]')) closeDropdowns();
    });

    // Modals: backdrop click + close buttons
    document.querySelectorAll('[data-modal]').forEach((m) => {
      m.addEventListener('click', (e) => { if (e.target === m) SK.modal.close(m.id); });
      m.querySelectorAll('[data-modal-close]').forEach((b) => b.addEventListener('click', () => SK.modal.close(m.id)));
    });

    // Escape closes the top-most layer; Tab stays inside open modals
    document.addEventListener('keydown', (e) => {
      const openModal = document.querySelector('[data-modal]:not([hidden])');
      if (e.key === 'Escape') {
        if (openModal) return SK.modal.close(openModal.id);
        closeDropdowns();
        if (sidebar && !sidebar.classList.contains('-translate-x-full') && window.innerWidth < 1024) setSidebar(false);
      }
      if (e.key === 'Tab' && openModal) {
        const items = [...openModal.querySelectorAll(FOCUSABLE)].filter((el) => el.offsetParent !== null);
        if (!items.length) return;
        const first = items[0], last = items[items.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
      }
    });
  });
})();

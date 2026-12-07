(function () {
  'use strict';

  function readCookie(name) {
    const m = document.cookie.match(new RegExp('(?:^|;\\s*)' + name + '=([^;]*)'));
    return m ? decodeURIComponent(m[1]) : '';
  }

  window.getCsrfToken = function () {
    return readCookie('csrf_token') ||
      (document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '');
  };

  window.escHtml = function (val) {
    return String(val ?? '').replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  };

  window.apiOrigin = function () {
    const configured = String(window.WS_API_BASE_URL || '').replace(/\/+$/, '');
    return configured || window.location.origin;
  };

  window.apiUrl = function (url) {
    const value = String(url || '');
    if (/^https?:\/\//i.test(value)) return value;
    return window.apiOrigin() + (value.charAt(0) === '/' ? value : '/' + value);
  };

  window.apiFetch = function (url, opts) {
    const options = Object.assign({}, opts || {});
    const target = window.apiUrl(url);
    options.credentials = 'same-origin';
    options.headers = Object.assign({}, options.headers || {});
    const method = String(options.method || 'GET').toUpperCase();
    if (!['GET', 'HEAD', 'OPTIONS'].includes(method)) {
      const csrf = window.getCsrfToken();
      if (csrf) options.headers['X-CSRF-Token'] = csrf;
    }
    if (new URL(target, location.origin).origin !== location.origin && new URL(target, location.origin).pathname.startsWith('/api/')) {
      options.credentials = 'include';
    }
    return window.fetch(target, options);
  };

  function stripEmojis(text) {
    return String(text ?? '').replace(/[\u{1F000}-\u{1FAFF}\u{2600}-\u{27BF}\u{2300}-\u{23FF}\uFE0F]/gu, '').trim();
  }

  function svgIcon(type) {
    const paths = {
      success: '<polyline points="20 6 9 17 4 12"/>',
      error: '<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>',
      gold: '<circle cx="12" cy="8" r="6"/><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/>',
      info: '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>'
    };
    const d = paths[type] || paths.info;
    return '<svg class="notif-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + d + '</svg>';
  }

  window.toast = function (msg, type) {
    const stack = document.getElementById('toast-stack');
    if (!stack) return;
    const t = type || 'info';
    const item = document.createElement('div');
    item.className = 'toast toast-' + t;
    item.innerHTML = svgIcon(t) + '<span>' + window.escHtml(stripEmojis(msg)) + '</span>';
    stack.appendChild(item);
    setTimeout(function () { item.remove(); }, 3500);
  };

  window.toggleTheme = function () {
    const cur = document.documentElement.getAttribute('data-theme') || 'dark';
    const next = cur === 'light' ? 'dark' : 'light';
    document.documentElement.setAttribute('data-theme', next);
    try { localStorage.setItem('ws_theme', next); } catch (e) {}
  };

  window.toggleSidebar = function (force) {
    const sb = document.getElementById('app-sidebar');
    const bd = document.getElementById('sidebar-backdrop');
    if (!sb || !bd) return;
    const open = typeof force === 'boolean' ? force : !sb.classList.contains('open');
    sb.classList.toggle('open', open);
    bd.classList.toggle('show', open);
  };

  window.copyText = function (text, okMsg) {
    if (!text) return window.toast('Nothing to copy', 'error');
    const done = function () { window.toast(okMsg || 'Copied to clipboard', 'success'); };
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(text).then(done).catch(fallbackCopy);
    } else {
      fallbackCopy();
    }
    function fallbackCopy() {
      const ta = document.createElement('textarea');
      ta.value = text;
      ta.style.position = 'fixed';
      ta.style.opacity = '0';
      document.body.appendChild(ta);
      ta.select();
      try {
        document.execCommand('copy');
        done();
      } catch (e) {
        window.toast('Copy failed', 'error');
      }
      ta.remove();
    }
  };

  window.downloadFile = function (filename, mimeType, content) {
    const blob = new Blob(['\ufeff', content], { type: mimeType || 'text/plain;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
  };

  window.toggleNotifMenu = function () {
    const menu = document.getElementById('notif-menu');
    if (menu) menu.classList.toggle('hidden');
  };

  document.addEventListener('click', function (ev) {
    const wrap = ev.target.closest('.notif-wrap');
    const menu = document.getElementById('notif-menu');
    if (menu && !wrap) menu.classList.add('hidden');
  });

  window.clearNotifications = async function () {
    const isAdmin = document.body.getAttribute('data-admin') === '1';
    const uid = document.body.getAttribute('data-uid') || '';
    const url = isAdmin ? '/api/admin/notifs/clear' : '/api/notifications/clear';
    try {
      await window.apiFetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ adminUid: uid })
      });
      const badge = document.getElementById('notif-count');
      const box = document.getElementById('notif-items');
      if (badge) { badge.textContent = '0'; badge.classList.add('hidden'); }
      if (box) box.innerHTML = '<div class="notif-empty">No notifications yet.</div>';
    } catch (e) {}
  };

  async function refreshHeaderLiveState() {
    const statusText = document.getElementById('live-status-text');
    const pill = document.getElementById('live-status-pill');
    const uid = document.body.getAttribute('data-uid');
    if (!uid) return;
    const isAdmin = document.body.getAttribute('data-admin') === '1';

    if (statusText || pill) {
      try {
        const r = await window.apiFetch('/api/status');
        const d = await r.json();
        if (d && d.ok && statusText) {
          let label = '';
          let online = false;
          if (isAdmin && Array.isArray(d.sessions)) {
            const n = d.sessions.filter(function (s) { return s.status === 'Connected'; }).length;
            const q = Number(d.queue || 0);
            online = n > 0;
            label = n + ' cluster ' + (n === 1 ? 'node' : 'nodes') + ' · ' + q + ' queue';
          } else {
            const mine = Number(d.myNodes || 0);
            const pool = Number(d.publicPoolNodes || 0);
            const myJobs = Number(d.myRunning || 0) + Number(d.myQueueCount || 0);
            online = (mine + pool) > 0;
            label = 'My nodes: ' + mine + (pool > 0 ? ' · Pool: ' + pool : '') + (myJobs > 0 ? ' · ' + myJobs + ' running' : '');
          }
          statusText.textContent = label;
          const dot = pill?.querySelector('.status-dot');
          if (dot) {
            dot.classList.toggle('online', online);
            dot.classList.toggle('warn', !online);
          }
        }
      } catch (e) {}
    }

    try {
      const url = isAdmin ? '/api/admin/notifs/' + encodeURIComponent(uid) : '/api/notifications';
      const nr = await window.apiFetch(url);
      const nd = await nr.json();
      if (nd && nd.ok && Array.isArray(nd.notifs)) {
        const badge = document.getElementById('notif-count');
        const box = document.getElementById('notif-items');
        if (badge) {
          badge.textContent = String(nd.notifs.length);
          badge.classList.toggle('hidden', nd.notifs.length === 0);
        }
        if (box) {
          box.innerHTML = nd.notifs.length
            ? nd.notifs.slice(0, 15).map(function (n) {
                const nt = n.type || 'info';
                return '<div class="notif-item">' + svgIcon(nt) + '<div class="notif-content"><div class="notif-msg">' + window.escHtml(stripEmojis(n.text)) + '</div><div class="notif-time">' + window.escHtml(n.time || '') + '</div></div></div>';
              }).join('')
            : '<div class="notif-empty">No notifications yet.</div>';
        }
      }
    } catch (e) {}
  }

  window.formatLocalTime = function (isoOrMs, fmt) {
    if (isoOrMs === null || isoOrMs === undefined || isoOrMs === '') return '—';
    const d = (typeof isoOrMs === 'number' || /^\d+$/.test(String(isoOrMs)))
      ? new Date(Number(isoOrMs))
      : new Date(String(isoOrMs));
    if (Number.isNaN(d.getTime())) return String(isoOrMs);
    try {
      if (fmt === 'date') {
        return new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric', year: 'numeric' }).format(d);
      }
      if (fmt === 'month') {
        return new Intl.DateTimeFormat('en-US', { month: 'short', year: 'numeric' }).format(d);
      }
      if (fmt === 'short' || fmt === 'short-tz') {
        return new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit', hour12: true }).format(d);
      }
      return new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit', hour12: true }).format(d);
    } catch (_) {
      return d.toLocaleString();
    }
  };

  window.hydrateLocalTimes = function (root) {
    const scope = root || document;
    let tzName = '';
    try { tzName = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (_) {}
    scope.querySelectorAll('time.local-dt[datetime]').forEach(function (el) {
      const dt = el.getAttribute('datetime');
      const fmt = el.getAttribute('data-fmt') || 'datetime';
      if (!dt) return;
      const formatted = window.formatLocalTime(dt, fmt);
      if (formatted) {
        el.textContent = formatted;
        const full = window.formatLocalTime(dt, 'datetime');
        el.title = tzName ? (full + ' (' + tzName + ')') : full;
      }
    });
  };

  window.hydrateLocalTimes();

  if (document.body.classList.contains('app-body')) {
    setInterval(refreshHeaderLiveState, 15000);
  }

  if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
      navigator.serviceWorker.register('/sw.js').catch(function () {});
    });
  }
})();

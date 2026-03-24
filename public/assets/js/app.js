'use strict';

// ── Toast system ──────────────────────────────────────────
const Toast = (() => {
  let container = null;
  function ensureContainer() {
    if (!container) {
      container = document.createElement('div');
      container.className = 'toast-container';
      document.body.appendChild(container);
    }
    return container;
  }
  function show(msg, type = 'info', duration = 4000) {
    const c = ensureContainer();
    const icons = {success:'✓', error:'✕', warning:'⚠', info:'ℹ'};
    const el = document.createElement('div');
    el.className = `toast toast-${type}`;
    el.innerHTML = `<span>${icons[type]||'ℹ'}</span><span>${escHtml(msg)}</span>`;
    el.onclick = () => dismiss(el);
    c.appendChild(el);
    if (duration > 0) setTimeout(() => dismiss(el), duration);
  }
  function dismiss(el) {
    el.style.cssText = 'opacity:0;transform:translateY(8px);transition:all .25s ease;';
    setTimeout(() => el.remove(), 250);
  }
  return { show, success:(m,d)=>show(m,'success',d), error:(m,d)=>show(m,'error',d), warning:(m,d)=>show(m,'warning',d) };
})();

function showToast(msg, type) { Toast.show(msg, type); }

// ── HTML escape ───────────────────────────────────────────
function escHtml(s) {
  const d = document.createElement('div');
  d.appendChild(document.createTextNode(String(s||'')));
  return d.innerHTML;
}

// ── Clock ─────────────────────────────────────────────────
function initClock() {
  const el = document.getElementById('clock');
  if (!el) return;
  const tick = () => el.textContent = new Date().toLocaleTimeString('en-GB', {hour:'2-digit',minute:'2-digit',second:'2-digit'});
  tick();
  setInterval(tick, 1000);
}

// ── Server-side toast ─────────────────────────────────────
function initServerToast() {
  const el = document.getElementById('server-toast');
  if (el && el.dataset.msg) Toast.show(el.dataset.msg, el.dataset.type || 'success');
}

// ── Waiter ready-order badge ──────────────────────────────
function initWaiterBadge() {
  const badge = document.getElementById('nav-ready-badge');
  if (!badge) return;
  async function poll() {
    try {
      const r = await fetch('/actions/poll_orders.php', {headers:{'X-Requested-With':'XMLHttpRequest'}});
      const d = await r.json();
      const n = d.ready_count || 0;
      badge.textContent = n;
      badge.style.display = n > 0 ? 'inline' : 'none';
    } catch(e) {}
  }
  poll();
  setInterval(poll, 15000);
}

// ── Confirm dialog (replaces window.confirm) ──────────────
function confirmDialog(msg, title = 'Confirm') {
  return new Promise(resolve => {
    const ov = document.createElement('div');
    ov.className = 'modal-overlay';
    ov.innerHTML = `<div class="modal" style="max-width:380px;">
      <div class="modal-title" style="font-size:18px;">${escHtml(title)}</div>
      <p style="color:var(--col-muted);font-size:14px;margin-bottom:24px;">${escHtml(msg)}</p>
      <div style="display:flex;gap:10px;justify-content:flex-end;">
        <button class="btn btn-outline btn-sm" id="cc">Cancel</button>
        <button class="btn btn-danger btn-sm"  id="co">Confirm</button>
      </div></div>`;
    document.body.appendChild(ov);
    ov.querySelector('#co').onclick = () => { ov.remove(); resolve(true); };
    ov.querySelector('#cc').onclick = () => { ov.remove(); resolve(false); };
    ov.onclick = e => { if (e.target === ov) { ov.remove(); resolve(false); } };
  });
}

// ── Session idle warning ──────────────────────────────────
function initIdleWarning(sec = 3600) {
  const warnAt = (sec - 120) * 1000;
  if (warnAt > 0) setTimeout(() => Toast.warning('Session expires in 2 minutes. Please save your work.', 0), warnAt);
}

document.addEventListener('DOMContentLoaded', () => {
  initClock();
  initServerToast();
  initWaiterBadge();
  initIdleWarning();
});

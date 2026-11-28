/* Family Fun: the family space's shell. Toasts, announcements and the data
   saver switch. Every word shown comes from the page (translation files). */
(() => {
  'use strict';
  const $ = s => document.querySelector(s);
  let data = {};
  try { data = JSON.parse($('#ff-data').textContent) || {}; } catch (e) {}
  const t = k => (data.strings && data.strings[k]) || '';

  /* A short message on screen, also read out by screen readers */
  function toast(msg){
    if (!msg) return;
    const box = $('#toasts'); if (!box) return;
    const el = document.createElement('div'); el.className = 'toast'; el.textContent = msg;
    box.append(el); setTimeout(() => el.remove(), 4200);
  }
  function say(msg){
    const el = $('#say'); if (!el) return;
    el.textContent = ''; setTimeout(() => { el.textContent = msg; }, 60);
  }
  window.FF = Object.assign(window.FF || {}, { toast, say });

  /* Data saver: kept per device; the steward's choice is the default */
  const root = document.documentElement, lite = $('#lite');
  const sync = () => { if (lite) lite.setAttribute('aria-pressed', String(root.classList.contains('lite'))); };
  sync();
  if (lite) lite.addEventListener('click', () => {
    const on = !root.classList.contains('lite');
    root.classList.toggle('lite', on);
    try { localStorage.setItem('ff.lite', on ? '1' : '0'); } catch (e) {}
    sync();
    toast(t(on ? 'liteOn' : 'liteOff'));
  });

  // iOS Safari only shows the :active press on pages that listen for touches
  document.addEventListener('touchstart', () => {}, { passive: true });

  if (data.toast) toast(data.toast);
})();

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

  /* A small signed-in request; never an error on the page */
  function cookie(name){
    const m = document.cookie.split('; ').find(c => c.startsWith(name + '='));
    return m ? decodeURIComponent(m.slice(name.length + 1)) : '';
  }
  function send(url, body){
    return fetch(url, { method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': cookie('XSRF-TOKEN'), 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify(body) }).catch(() => null);
  }
  window.FF.send = send;

  /* Data saver: kept per device; the steward's choice is the default */
  const root = document.documentElement, lite = $('#lite');
  const sync = () => { if (lite) lite.setAttribute('aria-pressed', String(root.classList.contains('lite'))); };
  sync();
  if (lite) lite.addEventListener('click', () => {
    const on = !root.classList.contains('lite');
    root.classList.toggle('lite', on);
    try { localStorage.setItem('ff.lite', on ? '1' : '0'); } catch (e) {}
    sync();
    // Also the person's own choice, for their devices that have made none.
    if (root.dataset.me) send('/me/data-saver', { on });
    toast(t(on ? 'liteOn' : 'liteOff'));
  });

  /* Offline (Milestone 12): a quiet note while there is no connection, and
     one when the service worker showed a saved copy because the network was
     slow (public/sw.js marks it with data-saved on the page). */
  const note = $('#net-note');
  const saved = root.dataset.saved ? +root.dataset.saved : 0;
  function net(){
    if (!note) return;
    note.textContent = '';
    if (navigator.onLine === false) {
      note.textContent = t('offline'); note.dataset.kind = 'offline'; note.hidden = false;
    } else if (saved) {
      let time = '';
      try { time = new Intl.DateTimeFormat(root.lang || 'en', { hour: 'numeric', minute: '2-digit' }).format(new Date(saved)); } catch (e) {}
      note.append(document.createTextNode(t('saved').replace(':time', time) + ' '));
      const a = document.createElement('a'); a.href = location.href; a.textContent = t('savedRefresh');
      note.append(a); note.dataset.kind = 'saved'; note.hidden = false;
    } else {
      note.hidden = true; delete note.dataset.kind;
    }
  }
  net();
  addEventListener('offline', net);
  addEventListener('online', () => { net(); if (note && note.dataset.kind !== 'saved') toast(t('online')); });

  /* The friendly offline page: says why this page needs the network */
  const why = $('#offline-why');
  if (why) {
    let needs = {};
    try { needs = JSON.parse($('#offline-data').textContent).needs || {}; } catch (e) {}
    const p = location.pathname;
    const key = /^\/(live|join)/.test(p) ? 'live' : /^\/village/.test(p) ? 'village' : /^\/studio/.test(p) ? 'studio'
      : /^\/steward/.test(p) ? 'steward' : /^\/nights\/(new|\d+\/edit)/.test(p) ? 'nights' : 'default';
    if (needs[key]) why.textContent = needs[key];
    const retry = $('#offline-retry');
    if (retry) retry.addEventListener('click', () => location.reload());
  }

  /* The installable app: the service worker keeps the shell, styles,
     scripts, fonts, games and opened pages for use without a connection */
  if ('serviceWorker' in navigator && /^https?:$/.test(location.protocol)) {
    const first = !navigator.serviceWorker.controller;
    const register = () => navigator.serviceWorker.register('/sw.js').then(() => navigator.serviceWorker.ready).then(reg => {
      // This page came before the worker: ask for it to be kept as well.
      if (first && reg.active) reg.active.postMessage({ keep: location.pathname });
    }).catch(() => {});
    // A few seconds after the page has loaded, when it is idle, so the
    // worker's first downloads never compete with the page's own.
    const later = () => setTimeout(() => (window.requestIdleCallback || (f => f()))(register), 3000);
    if (document.readyState === 'complete') later(); else addEventListener('load', later);
  }

  // iOS Safari only shows the :active press on pages that listen for touches
  document.addEventListener('touchstart', () => {}, { passive: true });

  if (data.toast) toast(data.toast);

  /* Laravel's plural strings ("{1} :count minute|[2,*] :count minutes") */
  function choice(str, n){
    const parts = String(str || '').split('|');
    for (const p of parts) {
      const m = p.match(/^\s*(\{(\d+)\}|\[(\d+),(\d+|\*)\])\s*(.*)$/s);
      if (!m) continue;
      if (m[2] !== undefined ? n === +m[2] : n >= +m[3] && (m[4] === '*' || n <= +m[4])) return m[5];
    }
    return parts[parts.length - 1].replace(/^\s*(\{\d+\}|\[[^\]]*\])\s*/, '');
  }
  const fill = (str, vals) => String(str || '').replace(/:(\w+)/g, (all, k) => (k in vals ? vals[k] : all));
  window.FF.choice = choice; window.FF.fill = fill;

  /* The game-night reminder: counts down, and at the start asks every ten
     seconds whether the host has opened the lobby, then offers to join */
  const banner = $('#night-banner'), b = data.banner;
  if (banner && b) {
    const to = +banner.dataset.to, left = banner.querySelector('[data-nb-left]');
    const join = banner.querySelector('.nb-join');
    let timer = 0, asking = false;
    const ask = () => {
      if (asking) return; asking = true;
      fetch('/nights/' + banner.dataset.night + '/lobby', { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        .then(r => (r.ok ? r.json() : {})).then(j => {
          if (!j || !j.code) return;
          join.querySelector('[name="code"]').value = j.code;
          join.hidden = false;
          const wait = banner.querySelector('.nb-wait'); if (wait) wait.remove();
          banner.dataset.state = 'join'; clearInterval(timer);
          say(fill(b.now, { title: b.title }));
        }).catch(() => {}).finally(() => { asking = false; });
    };
    const tick = () => {
      const ms = to - Date.now();
      if (ms > 0) {
        const mins = Math.max(1, Math.ceil(ms / 60000));
        if (left) left.textContent = fill(b.soon, { title: b.title, time: fill(choice(b.minutes, mins), { count: mins }) });
        return;
      }
      if (banner.dataset.state === 'soon') {
        banner.dataset.state = 'waiting';
        if (left) left.textContent = fill(b.now, { title: b.title });
      }
      if (banner.dataset.state === 'waiting') ask();
    };
    tick();
    timer = setInterval(tick, 10000);
    // Exactly at the start, not up to ten seconds after it.
    if (to > Date.now() && to - Date.now() < 3600e3) setTimeout(tick, to - Date.now() + 50);
  }
})();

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

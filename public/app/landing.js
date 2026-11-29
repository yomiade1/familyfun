/* The landing page: the globe and clocks, the game-code box, and the game
   tiles' touch and keyboard behaviour (from docs/prototype/index.html). */
(() => {
  'use strict';
  let data = {};
  try { data = JSON.parse(document.getElementById('ff-data').textContent) || {}; } catch (e) {}
  const t = k => (data.strings && data.strings[k]) || '';
  const lite = document.documentElement.classList.contains('lite');

  /* The family's homes on the globe, and the time in each (from Milestone 3) */
  const CITIES = Array.isArray(data.places) ? data.places : [];
  const cv = document.getElementById('globe');
  if (cv && window.FFGlobe) window.FFGlobe(cv, CITIES, { still: lite }).start();
  const clocks = document.getElementById('clocks');
  if (clocks && CITIES.length) {
    const time = tz => { try { return new Intl.DateTimeFormat(document.documentElement.lang || 'en', { hour: 'numeric', minute: '2-digit', timeZone: tz }).format(new Date()); } catch (e) { return ''; } };
    CITIES.forEach(c => { const li = document.createElement('li'), b = document.createElement('b'); b.textContent = c.name; li.append(b, ' ', document.createElement('span')); clocks.append(li); });
    const spans = clocks.querySelectorAll('span');
    const tick = () => CITIES.forEach((c, i) => { const v = time(c.tz); if (spans[i].textContent !== v) spans[i].textContent = v; });
    tick(); setInterval(tick, 5000);
  }

  /* The game code: signed in, it joins the game (Milestone 6); signed out,
     it leads to "Who's playing?", or says how to get in on a new device */
  const join = document.getElementById('join');
  if (join) join.addEventListener('submit', e => {
    const input = document.getElementById('code'), note = document.getElementById('join-note');
    const code = input.value.replace(/\D/g, '');
    if (code.length !== 6) { e.preventDefault(); note.textContent = t('joinShort'); input.focus(); return; }
    if (join.dataset.join === 'none') { e.preventDefault(); note.textContent = t('joinSignIn'); return; }
    input.value = code;
  });

  const tiles = [...document.querySelectorAll('.game')];
  let going = false;
  let goingTimer = 0;

  // iOS Safari only shows the :active press on pages that listen for touches
  document.addEventListener('touchstart', () => {}, { passive: true });

  // Keep the chosen tile pressed while its game opens, and ignore a second
  // click or tap (or number key) in the meantime.
  function clearGoing() {
    going = false;
    clearTimeout(goingTimer);
    tiles.forEach(t => t.classList.remove('is-going'));
  }
  tiles.forEach((tile, i) => {
    if (i < 10) tile.setAttribute('aria-keyshortcuts', String((i + 1) % 10));
    tile.addEventListener('click', e => {
      // New-tab and new-window clicks leave this page as it is
      if (e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
      if (going) { e.preventDefault(); return; }
      going = true;
      tile.classList.add('is-going');
      goingTimer = setTimeout(clearGoing, 2500);
    });
  });
  // The Back button can bring this page back exactly as it was left
  window.addEventListener('pageshow', clearGoing);

  // Keyboard: 1-9 and 0 open a game; arrow keys move between the tiles as they sit on screen
  document.documentElement.classList.add('keys-on');
  document.querySelectorAll('.kbd-last').forEach(k => { k.textContent = String(Math.min(tiles.length, 9)); });
  document.querySelectorAll('.kbd-zero').forEach(k => { k.hidden = tiles.length < 10; });
  const centre = el => { const r = el.getBoundingClientRect(); return { x: r.left + r.width / 2, y: r.top + r.height / 2 }; };
  const DIRS = { ArrowRight: [1, 0], ArrowLeft: [-1, 0], ArrowDown: [0, 1], ArrowUp: [0, -1] };

  document.addEventListener('keydown', e => {
    if (e.altKey || e.ctrlKey || e.metaKey || e.defaultPrevented) return;
    const t = e.target;
    if (t && (t.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName))) return;
    if (/^[0-9]$/.test(e.key)) {
      const tile = tiles[e.key === '0' ? 9 : Number(e.key) - 1];
      if (!tile || e.repeat || going) return;
      e.preventDefault();
      tile.focus({ preventScroll: true });
      tile.click();
      return;
    }
    const dir = DIRS[e.key];
    const cur = document.activeElement;
    if (!dir || !tiles.includes(cur)) return;
    const a = centre(cur);
    let best = null, bestScore = Infinity;
    for (const tile of tiles) {
      if (tile === cur) continue;
      const b = centre(tile);
      const along = dir[0] ? (b.x - a.x) * dir[0] : (b.y - a.y) * dir[1];
      if (along < 1) continue;
      const across = dir[0] ? Math.abs(b.y - a.y) : Math.abs(b.x - a.x);
      const score = along + 2 * across;
      if (score < bestScore) { bestScore = score; best = tile; }
    }
    if (!best) return;
    e.preventDefault();
    best.focus({ preventScroll: true });
    best.scrollIntoView({ block: 'nearest' });
  });
})();

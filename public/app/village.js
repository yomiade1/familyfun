/* Family Fun: the Village (Milestone 9).

   A house for every home, laid out by layout() for 1 to 24 homes, around the
   Game Hall. The lights are on where it is evening.

   - Who is here: the page says it is here every ten seconds with the socket,
     every three without (POST /village/here), and is told who else is.
   - Steps: the point you walk to goes to the server (POST /village/move) at
     most four times a second, which passes it to everyone on the family's
     own socket (the `presence-village` channel). Without the socket the page
     still shows who is here, standing still.
   - Knocks and notes go by ordinary requests; a wave to you arrives on the
     socket, or with the next "still here" when polling.

   Every word shown comes from the page (lang/en/village.php). */
(() => {
  'use strict';
  const $ = (s, root) => (root || document).querySelector(s);
  const $$ = (s, root) => [...(root || document).querySelectorAll(s)];
  let B = {};
  try { B = JSON.parse($('#ff-village').textContent) || {}; } catch (e) { return; }
  const S = B.strings || {};
  const doc = document.documentElement;
  const NS = 'http://www.w3.org/2000/svg';
  const token = B.csrf || '';
  const calm = () => doc.classList.contains('lite') || matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---- Words ---- */
  const fill = (str, rep) => String(str == null ? '' : str).replace(/:(\w+)/g, (all, k) => (rep && k in rep ? rep[k] : all));
  const get = path => path.split('.').reduce((o, k) => (o && o[k] != null ? o[k] : ''), S);
  const t = (k, rep) => fill(get(k), rep);
  function choose(k, n, rep){
    const parts = String(get(k)).split('|');
    for (const p of parts) {
      const m = p.match(/^\s*(\{(\d+)\}|\[(\d+),(\d+|\*)\])\s*(.*)$/s);
      if (m && (m[2] !== undefined ? n === +m[2] : n >= +m[3] && (m[4] === '*' || n <= +m[4]))) return fill(m[5], Object.assign({ count: n }, rep));
    }
    return fill(parts[parts.length - 1], Object.assign({ count: n }, rep));
  }
  const toast = m => { if (window.FF && FF.toast) FF.toast(m); };
  const say = m => { if (window.FF && FF.say) FF.say(m); };

  /* A tiny builder: el(tag, {attrs}, ...children) in SVG, ht() in HTML */
  function mk(ns, tag, attrs, kids){
    const e = ns ? document.createElementNS(ns, tag) : document.createElement(tag);
    Object.entries(attrs || {}).forEach(([k, v]) => {
      if (v == null || v === false) return;
      if (k === 'text') e.textContent = v; else e.setAttribute(k, Array.isArray(v) ? v.join(' ') : v);
    });
    kids.flat().forEach(c => { if (c != null && c !== false) e.append(c.nodeType ? c : document.createTextNode(String(c))); });
    return e;
  }
  const el = (tag, attrs, ...kids) => mk(NS, tag, attrs, kids);
  const ht = (tag, attrs, ...kids) => mk(null, tag, attrs, kids);

  /* ---- Clocks ---- */
  const lang = doc.lang || 'en';
  const fmts = {};
  const clock = tz => { try { return (fmts[tz] = fmts[tz] || new Intl.DateTimeFormat(lang, Object.assign({ timeZone: tz }, B.timeFormat))).format(new Date()); } catch (e) { return ''; } };
  const hourIn = tz => { try { return +new Intl.DateTimeFormat('en-GB', { timeZone: tz, hour: 'numeric', hourCycle: 'h23' }).format(new Date()); } catch (e) { return 12; } };
  const isNight = tz => { const h = hourIn(tz); return h < 6 || h >= 19; };

  /* ---- Layout: one house per home around the Game Hall ----
     Up to 14 homes: five columns and three rows at full size. Up to 34:
     seven columns and five rows, smaller. Places nearest the hall are filled
     first, along its own row before above and below. */
  function layout(n){
    const big = n > 14;
    const cols = big ? 7 : 5, rows = big ? 5 : 3;
    const cw = 1000 / cols, rh = big ? 150 : 190, top = big ? 92 : 120;
    const h = big ? top + (rows - 1) * rh + 98 : 600;
    const s = big ? 0.72 : 1;
    const mc = (cols - 1) / 2, mr = (rows - 1) / 2;
    const at = (c, r) => [Math.round(cw * c + cw / 2), Math.round(top + r * rh)];
    const slots = [];
    for (let r = 0; r < rows; r++) for (let c = 0; c < cols; c++) {
      if (r === mr && c === mc) continue;
      slots.push({ c, r, d: Math.hypot((c - mc) * cw, (r - mr) * rh * 1.2) });
    }
    slots.sort((a, b) => a.d - b.d || a.r - b.r || a.c - b.c);
    return { w: 1000, h, s, cw, big, hall: at(mc, mr), spots: slots.slice(0, n).map(x => at(x.c, x.r)), free: slots.slice(n).map(x => at(x.c, x.r)) };
  }

  /* ---- Drawing ---- */
  const wrap = $('#scene-wrap');
  let L = null, homes = [], svg = null, folk = null;
  const doorOf = b => {
    if (b === 'hall') return [L.hall[0], L.hall[1] + 78 * L.s];
    const i = homes.findIndex(x => String(x.id) === String(b));
    return i < 0 ? doorOf('hall') : [L.spots[i][0], L.spots[i][1] + 58 * L.s];
  };
  const WALL = '#5b3a1e', INK = '#171034';
  const windows = lit => [-31, 16].map(x => el('rect', { class: 'win', x, y: 4, width: 15, height: 14, rx: 3, fill: lit, stroke: WALL, 'stroke-width': 1.5 }));
  function house(home, i){
    const [x, y] = L.spots[i], night = isNight(home.tz);
    const label = home.people.length ? t('house_label', { home: home.name, people: home.people.join(t('and')), time: clock(home.tz) })
      : t('house_label_empty', { home: home.name, time: clock(home.tz) });
    const mail = String(home.id) === String(B.myHome) && B.unread ? el('text', { class: 'emo', x: 30, y: 30, 'font-size': 18, text: '💌' }) : null;
    return el('g', { class: 'bld', 'data-b': home.id, tabindex: 0, role: 'button', 'aria-label': label, transform: `translate(${x} ${y}) scale(${L.s})` },
      el('ellipse', { cy: 40, rx: 58, ry: 11, fill: 'rgba(0,0,0,.14)' }),
      el('g', { class: 'body' },
        el('rect', { class: 'ring', x: -38, y: -8, width: 76, height: 48, rx: 6, fill: '#fff6e6', stroke: WALL, 'stroke-width': 2 }),
        el('path', { d: 'M-50-6 0-46 50-6Z', fill: home.roof, stroke: WALL, 'stroke-width': 2, 'stroke-linejoin': 'round' })),
      el('rect', { x: -9, y: 12, width: 18, height: 28, rx: 4, fill: '#7a4a22' }),
      windows(night ? '#ffd45c' : '#bfe3ff'), mail,
      el('text', { class: 'lbl', y: -74, 'data-full': home.name, text: home.name }),
      el('text', { class: 'lbl t', y: -57 }, el('tspan', { 'data-sun': '', text: night ? '🌙' : '☀️' }), ' ', el('tspan', { 'data-clock': home.tz, text: clock(home.tz) })));
  }
  const tree = (x, y, s) => el('g', { transform: `translate(${x} ${y}) scale(${s})`, 'aria-hidden': 'true' },
    el('rect', { x: -4, y: 6, width: 8, height: 18, rx: 2, fill: '#7a4a22' }), el('circle', { r: 20, fill: '#3f9b4b' }), el('circle', { cx: -9, cy: -8, r: 12, fill: '#55b560' }));
  /* Streets: one along each row of houses, and one down the middle to the hall */
  function roads(){
    const ys = new Map();
    L.spots.forEach(([x, y]) => {
      const k = Math.round(y + 50 * L.s), r = ys.get(k) || [L.hall[0], L.hall[0]];
      ys.set(k, [Math.min(r[0], x), Math.max(r[1], x)]);
    });
    const v = [...ys.keys(), L.hall[1] + 60 * L.s];
    let d = `M${L.hall[0]} ${Math.min(...v)}V${Math.max(...v)}`;
    ys.forEach((r, y) => { if (r[1] > r[0]) d += `M${r[0]} ${y}H${r[1]}`; });
    return el('path', { d, fill: 'none', stroke: '#ecd9a8', 'stroke-width': Math.round(26 * L.s), 'stroke-linecap': 'round', 'stroke-linejoin': 'round' });
  }
  function hall(){
    const [hx, hy] = L.hall;
    return el('g', { class: ['bld', 'hall'], 'data-b': 'hall', tabindex: 0, role: 'button', 'aria-label': t('hall_label'), transform: `translate(${hx} ${hy}) scale(${L.s})` },
      el('ellipse', { cy: 52, rx: 92, ry: 15, fill: 'rgba(0,0,0,.14)' }),
      el('g', { class: 'body' },
        el('rect', { class: 'ring', x: -70, y: -22, width: 140, height: 74, rx: 8, fill: '#2a1c66', stroke: INK, 'stroke-width': 2 }),
        el('path', { d: 'M-84-18 0-70 84-18Z', fill: '#f4b21f', stroke: INK, 'stroke-width': 2, 'stroke-linejoin': 'round' }),
        el('path', { d: 'M0-70v-26', stroke: INK, 'stroke-width': 3 }), el('path', { d: 'M0-96l24 8-24 8z', fill: '#ff6b4a' })),
      el('rect', { x: -16, y: 12, width: 32, height: 40, rx: 6, fill: '#f4b21f' }),
      el('text', { class: 'sign', y: 2, 'text-anchor': 'middle', 'font-size': 18, fill: '#fff', text: t('hall_sign') }));
  }
  /* Draws the scene for these homes into a box (the page's own by default). */
  function draw(list, into){
    homes = list; L = layout(list.length);
    const trees = L.free.slice(0, 12).map(([x, y]) => tree(x + (L.big ? 0 : 20), y + 10 * L.s, L.s * 0.9));
    const scene = el('svg', { class: 'scene', viewBox: `0 0 ${L.w} ${L.h}`, style: `min-width:${L.big ? 880 : 620}px`, role: 'application', 'aria-label': t('scene') },
      el('rect', { width: L.w, height: L.h, fill: '#9fd68a' }),
      el('g', { fill: '#8fcc79', 'aria-hidden': 'true' }, el('circle', { cx: 90, cy: L.h - 40, r: 120 }), el('circle', { cx: 930, cy: 40, r: 110 })),
      roads(), trees, list.map(house), hall(), el('g', { class: 'folk' }));
    (into || wrap).replaceChildren(scene);
    fitLabels(scene);
    return scene;
  }
  /* A name too long for its place is shortened, so no two labels meet. */
  function fitLabels(scene){
    const room = (L.cw - 12) / L.s;
    $$('.lbl[data-full]', scene).forEach(lbl => {
      let text = lbl.getAttribute('data-full');
      lbl.textContent = text;
      try {
        while (text.length > 1 && lbl.getComputedTextLength() > room) { text = text.slice(0, -1).trimEnd(); lbl.textContent = text + '…'; }
      } catch (e) {}
    });
  }

  /* ---- People in the picture ---- */
  const people = new Map((B.people || []).map(p => [p[0], { id: p[0], name: p[1], e: p[2], home: p[3] }]));
  const actors = new Map();
  let hero = null;
  function spotFor(id){
    // Side by side in front of their own door (or the hall), each in their own place.
    const p = people.get(id) || {}, d = doorOf(p.home != null ? p.home : 'hall');
    const mates = [...people.values()].filter(q => q.home === p.home).map(q => q.id);
    const i = Math.max(0, mates.indexOf(id)), side = i % 2 ? -1 : 1, step = Math.floor(i / 2) + 1;
    return [d[0] + side * step * 46, d[1] + 16 + (step % 2) * 22];
  }
  const place = a => a.g.setAttribute('transform', `translate(${a.x.toFixed(1)} ${a.y.toFixed(1)})`);
  function addActor(id, x, y){
    if (actors.has(id)) return actors.get(id);
    const p = people.get(id); if (!p || !folk) return null;
    const isMe = id === B.me;
    const [sx, sy] = x == null ? spotFor(id) : [x, y];
    const g = el('g', { class: isMe ? ['actor', 'me'] : 'actor', 'data-actor': id, 'aria-hidden': 'true' },
      el('circle', { r: isMe ? 21 : 18, fill: '#fff', stroke: isMe ? '#f4b21f' : INK, 'stroke-width': isMe ? 5 : 2 }),
      el('text', { class: 'emo', text: p.e }), el('text', { class: 'who-t', y: isMe ? 38 : 33, text: isMe ? t('you') : p.name }), el('text', { class: 'bub', y: -26 }));
    if (isMe) folk.append(g); else folk.prepend(g);
    const a = { id, g, x: sx, y: sy, tx: sx, ty: sy, bub: 0 };
    actors.set(id, a); place(a);
    if (!isMe) syncPerson(id, true);
    return a;
  }
  function removeActor(id){
    const a = actors.get(id); if (!a || id === B.me) return;
    a.g.remove(); actors.delete(id); syncPerson(id, false);
  }
  function target(a, x, y){
    a.tx = Math.max(20, Math.min(L.w - 20, x)); a.ty = Math.max(20, Math.min(L.h - 20, y));
    if (calm()) { a.x = a.tx; a.y = a.ty; place(a); }
    run();
  }
  function bubble(a, e){ if (!a) return; $('.bub', a.g).textContent = e; a.bub = 2.5; run(); }

  /* The people list beside the picture */
  function syncPerson(id, on){
    const li = $(`[data-person="${id}"]`); if (!li) return;
    li.classList.toggle('away', !on);
    const st = $('[data-status]', li); if (st) st.textContent = on ? t('here_now') : t('not_here');
    const b = $('[data-walk-to]', li); if (b) b.disabled = !on;
  }

  /* ---- Walking ---- */
  let raf = 0, last = 0, near = null;
  function run(){ if (!raf) { last = performance.now(); raf = requestAnimationFrame(frame); } }
  function frame(now){
    raf = 0;
    const dt = Math.min(0.05, (now - last) / 1000); last = now;
    let busy = false;
    actors.forEach(a => {
      const dx = a.tx - a.x, dy = a.ty - a.y, m = Math.hypot(dx, dy), sp = 230 * dt;
      if (m > 0.5) { a.x += dx / m * Math.min(sp, m); a.y += dy / m * Math.min(sp, m); place(a); busy = true; }
      if (a.bub > 0) { a.bub -= dt; busy = true; if (a.bub <= 0) $('.bub', a.g).textContent = ''; }
    });
    checkNear();
    if (busy) raf = requestAnimationFrame(frame);
  }
  function checkNear(){
    if (!hero) return;
    let k = null;
    ['hall', ...homes.map(h => String(h.id))].forEach(b => { const d = doorOf(b); if (Math.hypot(d[0] - hero.x, d[1] - hero.y) < 46 * Math.max(L.s, 0.8)) k = b; });
    if (k !== near) { near = k; herePanel(k); }
  }

  /* The card under the picture: where you are, and what you can do there */
  const panel = $('#here');
  const myself = people.get(B.me) || {};
  function card(pic, title, body, acts){
    panel.replaceChildren(ht('span', { class: ['av', 'lg'], 'aria-hidden': 'true', text: pic }),
      ht('div', {}, ht('h2', { text: title }), ht('p', { class: 'muted', text: body })),
      acts ? ht('div', { class: 'acts' }, acts) : null);
  }
  function herePanel(k){
    if (!panel) return;
    if (!k) return card(myself.e || '🙂', t('walking'), t('walking_body'));
    if (k === 'hall') return card('🏛️', t('hall'), t('hall_body'), [ht('a', { class: ['btn', 'sm'], href: '/play', text: t('host') })]);
    const h = homes.find(x => String(x.id) === k); if (!h) return;
    const who = String(h.id) === String(B.myHome) ? t('your_house') : (h.people.length ? choose('lives_here', h.people.length, { names: h.people.join(t('and')) }) : t('nobody_lives'));
    const when = isNight(h.tz) ? t('lights_on', { time: clock(h.tz) }) : t('time_there', { time: clock(h.tz) });
    card('🏠', h.name, who + ' ' + when, [
      ht('button', { class: ['btn', 'sm'], type: 'button', 'data-knock': h.id, 'aria-label': t('knock_label', { home: h.name }), text: t('knock') }),
      ht('a', { class: ['btn', 'sm', 'plain'], href: '/village/note/' + h.id, 'aria-label': t('note_label', { home: h.name }), text: t('note') }),
    ]);
  }

  /* ---- Talking to the server ---- */
  function api(path, body){
    return fetch(path, { method: 'POST', credentials: 'same-origin', cache: 'no-store',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify(body || {}) });
  }
  const net = $('#v-net');
  let socketUp = false, lastWave = 0, lastHere = 0, sentAt = 0, sendTimer = 0;
  function syncNet(){
    if (!net) return;
    const off = !!B.socket && !socketUp;
    net.hidden = !off; net.textContent = off ? t('live_off') : '';
  }
  const pos = () => ({ x: Math.round(hero.tx), y: Math.round(hero.ty) });

  /* A step goes out at most once a quarter of a second, and only with the socket up */
  function queueMove(){
    if (!socketUp || sendTimer) return;
    const wait = Math.max(0, sentAt + (B.step || 250) + 10 - Date.now());
    sendTimer = setTimeout(() => {
      sendTimer = 0; sentAt = Date.now();
      api('/village/move', pos()).catch(() => {});
    }, wait);
  }
  function walkTo(x, y){ if (!hero) return; target(hero, x, y); queueMove(); }

  async function stillHere(){
    lastHere = Date.now();
    try {
      const r = await api('/village/here', Object.assign(pos(), { w: lastWave }));
      if (r.status === 401 || r.status === 419) { location.reload(); return; }
      if (!r.ok) return;
      const j = await r.json();
      present(j.here || []);
      (j.waves || []).forEach(waveIn);
    } catch (e) {}
  }
  /* Who is here, from the server: add those new, remove those gone. Without the socket, they stand where they last stood. */
  function present(list){
    const ids = new Set();
    list.forEach(([id, x, y]) => {
      if (id === B.me) return;
      ids.add(id);
      const a = actors.get(id);
      if (!a) { if (addActor(id, x, y)) say(t('arrived', { name: people.get(id).name })); }
      else if (!socketUp && x != null) { a.x = a.tx = x; a.y = a.ty = y; place(a); }
    });
    [...actors.keys()].forEach(id => { if (id !== B.me && !ids.has(id)) removeActor(id); });
  }
  function waveIn(w){
    if (!w || w.n <= lastWave) return;
    lastWave = w.n;
    const from = people.get(w.f);
    bubble(actors.get(w.f), '👋');
    if (from) { const msg = t('knocked.wave_in', { name: from.name }); toast(msg); say(msg); }
  }
  setInterval(() => {
    const every = socketUp ? (B.keepalive || 10000) : (B.poll || 3000);
    if (hero && Date.now() - lastHere >= every - 100) stillHere();
  }, 500);
  addEventListener('pagehide', () => {
    try { const f = new FormData(); f.append('_token', token); navigator.sendBeacon('/village/leave', f); } catch (e) {}
  });
  addEventListener('pageshow', e => { if (e.persisted) stillHere(); });

  /* ---- The socket (Reverb, with the Pusher protocol, as on the live quiz) ---- */
  let ws = null, tries = 0;
  function connect(){
    if (!B.socket || !window.WebSocket) { syncNet(); return; }
    const base = (B.socket.url || ((location.protocol === 'https:' ? 'wss://' : 'ws://') + location.host + '/live-socket')).replace(/\/$/, '');
    try { ws = new WebSocket(base + '/app/' + encodeURIComponent(B.socket.key) + '?protocol=7&client=js&version=8.4.0&flash=false'); }
    catch (e) { retry(); return; }
    ws.onmessage = e => {
      let m; try { m = JSON.parse(e.data); } catch (x) { return; }
      let d = m.data;
      if (typeof d === 'string') { try { d = JSON.parse(d); } catch (x) {} }
      d = d || {};
      const who = id => (people.get(id) || {}).name;
      switch (m.event) {
        case 'pusher:connection_established': return subscribe(d.socket_id);
        case 'pusher_internal:subscription_succeeded': socketUp = true; tries = 0; syncNet(); return stillHere();
        case 'pusher:ping': return send({ event: 'pusher:pong', data: {} });
        case 'pusher_internal:member_removed': return removeActor(+d.user_id);
        case 'move': { if (d.i === B.me) return; const a = actors.get(d.i) || addActor(d.i, d.x, d.y); if (a) target(a, d.x, d.y); return; }
        case 'here': if (d.i !== B.me && !actors.has(d.i) && addActor(d.i, d.x, d.y)) say(t('arrived', { name: who(d.i) })); return;
        case 'gone': if (d.i !== B.me && actors.has(d.i)) { removeActor(d.i); say(t('left', { name: who(d.i) })); } return;
        case 'wave': if ((d.t || []).includes(B.me)) waveIn(d); else bubble(actors.get(d.f), '👋'); return;
      }
    };
    ws.onclose = () => { ws = null; if (socketUp) { socketUp = false; syncNet(); } retry(); };
    ws.onerror = () => {};
  }
  function send(obj){ try { if (ws && ws.readyState === 1) ws.send(JSON.stringify(obj)); } catch (e) {} }
  function retry(){ tries++; syncNet(); setTimeout(connect, Math.min(15000, 1000 * Math.pow(2, Math.min(tries, 4))) + Math.random() * 500); }
  async function subscribe(socketId){
    try {
      const r = await api('/broadcasting/auth', { socket_id: socketId, channel_name: 'presence-village' });
      if (!r.ok) throw new Error('auth');
      const a = await r.json();
      send({ event: 'pusher:subscribe', data: { channel: 'presence-village', auth: a.auth, channel_data: a.channel_data } });
    } catch (e) { if (ws) ws.close(); }
  }

  /* ---- Knocking ---- */
  async function knock(home){
    try {
      const r = await api('/village/knock', { home });
      const j = r.ok ? await r.json() : null;
      const msg = j ? j.message : t('knocked.failed');
      toast(msg); say(msg);
    } catch (e) { toast(t('knocked.failed')); }
  }
  document.addEventListener('submit', e => {
    const f = e.target.closest('.knock-form'); if (!f) return;
    e.preventDefault(); knock(+f.elements.home.value);
  });

  /* ---- Start ---- */
  function start(){
    if (!wrap) return;
    wrap.hidden = false;
    svg = draw(B.homes || []);
    folk = $('.folk', svg);
    const mine = (B.here || []).find(p => p[0] === B.me);
    hero = addActor(B.me, mine && mine[1] != null ? mine[1] : null, mine ? mine[2] : null);
    (B.here || []).forEach(([id, x, y]) => { if (id !== B.me) addActor(id, x, y); });
    herePanel(null); checkNear();
    // On a phone the picture is wider than the screen: start with you in view.
    if (wrap.scrollWidth > wrap.clientWidth && hero) wrap.scrollLeft = hero.x / L.w * wrap.scrollWidth - wrap.clientWidth / 2;
    $$('[data-walk], [data-walk-to]').forEach(b => { b.hidden = false; });

    svg.addEventListener('click', e => {
      const b = e.target.closest('.bld');
      if (b) { const d = doorOf(b.dataset.b); return walkTo(d[0], d[1]); }
      const m = svg.getScreenCTM(); if (!m) return;
      const pt = new DOMPoint(e.clientX, e.clientY).matrixTransform(m.inverse());
      walkTo(pt.x, pt.y);
    });
    // Arrow keys walk while the picture (or a house in it) has focus.
    wrap.addEventListener('keydown', e => {
      const b = e.target.closest('.bld');
      if (b && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); const d = doorOf(b.dataset.b); return walkTo(d[0], d[1]); }
      const d = { ArrowLeft: [-60, 0], ArrowRight: [60, 0], ArrowUp: [0, -60], ArrowDown: [0, 60] }[e.key];
      if (d) { e.preventDefault(); walkTo(hero.tx + d[0], hero.ty + d[1]); }
    });
    document.addEventListener('click', e => {
      const w = e.target.closest('[data-walk]'), p = e.target.closest('[data-walk-to]'), k = e.target.closest('[data-knock]');
      if (k) return knock(+k.dataset.knock);
      if (!w && !p) return;
      if (w) { const d = doorOf(w.dataset.walk); walkTo(d[0], d[1]); }
      else { const a = actors.get(+p.dataset.walkTo); if (!a) return; walkTo(a.x + 34, a.y + 6); }
      wrap.scrollIntoView({ block: 'nearest', behavior: calm() ? 'auto' : 'smooth' });
    });
    setInterval(() => { $$('[data-clock]').forEach(c => { c.textContent = clock(c.dataset.clock); }); }, 30000);
    syncNet();
    // One request at a time on arrival: say we are here, then open the socket.
    stillHere().finally(connect);
  }

  /* For the browser tests: draw the picture for any homes into another box. */
  window.FFVillage = {
    layout,
    draw(list, into){ const keep = [homes, L]; const scene = draw(list, into); const out = { scene, layout: L }; [homes, L] = keep; return out; },
    actors: () => [...actors.values()].map(a => ({ id: a.id, x: a.x, y: a.y, tx: a.tx, ty: a.ty })),
    socketUp: () => socketUp,
  };
  start();
})();

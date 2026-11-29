/* Family Fun: the live quiz screen (Milestone 6).

   The server owns the game (App\Live\LiveGames). This page draws whatever
   state it is told about:

   - On load, and whenever it reconnects, it asks for the whole state
     (GET /live/{code}/state).
   - State changes arrive over the game's presence channel on the family's
     own socket server (Reverb, spoken to with the Pusher protocol below).
   - When the socket is down it asks every three seconds instead, and keeps
     a small "reconnecting" note on screen. With the socket up it still says
     it is there every ten seconds.
   - Answers go by ordinary POST, with the milliseconds measured between
     showing the answers and the tap, and are sent again until they arrive.

   Every word shown comes from the page (lang/en/live.php). */
(() => {
  'use strict';
  const $ = (s, el) => (el || document).querySelector(s);
  const $$ = (s, el) => [...(el || document).querySelectorAll(s)];
  let B = {};
  try { B = JSON.parse($('#ff-live').textContent) || {}; } catch (e) { return; }
  const S = B.strings || {};
  const code = B.code;
  const token = ($('input[name="_token"]') || {}).value || '';
  const root = document.documentElement;
  const view = $('#stage-view');
  const lite = () => root.classList.contains('lite');
  const calm = () => lite() || matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---- Words: placeholders and plurals in Laravel's style ---- */
  const fill = (str, rep) => {
    let out = String(str == null ? '' : str);
    Object.keys(rep || {}).sort((a, b) => b.length - a.length).forEach(k => { out = out.split(':' + k).join(String(rep[k])); });
    return out;
  };
  const t = (k, rep) => fill(S[k], rep);
  function choose(k, n, rep){
    const parts = String(S[k] || '').split('|');
    let pick = null;
    for (const p of parts) {
      let m = p.match(/^\{(\d+)\}\s?(.*)$/);
      if (m && Number(m[1]) === n) { pick = m[2]; break; }
      m = p.match(/^\[(\d+|\*),(\d+|\*)\]\s?(.*)$/);
      if (m && (m[1] === '*' || n >= Number(m[1])) && (m[2] === '*' || n <= Number(m[2]))) { pick = m[3]; break; }
    }
    if (pick === null) {
      const plain = parts.filter(p => !/^[{[]/.test(p));
      pick = plain.length > 1 ? (n === 1 ? plain[0] : plain[1]) : (plain[0] || parts[parts.length - 1] || '');
    }
    return fill(pick, Object.assign({ count: n }, rep || {}));
  }
  const ordinal = n => {
    const cat = new Intl.PluralRules(root.lang || 'en', { type: 'ordinal' }).select(n);
    return fill((S.ordinal || {})[cat] || (S.ordinal || {}).other || ':n', { n });
  };
  const num = n => Number(n || 0).toLocaleString(root.lang || 'en');

  /* ---- A tiny DOM builder: h('button.btn.gold#go', {attrs}, ...children) ---- */
  function h(sel, attrs, ...kids){
    const m = sel.split(/(?=[.#])/);
    const el = document.createElement(m[0]);
    m.slice(1).forEach(p => { if (p[0] === '.') el.classList.add(p.slice(1)); else el.id = p.slice(1); });
    Object.entries(attrs || {}).forEach(([k, v]) => {
      if (v === false || v == null) return;
      if (k === 'on') Object.entries(v).forEach(([ev, f]) => el.addEventListener(ev, f));
      else if (k === 'text') el.textContent = v;
      else el.setAttribute(k, v === true ? '' : v);
    });
    kids.flat().forEach(c => { if (c != null && c !== false) el.append(c.nodeType ? c : document.createTextNode(String(c))); });
    return el;
  }
  const svgNS = 'http://www.w3.org/2000/svg';
  function ic(id, extra){
    const s = document.createElementNS(svgNS, 'svg'), u = document.createElementNS(svgNS, 'use');
    s.setAttribute('class', 'ic' + (extra ? ' ' + extra : '')); s.setAttribute('aria-hidden', 'true');
    u.setAttribute('href', '#' + id); s.append(u); return s;
  }
  const av = (e, big) => h(big ? 'span.av.lg' : 'span.av', { 'aria-hidden': 'true' }, e || '🙂');

  /* ---- Announcements, toasts, sound ---- */
  function say(msg){ const el = $('#say'); if (!el || !msg) return; el.textContent = ''; setTimeout(() => { el.textContent = msg; }, 60); }
  function toast(msg){
    const box = $('#toasts'); if (!box || !msg) return;
    const el = h('div.toast', { text: msg }); box.append(el); setTimeout(() => el.remove(), 4200);
  }
  let soundPref = true;
  try { soundPref = localStorage.getItem('ff.sound') !== '0'; } catch (e) {}
  const soundOn = () => soundPref && !lite();
  let AC;
  function tone(f, d, type, when, vol){
    if (!soundOn()) return;
    try {
      AC = AC || new (window.AudioContext || window.webkitAudioContext)();
      const o = AC.createOscillator(), g = AC.createGain(), at = AC.currentTime + (when || 0);
      o.type = type || 'sine'; o.frequency.value = f;
      g.gain.setValueAtTime(vol || .07, at); g.gain.exponentialRampToValueAtTime(.0001, at + (d || .12));
      o.connect(g); g.connect(AC.destination); o.start(at); o.stop(at + (d || .12) + .03);
    } catch (e) {}
  }
  const chord = (notes, gap, d, type) => notes.forEach((n, i) => tone(n, d || .22, type || 'triangle', i * (gap || .09)));
  const snd = $('#snd');
  function syncSound(){
    if (!snd) return;
    snd.hidden = false;
    snd.disabled = lite();
    snd.setAttribute('aria-pressed', String(soundOn()));
    snd.setAttribute('aria-label', lite() ? t('soundLite') : (soundPref ? t('soundOn') : t('soundOff')));
    const use = $('use', snd); if (use) use.setAttribute('href', soundOn() ? '#i-sound' : '#i-mute');
  }
  if (snd) snd.addEventListener('click', () => {
    soundPref = !soundPref;
    try { localStorage.setItem('ff.sound', soundPref ? '1' : '0'); } catch (e) {}
    syncSound(); tone(660, .1);
  });
  syncSound();

  /* ---- Talking to the server ---- */
  async function api(method, path, body){
    const headers = { Accept: 'application/json', 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest' };
    const opt = { method, headers, credentials: 'same-origin', cache: 'no-store' };
    if (body !== undefined) { headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(body); }
    return fetch(path, opt);
  }

  /* The quiet connection note: shown while the socket is down or a request fails */
  const net = $('#net');
  let socketUp = false, fetchOk = true, socketWanted = !!B.socket;
  function syncNet(){
    if (!net) return;
    const msg = !fetchOk ? t('offline') : (socketWanted && !socketUp ? t('reconnecting') : '');
    if (net.textContent !== msg) net.textContent = msg;
    net.hidden = !msg;
  }

  /* ---- What we know ---- */
  const roster = new Map();      // person id -> [id, name, avatar, city]
  let G = null;                  // the game's latest state message
  let version = 0, lastReact = 0;
  let me = { id: B.me, score: 0, rank: 0 };
  let host = { id: null, name: '' }, pack = {}, again = null, answeredCount = null, league = null;
  let qInfo = { i: -1, q: '', a: [] };   // the question being played: its text and answers
  const mine = {};               // question number -> { choice, sent, result }
  const isHost = () => host.id === B.me;
  const name = id => (roster.get(id) || [])[1] || '';

  let pulling = false, pullAgain = false, lastPull = 0;
  async function pull(onlyIfNew){
    if (pulling) { pullAgain = true; return; }
    pulling = true; lastPull = Date.now();
    try {
      const r = await api('GET', '/live/' + code + '/state' + (onlyIfNew ? '?v=' + version + '&r=' + lastReact : ''));
      if (r.status === 401 || r.status === 403 || r.status === 404) { location.reload(); return; }
      fetchOk = r.ok;
      if (r.ok) { const st = await r.json(); if (!st.same) applyFull(st); }
    } catch (e) { fetchOk = false; }
    finally {
      pulling = false; syncNet();
      if (pullAgain) { pullAgain = false; pull(false); }
    }
  }
  const pullSoon = (ms) => setTimeout(() => pull(false), ms + Math.random() * 600);

  function applyFull(st){
    // A reply asked for before a newer message arrived is out of date: it must
    // not overwrite anything (the question's words, our score) with older ones.
    if (st.game && st.game.v < version) { (st.players || []).forEach(p => { if (!roster.has(p[0])) roster.set(p[0], p); }); return; }
    (st.players || []).forEach(p => roster.set(p[0], p));
    me = Object.assign(me, st.me || {});
    host = st.host || host; pack = st.pack || pack; again = st.again || null; league = st.league || null;
    answeredCount = st.answered;
    const g = st.game;
    if (st.question && g) qInfo = { i: g.i, q: st.question.q, a: st.question.a || [] };
    if (g && g.i >= 0 && st.me && st.me.choice != null) {
      mine[g.i] = Object.assign(mine[g.i] || {}, { choice: st.me.choice, sent: true, points: st.me.points });
    }
    (st.reactions || []).forEach(r => { if (r.n > lastReact) { lastReact = r.n; if (r.p !== B.me) fly((B.reactions || [])[r.e]); } });
    apply(g, true);
  }

  function apply(g, full){
    if (!g) return;
    if (g.v < version || (g.v === version && !full)) return;
    const before = G;
    version = g.v; G = g;
    if (g.s === 'lobby' && g.l) g.l.forEach(p => roster.set(p[0], p));
    if (g.s === 'question') qInfo = { i: g.i, q: g.q, a: g.a || [] };
    if ((g.s === 'board' || g.s === 'finished') && (g.b || []).some(r => !roster.has(r[0])) && !full) pullSoon(0);
    // After the answer is shown, one fresh look at our own points and place.
    if (!full && (g.s === 'reveal' || g.s === 'finished')) pullSoon(150);
    render(before, full);
  }

  /* ---- The socket: Reverb, using the Pusher protocol ---- */
  // The game's messages come as URL-safe base64 of their JSON (App\Live\LiveFrame),
  // which keeps every question's message under 1 KB whatever its letters.
  function unpack(text){
    try {
      const b = atob(String(text).replace(/-/g, '+').replace(/_/g, '/'));
      return JSON.parse(new TextDecoder().decode(Uint8Array.from(b, c => c.charCodeAt(0))));
    } catch (e) { return null; }
  }
  let ws = null, tries = 0, heard = 0, pingTimer = 0;
  function connect(){
    if (!B.socket || !window.WebSocket) { socketWanted = false; syncNet(); return; }
    const base = (B.socket.url || ((location.protocol === 'https:' ? 'wss://' : 'ws://') + location.host + '/live-socket')).replace(/\/$/, '');
    try { ws = new WebSocket(base + '/app/' + encodeURIComponent(B.socket.key) + '?protocol=7&client=js&version=8.4.0&flash=false'); }
    catch (e) { retry(); return; }
    ws.onmessage = e => {
      heard = Date.now();
      let m; try { m = JSON.parse(e.data); } catch (x) { return; }
      let data = m.data;
      if (m.event === 'state' || m.event === 'react') { data = unpack(data); if (!data) return; }
      else if (typeof data === 'string') { try { data = JSON.parse(data); } catch (x) {} }
      if (m.event === 'pusher:connection_established') subscribe(data.socket_id);
      else if (m.event === 'pusher_internal:subscription_succeeded') { socketUp = true; tries = 0; syncNet(); pull(false); }
      else if (m.event === 'pusher:ping') send({ event: 'pusher:pong', data: {} });
      else if (m.event === 'state') apply(data, false);
      else if (m.event === 'react') onReact(data);
    };
    ws.onclose = () => { ws = null; if (socketUp) { socketUp = false; syncNet(); } retry(); };
    ws.onerror = () => {};
  }
  function send(obj){ try { if (ws && ws.readyState === 1) ws.send(JSON.stringify(obj)); } catch (e) {} }
  function retry(){ tries++; setTimeout(connect, Math.min(15000, 1000 * Math.pow(2, Math.min(tries, 4))) + Math.random() * 500); syncNet(); }
  async function subscribe(socketId){
    try {
      const r = await api('POST', '/broadcasting/auth', { socket_id: socketId, channel_name: B.channel });
      if (!r.ok) throw new Error('auth');
      const a = await r.json();
      send({ event: 'pusher:subscribe', data: { channel: B.channel, auth: a.auth, channel_data: a.channel_data } });
    } catch (e) { if (ws) ws.close(); }
  }
  // A quiet line goes unnoticed: ping it, and start again if nothing answers.
  setInterval(() => {
    if (!ws || ws.readyState !== 1) return;
    if (Date.now() - heard > 40000) {
      send({ event: 'pusher:ping', data: {} });
      clearTimeout(pingTimer);
      pingTimer = setTimeout(() => { if (Date.now() - heard > 45000 && ws) ws.close(); }, 10000);
    }
  }, 5000);

  /* Polling: every three seconds without the socket; a keepalive with it */
  setInterval(() => {
    const every = socketUp ? (B.keepalive || 10000) : (B.poll || 3000);
    if (Date.now() - lastPull >= every - 100) pull(true);
  }, 500);
  window.addEventListener('online', () => pull(false));

  /* ---- Drawing the screens ---- */
  let screen = '', timers = [], raf = 0;
  const later = (f, ms) => { const id = setTimeout(f, ms); timers.push(id); return id; };
  function clearTimers(){ timers.splice(0).forEach(clearTimeout); cancelAnimationFrame(raf); }
  function show(nodes, label, focusEl){
    view.replaceChildren(...nodes.filter(Boolean));
    if (label) say(label);
    const f = focusEl || $('#go', view);
    if (f && !f.disabled) f.focus({ preventScroll: true }); else view.focus({ preventScroll: true });
  }
  const eyebrow = (txt) => h('p.eyebrow', { text: txt });
  const prettyCode = c => c.slice(0, 3) + ' ' + c.slice(3);

  function render(before, full){
    if (!G) return;
    const key = G.s + ':' + G.i;
    const same = key === screen;
    if (G.s !== 'board') document.body.classList.remove('boarding');
    switch (G.s) {
      case 'lobby': return same ? updateLobby() : (screen = key, clearTimers(), lobby());
      case 'question': return same ? updateQuestion(full) : (screen = key, clearTimers(), question());
      case 'reveal': return same ? updateReveal() : (screen = key, clearTimers(), reveal());
      case 'board': return same ? updateBoard() : (screen = key, clearTimers(), board());
      case 'finished': return same ? updatePodium() : (screen = key, clearTimers(), podium());
    }
  }

  /* Lobby */
  function lobbyPlayers(){
    const list = [...roster.values()];
    const ul = h('ul.lobby#lobby', { 'aria-label': t('players') }, list.map(p => h('li', {}, av(p[2]), h('span', {}, p[1], ' ', p[3] ? h('small', { text: p[3] }) : null))));
    const cities = new Set(list.map(p => p[3]).filter(Boolean)).size;
    const n = Math.max(G.p || 0, list.length);
    const note = h('p.note#lobby-n', { text: choose('inRoom', n) + (cities ? choose('fromCities', cities) : '') });
    return [ul, note, n];
  }
  let lobbyCount = 0;
  function lobby(){
    const [ul, note, n] = lobbyPlayers();
    lobbyCount = n;
    const start = isHost() ? h('button.btn.gold.big#go', { type: 'button', disabled: n < (B.minPlayers || 2), on: { click: startGame } }, t('start')) : null;
    show([
      eyebrow((pack.cover || '🎲') + ' ' + (pack.title || '') + ' · ' + (isHost() ? t('hosting') : t('hostedBy', { name: host.name }))),
      h('h1', { text: isHost() ? t('shareTitle') : t('inTitle') }),
      h('div.code', { role: 'img', 'aria-label': t('codeLabel', { code: code.split('').join(' ') }) }, prettyCode(code)),
      h('p.muted', { text: isHost() ? t('shareBody') : t('waitStart', { name: host.name }) }),
      ul, note,
      start,
      isHost() && n < (B.minPlayers || 2) ? h('p.muted#need', { text: t('needMore') }) : null,
    ], t('lobbyAnnounce', { code: code.split('').join(' ') }));
  }
  function updateLobby(){
    const [ul, note, n] = lobbyPlayers();
    const old = $('#lobby', view); if (old) old.replaceWith(ul);
    const oldN = $('#lobby-n', view); if (oldN) oldN.replaceWith(note);
    if (n > lobbyCount) { tone(520 + n * 40, .1); const last = [...roster.values()].pop(); if (last && last[0] !== B.me) say(t('joined', { name: last[1] })); }
    lobbyCount = n;
    const go = $('#go', view);
    if (go) { const was = go.disabled; go.disabled = n < (B.minPlayers || 2); if (was && !go.disabled) { const need = $('#need', view); if (need) need.remove(); } }
  }
  async function startGame(){
    const go = $('#go', view); if (go) go.disabled = true;
    await advance();
  }
  async function advance(){
    try { await api('POST', '/live/' + code + '/advance', { v: version }); } catch (e) {}
    pull(false);
  }

  /* Question: countdown, the question alone, then the four answers */
  let cur = null;
  function question(){
    const recv = performance.now();
    const openAt = recv + Math.max(0, G.w);
    cur = { i: G.i, q: G.q, a: G.a || [], dur: G.ms, openAt, closeAt: openAt + G.ms + Math.min(0, G.w), stage: '', shownAt: 0, closed: false };
    stepQuestion();
  }
  function updateQuestion(full){
    // A fresh look at the same question (for example, after reconnecting) only refreshes the clock.
    if (!cur || cur.i !== G.i) return question();
    if (full) {
      const openAt = performance.now() + Math.max(0, G.w);
      if (Math.abs(openAt - cur.openAt) > 1500 && cur.stage !== 'answers') { cur.openAt = openAt; cur.closeAt = openAt + G.ms + Math.min(0, G.w); }
      const n = $('#g-n', view); if (n && answeredCount != null) n.textContent = t('answeredOf', { n: answeredCount, total: Math.max(G.p || 0, roster.size) });
    }
  }
  function stepQuestion(){
    if (!cur || !G || G.s !== 'question' || G.i !== cur.i) return;
    const wait = cur.openAt - performance.now(), read = 2000;
    if (wait > read + 50) {
      const n = Math.ceil((wait - read) / 1000);
      if (cur.stage !== 'count' + n) {
        cur.stage = 'count' + n;
        show([eyebrow(t('getReady')), h('div.bigcount.num', { 'aria-hidden': 'true' }, String(n))], String(n));
        tone(440, .12, 'square', 0, .04);
      }
      later(stepQuestion, Math.min(1000, wait - read - (n - 1) * 1000) || 50);
      return;
    }
    if (wait > 0) {
      if (cur.stage !== 'read') {
        cur.stage = 'read';
        show([eyebrow(t('questionOf', { n: cur.i + 1, total: G.n })), h('div.qtext', { text: cur.q }), h('p.note', { text: t('answersSoon') })],
          t('questionOf', { n: cur.i + 1, total: G.n }) + '. ' + cur.q);
      }
      later(stepQuestion, wait);
      return;
    }
    answersScreen();
  }
  function answerButtons(done, counts, correct){
    const my = mine[cur ? cur.i : G.i];
    const shapes = S.shapes || [];
    const words = !done && cur ? cur.a : (qInfo.i === G.i ? qInfo.a : []);
    return h('ul.answers#g-a', {}, words.map((txt, k) => {
      const right = done && k === correct, isMine = my && my.choice === k;
      const cls = 'button.b' + k + (done && !right ? '.dim' : '') + (isMine ? '.mine' : '');
      let label = t('answerLabel', { shape: shapes[k] || '', answer: txt });
      if (done) label += (right ? ', ' + t('rightAnswer') : '') + (isMine ? ', ' + t('yourAnswer') : '') + ', ' + choose('chosenBy', counts[k] || 0);
      return h('li', {}, h(cls, { type: 'button', 'data-k': k, disabled: done || !!my, 'aria-label': label, on: done ? {} : { click: () => answer(k) } },
        ic('s' + k, 'fill'), h('span', { text: txt }),
        done ? h('span.n', {}, right ? ic('i-check') : null, String(counts[k] || 0)) : h('kbd', { text: String(k + 1) })));
    }));
  }
  function answersScreen(){
    cur.stage = 'answers';
    cur.shownAt = performance.now();
    const my = mine[cur.i];
    show([
      h('div.g-top', {}, h('span', { text: t('progress', { n: cur.i + 1, total: G.n }) }), h('span.muted#g-n'), h('span.t.num#g-t', { 'aria-hidden': 'true' })),
      h('div.tbar', { 'aria-hidden': 'true' }, h('i#g-bar')),
      h('div.qtext#qtext', { text: cur.q }),
      answerButtons(false),
      h('p.note#g-note', { text: my ? t('locked') : t('tapAnswer') }),
    ], null, view);
    tick();
  }
  function tick(){
    if (!cur || cur.stage !== 'answers') return;
    const left = Math.max(0, cur.closeAt - performance.now()), secs = Math.ceil(left / 1000);
    const bar = $('#g-bar', view), tm = $('#g-t', view);
    if (bar) bar.style.transform = 'scaleX(' + (left / cur.dur) + ')';
    if (tm && tm.textContent !== String(secs)) {
      tm.textContent = String(secs); tm.classList.toggle('low', secs <= 5);
      if (secs <= 5 && secs > 0 && !mine[cur.i]) tone(880, .05, 'square', 0, .03);
    }
    if (left <= 0) {
      if (!cur.closed) {
        cur.closed = true;
        $$('#g-a button', view).forEach(b => { b.disabled = true; });
        if (!mine[cur.i]) { const n = $('#g-note', view); if (n) n.textContent = t('timeUp'); say(t('timeUp')); }
        // The server closes the question; ask, in case the socket is quiet.
        pullSoon(300);
      }
      return;
    }
    if (lite()) later(tick, 250); else raf = requestAnimationFrame(tick);
  }
  function answer(k){
    if (!cur || cur.stage !== 'answers' || cur.closed || mine[cur.i]) return;
    const ms = Math.round(performance.now() - cur.shownAt);
    const entry = mine[cur.i] = { choice: k, ms, sent: false };
    $$('#g-a button', view).forEach(b => { const kk = Number(b.dataset.k); b.disabled = true; b.classList.add(kk === k ? 'mine' : 'dim'); });
    const n = $('#g-note', view); if (n) n.textContent = t('locked');
    say(t('lockedSay')); tone(660, .09);
    sendAnswer(cur.i, entry, 0);
  }
  // Sent again until it arrives: a dropped request never loses an answer.
  async function sendAnswer(i, entry, attempt){
    try {
      const r = await api('POST', '/live/' + code + '/answer', { i, choice: entry.choice, ms: entry.ms });
      if (r.status >= 500 || r.status === 429) throw new Error('retry');
      const res = r.ok ? await r.json() : { result: 'invalid' };
      entry.sent = true; entry.result = res.result;
      fetchOk = true; syncNet();
      if (res.result === 'late') toast(t('tooLate'));
      if (!socketUp) pull(false);
    } catch (e) {
      fetchOk = false; syncNet();
      if (attempt < 12) setTimeout(() => sendAnswer(i, entry, attempt + 1), 1000);
      else toast(t('notCounted'));
    }
  }

  /* Reveal: the right answer, how many chose each, and where it comes from */
  function resultPill(){
    const my = mine[G.i], ok = my && my.choice === G.c;
    const right = (qInfo.i === G.i ? qInfo.a : [])[G.c];
    const pts = my && my.points != null ? my.points : null;
    let text = ok ? (pts ? t('correctPoints', { points: num(pts) }) : t('correct')) : (my ? t('notThisTime') : t('timeUp'));
    if (ok && me.streak > 1 && pts) text += ' · 🔥 ' + t('inARow', { count: me.streak });
    const pill = h(ok ? 'div.result.ok#result' : 'div.result.no#result', {}, ok ? ic('i-check') : null, text);
    const msg = ok ? text : text + '. ' + t('answerWas', { answer: right || '' });
    return [pill, ok ? null : h('p.note#answer-was', { text: t('answerWas', { answer: right || '' }) }), msg];
  }
  function refBlock(){
    if (!G.r) return null;
    const box = h('section.reference#ref', {}, h('p.ref-line', {}, h('span', { 'aria-hidden': 'true' }, G.m ? '🕊️' : '📖'), ' ', G.r));
    if (G.x) {
      const btn = h('button.btn.sm.ghost.quote-btn', { type: 'button', on: { click: () => readQuote(box, btn) } }, t('readQuote'));
      box.append(btn);
    }
    return box;
  }
  async function readQuote(box, btn){
    btn.disabled = true;
    try {
      const r = await api('GET', '/live/' + code + '/quote');
      if (!r.ok) throw new Error('quote');
      const q = await r.json();
      const bq = h('blockquote.sermon-quote', { tabindex: '-1', text: q.quote });
      const cite = h('p.ref-line', {}, h('span', { 'aria-hidden': 'true' }, '🕊️'), ' ', h('cite', { text: q.title }), ' · ' + q.code + ' · ' + t('paragraph', { n: q.paragraph }),
        h('span.muted', { text: ' · ' + [q.date, q.place].filter(Boolean).join(' · ') }));
      box.replaceChildren(bq, cite);
      bq.focus();
    } catch (e) { btn.disabled = false; }
  }
  function reveal(){
    if (qInfo.i !== G.i) pull(false); // opened during the answer: fetch the question's words
    const [pill, was, msg] = resultPill();
    const ok = mine[G.i] && mine[G.i].choice === G.c;
    show([
      h('div.g-top', {}, h('span', { text: t('progress', { n: G.i + 1, total: G.n }) })),
      h('div.qtext#qtext', { text: qInfo.i === G.i ? qInfo.q : '' }),
      pill, was,
      answerButtons(true, G.k || [], G.c),
      refBlock(),
      isHost() ? h('button.btn.gold.big#go', { type: 'button', on: { click: advanceOnce } }, t('scoreboard'), ic('i-go'))
        : h('p.note', { text: t('waitHost', { name: host.name }) }),
    ], msg + (G.r ? '. ' + G.r : ''));
    if (ok) chord([523, 659, 784]); else tone(196, .3, 'sawtooth', 0, .04);
  }
  function updateReveal(){
    // Our points arrived, or a late answer changed the counts.
    const [pill, was] = resultPill();
    const old = $('#result', view); if (old) old.replaceWith(pill);
    const oldWas = $('#answer-was', view); if (oldWas && was) oldWas.replaceWith(was);
    const qt = $('#qtext', view); if (qt && qInfo.i === G.i && qt.textContent !== qInfo.q) qt.textContent = qInfo.q;
    if (qInfo.i === G.i) {
      const list = $('#g-a', view), had = document.activeElement && list && list.contains(document.activeElement);
      if (list) list.replaceWith(answerButtons(true, G.k || [], G.c));
      if (had) view.focus({ preventScroll: true });
    }
  }
  let advancing = 0;
  function advanceOnce(){
    if (advancing === version) return;
    advancing = version;
    const go = $('#go', view); if (go) go.disabled = true;
    advance();
  }

  /* Scoreboard: the top of the family, with this question's points rising */
  function boardRows(){
    const rows = (G.b || []).map(r => ({ id: r[0], score: r[1], gain: r[2] || 0 }));
    if (!rows.some(r => r.id === B.me) && me.score != null) rows.push({ id: B.me, score: me.score, gain: (mine[G.i] && mine[G.i].points) || 0, rank: me.rank });
    rows.forEach((r, i) => { r.prev = r.score - r.gain; r.after = r.rank || i + 1; });
    return rows;
  }
  function board(){
    const rows = boardRows(), H = 62;
    const before = rows.slice().sort((a, b) => b.prev - a.prev || a.after - b.after);
    const myRow = rows.find(r => r.id === B.me);
    const ol = h('ol.board.num#board', { style: 'height:' + (rows.length * H - 6) + 'px' }, before.map((r, i) => {
      const p = roster.get(r.id) || [r.id, '', '🙂', ''];
      return h(r.id === B.me ? 'li.is-me' : 'li', { 'data-id': r.id, style: 'transform:translateY(' + i * H + 'px)' },
        h('span.pos', { text: String(r.after) }), av(p[2]),
        h('span.nm', {}, p[1] + (r.id === B.me ? ' (' + t('you') + ')' : ''), p[3] ? h('small', { text: p[3] }) : null),
        h('span.sc', {}, h('span.up', { text: r.gain ? '+' + num(r.gain) : '' }), ' ', h('span', { 'data-sc': '', text: num(r.prev) })));
    }));
    const reacts = h('div.react', { role: 'group', 'aria-label': t('react') }, (B.reactions || []).map((e, k) =>
      h('button', { type: 'button', 'aria-label': t('reactLabel', { emoji: e }), on: { click: () => react(k) } }, e)));
    document.body.classList.add('boarding');
    show([
      eyebrow(t('afterQuestion', { n: G.i + 1, total: G.n })),
      h('h1.board-h', { text: t('scoreboard') }),
      ol, reacts,
      isHost() ? h('button.btn.gold.big#go', { type: 'button', on: { click: advanceOnce } }, G.f ? t('final') : t('next'), ic('i-go'))
        : h('p.note', { text: t('waitHost', { name: host.name }) }),
    ], t('boardSay', { rank: myRow ? myRow.after : me.rank, total: G.p || rows.length }));
    later(() => {
      const after = rows.slice().sort((a, b) => a.after - b.after);
      $$('li', $('#board', view)).forEach(li => { li.style.transform = 'translateY(' + after.findIndex(r => String(r.id) === li.dataset.id) * H + 'px)'; });
      const t0 = performance.now();
      const run = now => {
        const k = calm() ? 1 : Math.min(1, (now - t0) / 800);
        $$('li', $('#board', view)).forEach(li => { const r = rows.find(x => String(x.id) === li.dataset.id); const s = $('[data-sc]', li); if (r && s) s.textContent = num(Math.round(r.prev + (r.score - r.prev) * k)); });
        if (k < 1) raf = requestAnimationFrame(run);
      };
      raf = requestAnimationFrame(run);
    }, calm() ? 0 : 450);
  }
  function updateBoard(){
    // Names for players who joined late, or a late answer: draw the board again, keeping focus on the button.
    const had = document.activeElement && document.activeElement.id === 'go';
    clearTimers(); board();
    if (!had) view.focus({ preventScroll: true });
  }
  async function react(k){
    fly((B.reactions || [])[k]); tone(700, .06);
    try { await api('POST', '/live/' + code + '/react', { e: k }); } catch (e) {}
  }
  function onReact(d){
    if (!d || d.n <= lastReact) return;
    lastReact = d.n;
    if (d.p !== B.me) fly((B.reactions || [])[d.e]);
  }
  function fly(e){
    if (!e || calm()) return;
    const s = h('span.fly', { 'aria-hidden': 'true', text: e });
    s.style.left = (8 + Math.random() * 84) + 'vw'; document.body.append(s); setTimeout(() => s.remove(), 2500);
  }

  /* Podium */
  function podium(){
    const r = (G.b || []).map(x => ({ id: x[0], score: x[1] }));
    const top = r[0] ? roster.get(r[0].id) || [] : [];
    const col = (i, cls) => {
      if (!r[i]) return null;
      const p = roster.get(r[i].id) || [r[i].id, '', '🙂', ''];
      return h('div.' + cls, {}, av(p[2], true), h('span.nm', { text: p[1] }), h('span.s.num', { text: num(r[i].score) }), h('i', { text: String(i + 1) }));
    };
    const list = r.slice(0, 3).map((x, i) => choose('podiumPlace', i + 1, { name: name(x.id) })).join(', ');
    const won = r[0] && r[0].id === B.me;
    const acts = h('div.bar-acts',
      {},
      isHost() ? h('button.btn.gold.big#go', { type: 'button', on: { click: () => $('#again-form').submit() } }, t('again')) : null,
      h(isHost() ? 'a.btn.ghost.big' : 'a.btn.gold.big#go', { href: '/play' }, t('done')));
    show([
      eyebrow(pack.title || ''),
      h('h1', { text: won ? t('won') : t('wins', { name: top[1] || '' }) }),
      h('div.podium', { role: 'img', 'aria-label': t('podium', { list }) }, col(1, 'p2'), col(0, 'p1'), col(2, 'p3')),
      h('p.note#placed', { text: placed(r.length) }),
      nextGame(),
      acts,
    ], (won ? t('won') : t('wins', { name: top[1] || '' })));
    later(() => chord([523, 659, 784, 1047], .14, .4), calm() ? 0 : 2000);
    later(confetti, calm() ? 0 : 2100);
  }
  function nextGame(){
    if (!again || isHost()) return h('div#next-game');
    return h('div.next-game#next-game', {}, h('p.muted', { text: t('nextGameBody', { name: host.name }) }),
      h('button.btn.gold.big', { type: 'button', on: { click: () => { const f = $('#next-form'); f.elements.code.value = again; f.submit(); } } }, t('nextGame'), ic('i-go')));
  }
  /* "You finished 2nd of 5 with 3,200 points", and the league points it earned (Milestone 8) */
  function placed(total){
    if (!me.rank) return '';
    const lg = league ? ' ' + t(league.house ? 'leagueHouse' : 'league', { points: num(league.points), house: league.house || '' }) : '';
    return t('finishedNth', { place: ordinal(me.rank), total: G.p || total, score: num(me.score) }) + lg;
  }
  function updatePodium(){
    const p = $('#placed', view);
    if (p) p.textContent = placed(0);
    const n = $('#next-game', view); if (n) n.replaceWith(nextGame());
  }
  function confetti(){
    if (calm()) return;
    const cv = $('#confetti'), ctx = cv.getContext('2d'), W = cv.width = innerWidth, Hh = cv.height = innerHeight;
    const cols = ['#f4b21f', '#ff6b4a', '#2261c9', '#19a08f', '#ffffff', '#a42a86'];
    const bits = Array.from({ length: Math.min(140, Math.round(W / 7)) }, () => ({ x: Math.random() * W, y: -20 - Math.random() * Hh * .5, vx: (Math.random() - .5) * 3, vy: 2 + Math.random() * 4, s: 6 + Math.random() * 7, r: Math.random() * 6, c: cols[Math.floor(Math.random() * cols.length)] }));
    cv.hidden = false; const t0 = performance.now();
    (function run(now){
      if (cv.hidden) return;
      ctx.clearRect(0, 0, W, Hh);
      bits.forEach(b => { b.x += b.vx; b.y += b.vy; b.r += .12; ctx.save(); ctx.translate(b.x, b.y); ctx.rotate(b.r); ctx.fillStyle = b.c; ctx.fillRect(-b.s / 2, -b.s / 4, b.s, b.s / 2); ctx.restore(); });
      if (now - t0 < 5200) requestAnimationFrame(run); else cv.hidden = true;
    })(t0);
  }

  /* Keyboard: 1 to 4 answer */
  document.addEventListener('keydown', e => {
    if (e.altKey || e.ctrlKey || e.metaKey || e.defaultPrevented || e.repeat) return;
    const tg = e.target; if (tg && /^(INPUT|TEXTAREA|SELECT)$/.test(tg.tagName)) return;
    if (/^[1-4]$/.test(e.key) && cur && cur.stage === 'answers' && Number(e.key) <= cur.a.length) { e.preventDefault(); answer(Number(e.key) - 1); }
  });

  // iOS Safari only shows the :active press on pages that listen for touches
  document.addEventListener('touchstart', () => {}, { passive: true });

  syncNet();
  pull(false);
  connect();
})();

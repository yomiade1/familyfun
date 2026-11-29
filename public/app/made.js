/* Family Fun: the Bible and Message games made for the platform
   (Milestone 11). One script draws all six from the page's own data
   (#game-data): the game's unflagged items and every word it shows, so a
   game that has opened plays to the end with no connection. Players take
   turns on one device. A finished game is reported for the League as the
   classic games are; a grown-up can flag an item from the end of a turn. */
(() => {
  'use strict';
  const $ = id => document.getElementById(id);
  let D = {};
  try { D = JSON.parse($('game-data').textContent) || {}; } catch (e) {}
  const S = D.strings || {}, G = S.game || {}, kind = D.slug || '';
  let pool = (D.items || []).slice();
  const fill = (t, r) => String(t == null ? '' : t).replace(/:([a-z]+)/g, (m, k) => (r && k in r) ? r[k] : m);
  let rules = null;
  try { rules = new Intl.PluralRules(D.lang || 'en'); } catch (e) {}
  const points = n => { const p = S.points || {}; return fill(p[rules ? rules.select(n) : 'other'] || p.other, { count: n }); };
  const shuffle = a => { for (let i = a.length - 1; i > 0; i--) { const j = Math.floor(Math.random() * (i + 1)); [a[i], a[j]] = [a[j], a[i]]; } return a; };
  function el(tag, cls, text){
    const n = document.createElement(tag);
    if (cls) n.classList.add(...cls.split('.').filter(Boolean));
    if (text != null) n.textContent = text;
    return n;
  }
  function button(cls, text, onClick){
    const b = el('button', 'btn.' + cls, text);
    b.type = 'button';
    if (onClick) b.addEventListener('click', onClick);
    return b;
  }
  const announce = msg => { const a = $('announce'); a.textContent = ''; setTimeout(() => { a.textContent = msg; }, 30); };

  /* Players ------------------------------------------------------------- */
  const MAX_PLAYERS = 4;
  const plist = $('plist');
  let names = [D.player || ''];
  function drawPlayers(){
    plist.textContent = '';
    names.forEach((name, i) => {
      const row = el('div', 'nrow');
      row.dataset.team = i;
      const dot = el('span', 'dot'); dot.setAttribute('aria-hidden', 'true');
      const input = el('input', 'input');
      input.id = 'player-' + i; input.maxLength = 16; input.value = name; input.autocomplete = 'off';
      input.placeholder = fill(S.player_n, { n: i + 1 });
      input.setAttribute('aria-label', fill(S.player_name, { n: i + 1 }));
      input.addEventListener('input', () => { names[i] = input.value; });
      row.append(dot, input);
      if (names.length > 1) {
        const x = el('button', 'x-btn', '×');
        x.type = 'button'; x.setAttribute('aria-label', fill(S.remove_player, { n: i + 1 }));
        x.addEventListener('click', () => { names.splice(i, 1); drawPlayers(); const f = $('player-' + Math.max(0, i - 1)); if (f) f.focus(); });
        row.append(x);
      }
      plist.append(row);
    });
    $('add-player').hidden = names.length >= MAX_PLAYERS;
  }
  $('add-player').addEventListener('click', () => {
    if (names.length >= MAX_PLAYERS) return;
    names.push('');
    drawPlayers();
    $('player-' + (names.length - 1)).focus();
  });
  drawPlayers();

  /* Bible journeys: choose a journey ------------------------------------- */
  function journeys(){
    const by = new Map();
    pool.forEach(s => { if (!by.has(s.journey)) by.set(s.journey, []); by.get(s.journey).push(s); });
    by.forEach(stops => stops.sort((a, b) => a.stop - b.stop));
    return by;
  }
  function drawJourneys(){
    const box = $('journeys');
    if (!box) return;
    const was = (box.querySelector('input:checked') || {}).value;
    box.textContent = '';
    [...journeys()].forEach(([name, stops], i) => {
      const label = el('label'), input = el('input'), text = el('span', '', name), sub = el('small', '', stops.map(s => s.place).filter((p, k, a) => a.indexOf(p) === k).join(' → '));
      input.type = 'radio'; input.name = 'journey'; input.value = name;
      input.checked = was ? was === name : i === 0;
      text.append(sub);
      label.append(input, text);
      box.append(label);
    });
  }
  drawJourneys();

  const level = () => ((document.querySelector('input[name="level"]:checked') || {}).value) || 'medium';
  document.querySelectorAll('input[name="level"]').forEach(r => r.addEventListener('change', () => {
    const hint = $('level-hint');
    if (hint) hint.textContent = (G.level_help || {})[level()] || '';
  }));

  /* Enough to play? ------------------------------------------------------- */
  const NEED = { 'sermon-timeline': 5 };
  function enough(){
    if (kind === 'sermon-timeline') return new Set(pool.map(i => i.sermon.day)).size >= NEED[kind];
    return pool.length > 0;
  }
  function checkEnough(){
    const ok = enough();
    $('too-few').hidden = ok;
    $('start-btn').disabled = !ok;
  }
  checkEnough();

  /* The game -------------------------------------------------------------- */
  let players = [], turns = [], at = 0, answered = false, current = null, reported = false;

  function deal(){
    if (kind === 'bible-journeys') {
      const name = (document.querySelector('input[name="journey"]:checked') || {}).value;
      const stops = journeys().get(name) || [...journeys().values()][0] || [];
      return stops.map((stop, i) => ({ item: stop, stops, player: i % players.length }));
    }
    const each = parseInt((document.querySelector('input[name="turns"]:checked') || {}).value, 10) || 5;
    const out = [];
    let deck = [];
    const draw = () => { if (!deck.length) deck = shuffle(pool.slice()); return deck.pop(); };
    for (let r = 0; r < each; r++) {
      players.forEach((p, k) => {
        if (kind === 'sermon-timeline') {
          const five = [], days = new Set();
          let tries = 0;
          while (five.length < 5 && tries++ < 500) {
            const s = draw();
            if (!days.has(s.sermon.day)) { days.add(s.sermon.day); five.push(s); }
          }
          out.push({ set: five, player: k });
        } else {
          out.push({ item: draw(), player: k });
        }
      });
    }
    return out;
  }

  function start(e){
    if (e) e.preventDefault();
    if (!enough()) return;
    players = names.map((n, i) => ({ name: String(n || '').trim().slice(0, 16) || fill(S.player_n, { n: i + 1 }), score: 0 }));
    turns = deal();
    at = 0; reported = false;
    $('menu').hidden = true; $('game').hidden = false;
    turn();
  }
  $('setup').addEventListener('submit', start);
  $('to-menu').addEventListener('click', () => { $('game').hidden = true; $('menu').hidden = false; drawJourneys(); checkEnough(); $('start-btn').focus(); });

  function board(){
    const b = $('board');
    b.textContent = '';
    b.hidden = players.length < 2;
    b.dataset.n = players.length;
    b.style.setProperty('--n', players.length);
    b.classList.toggle('many', players.length > 2);
    players.forEach((p, i) => {
      const t = el('div', 'team');
      t.dataset.team = i;
      t.dataset.active = String(turns[at] && turns[at].player === i);
      const dot = el('span', 'dot'); dot.setAttribute('aria-hidden', 'true');
      const nm = el('span', 't-name', p.name), sc = el('span', 't-score', String(p.score));
      t.setAttribute('aria-label', fill(S.score_line, { name: p.name, points: points(p.score) }));
      t.append(dot, nm, sc);
      b.append(t);
    });
  }

  function turn(){
    current = turns[at];
    answered = false;
    const who = players[current.player];
    $('whose').dataset.team = current.player;
    $('whose-name').textContent = players.length > 1 ? fill(S.turn_of, { name: who.name }) : '';
    $('whose').hidden = players.length < 2;
    $('turn-n').textContent = fill(S.turn_count, { n: at + 1, total: turns.length });
    $('reveal').hidden = true;
    $('next').hidden = true;
    $('source').textContent = '';
    $('stage').textContent = '';
    board();
    DRAW[kind]();
    const p = $('prompt');
    p.focus();
    if (players.length > 1) announce(fill(S.turn_of, { name: who.name }));
  }

  function settle(right, score, verdictText){
    answered = true;
    players[current.player].score += score;
    board();
    const v = $('verdict');
    v.textContent = verdictText || (right ? S.right : S.wrong);
    v.dataset.none = String(!right);
    $('reveal').hidden = false;
    const flag = $('flag-open');
    if (flag) flag.hidden = !D.canFlag || !flaggable();
    const next = $('next');
    next.textContent = at + 1 >= turns.length ? S.see_results : S.next;
    next.hidden = false;
    next.focus();
  }
  $('next').addEventListener('click', () => {
    if (!answered) return;
    if (at + 1 >= turns.length) { finish(); return; }
    at++;
    turn();
  });

  /* Four choices: the first given is the right one; they are shuffled. */
  function choices(options, right, onDone, short){
    const list = el('ul', 'choices' + (short ? '.short' : ''));
    list.setAttribute('aria-label', S.choices || '');
    const order = shuffle(options.map((o, i) => i));
    const buttons = [];
    order.forEach((i, k) => {
      const li = el('li'), b = button('choice');
      const key = el('span', 'k', String(k + 1)); key.setAttribute('aria-hidden', 'true');
      b.append(key, document.createTextNode(options[i]));
      b.addEventListener('click', () => {
        if (answered) return;
        buttons.forEach(x => { x.btn.disabled = true; x.btn.dataset.state = x.i === right ? 'right' : (x.btn === b ? 'wrong' : 'dim'); });
        onDone(i === right);
      });
      buttons.push({ btn: b, i });
      li.append(b);
      list.append(li);
    });
    $('stage').append(list);
    return list;
  }

  /* Where an item comes from, shown after every turn */
  function sermonSource(item, quote){
    const box = el('figure', 'source'), s = item.sermon;
    if (quote) box.append(el('blockquote', '', quote));
    const cite = el('cite', '', item.paragraph ? fill(S.sermon_line, { title: s.title, code: s.code, n: item.paragraph }) : s.title + ' · ' + s.code);
    box.append(cite, el('span', 'facts', fill(S.sermon_facts, { date: s.date || '', place: s.place || '' })));
    if (s.building) box.append(el('span', 'facts', fill(S.building, { building: s.building })));
    $('source').append(box);
  }
  function scriptureSource(text, ref){
    const box = el('figure', 'source');
    if (text) box.append(el('blockquote', '', text));
    box.append(el('cite', '', ref));
    $('source').append(box);
  }

  const WORD_EDGE = '[\\p{L}\\p{N}’\'-]';
  const DRAW = {
    'finish-the-quote'(){
      const it = current.item;
      $('prompt').textContent = G.prompt;
      const said = el('p', 'said');
      const re = new RegExp('(?<!' + WORD_EDGE + ')' + it.answer.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '(?!' + WORD_EDGE + ')', 'u');
      const m = it.quote.match(re);
      const gap = el('span', 'gap', '?');
      gap.setAttribute('aria-label', G.blank || '');
      if (m) said.append(document.createTextNode(it.quote.slice(0, m.index)), gap, document.createTextNode(it.quote.slice(m.index + m[0].length)));
      else said.textContent = it.quote;
      $('stage').append(said);
      choices(it.choices, 0, right => {
        gap.textContent = it.answer; gap.removeAttribute('aria-label'); said.classList.add('done');
        settle(right, right ? 1 : 0, right ? S.right : fill(S.answer_was, { answer: it.answer }));
        sermonSource(it, it.quote);
      }, true);
    },
    'which-sermon'(){
      const it = current.item;
      $('prompt').textContent = G.prompt;
      $('stage').append(el('blockquote', 'said', it.quote));
      choices(it.choices.map(c => c.title), 0, right => {
        settle(right, right ? 1 : 0, right ? S.right : fill(S.answer_was, { answer: it.sermon.title }));
        sermonSource(it, it.quote);
      });
    },
    'where-preached'(){
      const it = current.item;
      $('prompt').textContent = G.prompt;
      const card = el('div', 'sermon-card');
      card.append(el('b', '', it.sermon.title), el('span', '', it.sermon.date || ''));
      $('stage').append(card);
      choices(it.choices, 0, right => {
        settle(right, right ? 1 : 0, right ? S.right : fill(S.answer_was, { answer: it.sermon.place }));
        sermonSource(it, null);
      }, true);
    },
    'sermon-timeline'(){
      const set = shuffle(current.set.slice());
      $('prompt').textContent = G.prompt;
      const list = el('ol', 'order');
      const draw = focusKey => {
        list.textContent = '';
        set.forEach((it, i) => {
          const li = el('li'), t = el('span', 't', it.sermon.title);
          li.dataset.id = it.id;
          if (answered) {
            const ok = it.sermon.day === sorted[i].sermon.day;
            li.dataset.state = ok ? 'right' : 'wrong';
            t.append(el('small', '', fill(S.sermon_facts, { date: it.sermon.date || '', place: it.sermon.place || '' })));
          }
          li.append(t);
          if (!answered) {
            const up = el('button', 'icon-btn', '↑'), down = el('button', 'icon-btn', '↓');
            up.type = down.type = 'button';
            up.setAttribute('aria-label', fill(G.up, { title: it.sermon.title }));
            down.setAttribute('aria-label', fill(G.down, { title: it.sermon.title }));
            up.disabled = i === 0; down.disabled = i === set.length - 1;
            up.dataset.key = 'u' + it.id; down.dataset.key = 'd' + it.id;
            up.addEventListener('click', () => { [set[i - 1], set[i]] = [set[i], set[i - 1]]; draw(i - 1 === 0 ? 'd' + it.id : 'u' + it.id); });
            down.addEventListener('click', () => { [set[i + 1], set[i]] = [set[i], set[i + 1]]; draw(i + 1 === set.length - 1 ? 'u' + it.id : 'd' + it.id); });
            li.append(up, down);
          }
          list.append(li);
        });
        if (focusKey) { const f = list.querySelector('[data-key="' + focusKey + '"]'); if (f) f.focus(); }
      };
      const sorted = current.set.slice().sort((a, b) => a.sermon.day < b.sermon.day ? -1 : 1);
      draw();
      const check = button('btn-primary', G.check, () => {
        if (answered) return;
        const n = set.filter((it, i) => it.sermon.day === sorted[i].sermon.day).length;
        answered = true;
        check.remove();
        draw();
        settle(n === set.length, n, fill(G.in_place, { count: n }));
        const box = el('figure', 'source'), ol = el('ol', 'facts');
        sorted.forEach(it => ol.append(el('li', '', it.sermon.title + ' · ' + it.sermon.code + ' · ' + fill(S.sermon_facts, { date: it.sermon.date || '', place: it.sermon.place || '' }))));
        box.append(ol);
        $('source').append(box);
      });
      $('stage').append(list, check);
    },
    'verse-builder'(){
      const it = current.item, words = it.text.split(/\s+/).filter(Boolean), lv = level();
      $('prompt').textContent = G.prompt;
      let pieces = [];
      if (lv === 'easy') { for (let i = 0; i < words.length; i += 3) pieces.push(words.slice(i, i + 3).join(' ')); }
      else pieces = words.slice();
      if (lv === 'hard') {
        const mine = new Set(words.map(w => w.toLowerCase()));
        const others = shuffle(pool.filter(o => o.id !== it.id).flatMap(o => o.text.split(/\s+/)).filter(w => !mine.has(w.toLowerCase())));
        const extra = [...new Set(others)].slice(0, 3);
        pieces = pieces.concat(extra);
      }
      const tiles = shuffle(pieces.map((text, i) => ({ text, i })));
      const built = el('div', 'built'), pile = el('div', 'tiles'), placed = [];
      built.setAttribute('role', 'group'); built.setAttribute('aria-label', G.built || '');
      pile.setAttribute('role', 'group'); pile.setAttribute('aria-label', G.words || '');
      const drawBuilt = () => {
        built.textContent = '';
        if (!placed.length) built.append(el('span', 'empty', G.empty));
        placed.forEach((t, k) => {
          const b = el('button', 'tile', t.text);
          b.type = 'button';
          b.setAttribute('aria-label', fill(G.take_back, { word: t.text }));
          b.disabled = answered;
          if (answered) b.style.visibility = 'visible';
          b.addEventListener('click', () => {
            placed.splice(k, 1);
            t.btn.disabled = false;
            drawBuilt();
            t.btn.focus();
          });
          built.append(b);
        });
      };
      tiles.forEach(t => {
        const b = el('button', 'tile', t.text);
        b.type = 'button';
        b.addEventListener('click', () => {
          if (answered) return;
          placed.push(t); b.disabled = true; drawBuilt();
          const next = [...pile.querySelectorAll('.tile')].find(x => !x.disabled);
          (next || check).focus();
        });
        t.btn = b;
        pile.append(b);
      });
      const tools = el('div', 'tools');
      const clear = button('btn-secondary', G.clear, () => { placed.splice(0).forEach(t => { t.btn.disabled = false; }); drawBuilt(); });
      const check = button('btn-primary', G.check, () => {
        if (answered || !placed.length) return;
        const right = placed.map(t => t.text).join(' ') === words.join(' ');
        answered = true;
        tools.remove();
        pile.remove();
        drawBuilt();
        settle(right, right ? 1 : 0);
        scriptureSource(it.text, it.ref);
      });
      tools.append(check, clear);
      drawBuilt();
      $('stage').append(built, pile, tools);
    },
    'bible-journeys'(){
      const it = current.item, stops = current.stops, n = stops.indexOf(it);
      drawMap(stops, n);
      $('prompt').textContent = fill(G.stop_of, { n: n + 1, total: stops.length, place: it.place });
      $('stage').append(el('p', 'question', it.question));
      choices(it.answers, it.correct, right => {
        settle(right, right ? 1 : 0, right ? S.right : fill(S.answer_was, { answer: it.answers[it.correct] }));
        scriptureSource(null, it.ref);
      });
    },
  };

  /* The map: the land, the route so far, and this stop */
  function drawMap(stops, here){
    const svg = $('map');
    if (!svg) return;
    const xy = s => [s.lon + 180, 90 - s.lat];
    const pts = stops.map(xy);
    let x0 = Math.min(...pts.map(p => p[0])), x1 = Math.max(...pts.map(p => p[0]));
    let y0 = Math.min(...pts.map(p => p[1])), y1 = Math.max(...pts.map(p => p[1]));
    const pad = 2.5, w0 = Math.max(x1 - x0 + 2 * pad, 10), h0 = Math.max(y1 - y0 + 2 * pad, 6.5);
    const w = Math.max(w0, h0 * 1.4), h = Math.max(h0, w0 / 1.8);
    const cx = (x0 + x1) / 2, cy = (y0 + y1) / 2;
    svg.setAttribute('viewBox', [cx - w / 2, cy - h / 2, w, h].map(v => v.toFixed(2)).join(' '));
    const unit = w / 60;
    $('map-title').textContent = fill(G.map, { journey: stops[0].journey }) + '. ' + fill(G.stop_of, { n: here + 1, total: stops.length, place: stops[here].place });
    const g = $('map-route');
    g.textContent = '';
    const NS = 'http://www.w3.org/2000/svg';
    const line = document.createElementNS(NS, 'polyline');
    line.setAttribute('class', 'route');
    line.setAttribute('points', pts.map(p => p.join(',')).join(' '));
    line.style.strokeWidth = (unit * 0.35).toFixed(3);
    g.append(line);
    const seen = new Set();
    stops.forEach((s, i) => {
      const [x, y] = pts[i];
      const c = document.createElementNS(NS, 'circle');
      c.setAttribute('cx', x); c.setAttribute('cy', y); c.setAttribute('r', (unit * (i === here ? 0.9 : 0.6)).toFixed(3));
      c.setAttribute('class', 'stop' + (i === here ? ' here' : i < here ? ' done' : ''));
      c.style.strokeWidth = (unit * 0.2).toFixed(3);
      g.append(c);
      if ((i <= here) && !seen.has(s.place)) {
        seen.add(s.place);
        const t = document.createElementNS(NS, 'text');
        /* Labels on the right half point inwards, so they stay on the map */
        const right = x > cx;
        t.setAttribute('x', right ? x - unit * 1.1 : x + unit * 1.1); t.setAttribute('y', y + unit * 0.5);
        if (right) t.setAttribute('text-anchor', 'end');
        t.setAttribute('font-size', (unit * 1.9).toFixed(3));
        t.style.strokeWidth = (unit * 0.45).toFixed(3);
        t.textContent = s.place;
        g.append(t);
      }
    });
  }

  /* The end ----------------------------------------------------------------- */
  function finish(){
    const ranked = players.map((p, i) => ({ ...p, i })).sort((a, b) => b.score - a.score);
    const top = ranked[0].score, winners = ranked.filter(p => p.score === top);
    $('final-title').textContent = S.final_title;
    $('final-sub').textContent = players.length === 1 ? fill(S.final_one, { points: points(top) })
      : winners.length > 1 ? S.final_tie : fill(S.final_many, { name: winners[0].name });
    const rows = $('frows');
    rows.textContent = '';
    ranked.forEach(p => {
      const li = el('li');
      li.dataset.team = p.i;
      if (players.length > 1 && p.score === top) li.classList.add('win');
      const dot = el('span', 'dot'); dot.setAttribute('aria-hidden', 'true');
      li.append(dot, el('span', 'nm', p.name), el('span', 'sc', String(p.score)));
      li.setAttribute('aria-label', fill(S.score_line, { name: p.name, points: points(p.score) }));
      rows.append(li);
    });
    open($('final'), $('again'));
    report();
  }
  $('again').addEventListener('click', () => { close($('final')); start(); });
  $('final-menu').addEventListener('click', () => { close($('final')); $('game').hidden = true; $('menu').hidden = false; drawJourneys(); checkEnough(); $('start-btn').focus(); });

  /* A finished game counts in the League, as the classic games' do
     (public/classic/scores.js). Never an error on the page. */
  function report(){
    if (reported) return;
    reported = true;
    // Offline, or if sending fails: kept for the platform to send when the
    // connection returns (public/app/outbox.js, Milestone 12).
    const keep = () => {
      try {
        const who = document.documentElement.dataset.me || localStorage.getItem('ff.who'); if (!who) return;
        const list = JSON.parse(localStorage.getItem('ff.outbox') || '[]');
        list.push({ game: kind, at: Date.now(), who });
        localStorage.setItem('ff.outbox', JSON.stringify(list.slice(-50)));
      } catch (e) {}
    };
    if (navigator.onLine === false || !window.fetch) { keep(); return; }
    try {
      fetch('/scores/classic', {
        method: 'POST', credentials: 'same-origin', keepalive: true,
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': D.token || '', 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify({ game: kind }),
      }).catch(keep);
    } catch (e) { keep(); }
  }

  /* Dialogs ----------------------------------------------------------------- */
  let opener = null;
  function open(scrim, focus){
    opener = document.activeElement;
    scrim.hidden = false;
    (focus || scrim.querySelector('button,textarea')).focus();
  }
  function close(scrim){
    scrim.hidden = true;
    if (opener && document.body.contains(opener) && !opener.closest('[hidden]')) opener.focus();
  }
  document.querySelectorAll('.scrim [data-close]').forEach(b => b.addEventListener('click', () => close(b.closest('.scrim'))));
  document.addEventListener('keydown', e => {
    const scrim = [...document.querySelectorAll('.scrim')].find(s => !s.hidden);
    if (e.key === 'Escape' && scrim && scrim.id !== 'final') { close(scrim); return; }
    if (scrim) {
      if (e.key === 'Tab') {
        const f = [...scrim.querySelectorAll('button,textarea,input')].filter(x => !x.disabled && !x.hidden);
        if (!f.length) return;
        const first = f[0], last = f[f.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
      }
      return;
    }
    if ($('game').hidden || e.altKey || e.ctrlKey || e.metaKey) return;
    const t = e.target;
    if (t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA')) return;
    /* 1 to 4 choose an answer */
    if (/^[1-4]$/.test(e.key) && !answered) {
      const b = document.querySelectorAll('#stage .choice')[Number(e.key) - 1];
      if (b) { e.preventDefault(); b.click(); }
    }
  });
  $('howto-open').addEventListener('click', () => open($('howto')));

  /* Flagging one item (grown-ups) ------------------------------------------ */
  const flaggable = () => !!(current && (current.item || null));
  const flagBtn = $('flag-open'), flagForm = $('flag-form');
  if (flagBtn && flagForm) {
    flagBtn.addEventListener('click', () => { $('flag-status').textContent = ''; $('flag-reason').value = ''; open($('flag'), $('flag-reason')); });
    flagForm.addEventListener('submit', async e => {
      e.preventDefault();
      const item = current && current.item, reason = $('flag-reason').value.trim();
      if (!item || reason.length < 3) { $('flag-reason').focus(); return; }
      try {
        const res = await fetch('/games/items/' + item.id + '/flag', {
          method: 'POST', credentials: 'same-origin',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': D.token || '', 'X-Requested-With': 'XMLHttpRequest' },
          body: JSON.stringify({ reason }),
        });
        if (!res.ok) throw new Error(String(res.status));
        /* Out of this game at once: no later turn deals it again. */
        pool = pool.filter(x => x.id !== item.id);
        turns.slice(at + 1).forEach((t, k) => {
          if (t.item && t.item.id === item.id) {
            const spare = pool.filter(x => x.journey === undefined || x.journey === t.item.journey);
            if (kind === 'bible-journeys') t.skip = true; else if (spare.length) t.item = spare[Math.floor(Math.random() * spare.length)];
          }
        });
        turns = turns.filter(t => !t.skip);
        flagBtn.hidden = true;
        close($('flag'));
        announce(S.flag_done);
        $('verdict').textContent = S.flag_done;
        $('next').focus();
      } catch (err) {
        $('flag-status').textContent = S.flag_failed;
      }
    });
  }
})();

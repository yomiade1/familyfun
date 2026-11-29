/* Family Fun: practice without a connection (Milestone 12).
   With a connection, practice is the server's pages and forms, unchanged.
   Without one (the page was opened from the copy kept on this device, or the
   connection dropped mid-quiz), this script plays the quiz in the page from
   the copy of it the page carries (#practice-data), checking answers on the
   device and showing each question's reference, as the server would. Every
   word comes from the page (translation files). */
(() => {
  'use strict';
  const section = document.querySelector('section.practice');
  const box = document.getElementById('practice-data');
  if (!section || !box) return;
  let D;
  try { D = JSON.parse(box.textContent); } catch (e) { return; }
  const S = D.strings || {}, Q = D.questions || [];
  if (!Q.length) return;
  const fill = (str, vals) => String(str || '').replace(/:(\w+)/g, (all, k) => (k in vals ? vals[k] : all));
  const el = (tag, attrs, ...kids) => {
    const n = document.createElement(tag);
    for (const [k, v] of Object.entries(attrs || {})) {
      if (k === 'class') n.className = v; else if (k === 'text') n.textContent = v; else n.setAttribute(k, v);
    }
    for (const k of kids) if (k) n.append(k);
    return n;
  };
  const icon = (id, cls) => {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
    svg.setAttribute('class', 'ic ' + (cls || '')); svg.setAttribute('aria-hidden', 'true');
    const use = document.createElementNS('http://www.w3.org/2000/svg', 'use'); use.setAttribute('href', '#' + id);
    svg.append(use); return svg;
  };

  let started = false, n = 0, score = 0;
  const note = () => el('p', { class: ['note', 'offline-practice'].join(' '), text: S.offline });

  function question(){
    const q = Q[n];
    section.replaceChildren();
    section.classList.remove('done');
    section.setAttribute('aria-labelledby', 'qtext');
    section.append(note());
    section.append(el('div', { class: 'g-top' }, el('span', { text: fill(S.progress, { n: n + 1, total: Q.length }) }), el('span', { class: 'muted', text: D.title })));
    const h = el('h1', { class: 'qtext', id: 'qtext', tabindex: '-1', text: q.text });
    section.append(h);
    const list = el('ul', { class: 'answers' });
    q.answers.forEach((a, k) => {
      const b = el('button', { class: 'b' + k, type: 'button', 'aria-label': fill(S.answer_label, { shape: (S.shapes || [])[k] || '', answer: a }) },
        icon('s' + k, 'fill'), el('span', { text: a }));
      b.addEventListener('click', () => answer(k));
      list.append(el('li', {}, b));
    });
    section.append(list);
    section.append(el('p', { class: 'note', text: S.choose }));
    h.focus();
  }

  function answer(k){
    const q = Q[n], right = k === q.correct;
    if (right) score++;
    section.querySelectorAll(['.answers', 'button'].join(' ')).forEach((b, i) => {
      b.disabled = true;
      b.classList.add(i === q.correct ? 'right' : (i === k ? 'mine' : 'dim'));
      if (i === k && i !== q.correct) b.classList.add('dim');
      let label = fill(S.answer_label, { shape: (S.shapes || [])[i] || '', answer: q.answers[i] });
      if (i === q.correct) { label += ', ' + S.right_answer; b.append(icon('i-check', 'tick')); }
      if (i === k) label += ', ' + S.your_answer;
      b.setAttribute('aria-label', label);
    });
    const choose = section.querySelector('.answers + .note'); if (choose) choose.remove();
    const result = el('div', { class: 'result-box', id: 'result', tabindex: '-1' },
      el('p', { class: 'result ' + (right ? 'ok' : 'no'), role: 'status', text: right ? S.correct : fill(S.wrong, { answer: q.answers[q.correct] }) }));
    if (q.ref) { const r = document.createElement('div'); r.innerHTML = q.ref; result.append(...r.childNodes); }
    const next = el('button', { class: ['btn', 'gold', 'big'].join(' '), id: 'next', type: 'button' }, document.createTextNode(n + 1 < Q.length ? S.next : S.finish), icon('i-go'));
    next.addEventListener('click', () => { n++; if (n < Q.length) question(); else done(); });
    result.append(next);
    section.append(result);
    result.focus();
  }

  function done(){
    section.replaceChildren();
    section.classList.add('done');
    section.setAttribute('aria-labelledby', 'done-title');
    section.append(note(), el('p', { class: 'eyebrow', text: D.title }));
    const h = el('h1', { id: 'done-title', tabindex: '-1', text: S.done_title });
    section.append(h, el('p', { class: 'qtext', text: fill(S.score, { score, total: Q.length }) }));
    const again = el('button', { class: ['btn', 'gold'].join(' '), type: 'button', text: S.again });
    again.addEventListener('click', start);
    section.append(el('div', { class: 'bar-acts' }, again,
      el('a', { class: ['btn', 'ghost'].join(' '), href: '/packs/' + D.pack, text: S.back }), el('a', { class: ['btn', 'ghost'].join(' '), href: '/play', text: S.all_games })));
    h.focus();
  }

  function start(){
    started = true; n = 0; score = 0;
    // The flag form after an answer needs the network; it goes while offline.
    document.querySelectorAll('form[action="/flags"]').forEach(f => (f.closest('.card') || f).remove());
    question();
  }

  // Opened with no connection: practise here from the first question.
  if (navigator.onLine === false) start();
  // The connection dropped mid-quiz: start again here, on this device.
  const form = section.querySelector('form');
  if (form) form.addEventListener('submit', e => {
    if (started || navigator.onLine !== false) return;
    e.preventDefault();
    start();
  });
})();

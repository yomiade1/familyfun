/* Family Fun: the Studio's quiz editor. Adds and removes questions, shows the
   reference fields for the chosen shelf, keeps a draft as you type, and runs
   the sermon picker (catalogue search, paragraph, exact quotes). The article
   editor (Milestone 10) uses it too: its quotes are the boxes, and it adds
   the topics for the chosen shelf, a city to fill in a place, and buttons
   for the simple formatting. The steward's editor for the Bible and Message
   games' items (Milestone 11) uses its pickers, with no autosave. Without this script the form still works with
   its own buttons. Every word shown comes from the page (translation files). */
(() => {
  'use strict';
  const form = document.getElementById('quiz') || document.getElementById('article') || document.getElementById('game-item');
  if (!form) return;
  let data = {};
  try { data = JSON.parse(document.getElementById('studio-data').textContent) || {}; } catch (e) {}
  const S = data.strings || {};
  const $ = (s, r) => (r || document).querySelector(s), $$ = (s, r) => [...(r || document).querySelectorAll(s)];
  const qs = $('#qs'), tpl = $('#q-template'), status = $('#autosave');
  const token = ($('input[name="_token"]', form) || {}).value || '';

  $$('[data-js]', form).forEach(el => { el.hidden = false; });

  /* Numbering ---------------------------------------------------------- */
  function renumber(){
    $$('[data-q]', qs).forEach((box, i) => {
      const n = String(i + 1);
      $$('[data-name]', box).forEach(el => { el.name = el.dataset.name.replace('#', i); });
      $$('[data-id]', box).forEach(el => {
        const id = el.dataset.id.replace('#', i);
        if (el.tagName === 'LABEL') el.htmlFor = id; else el.id = id;
      });
      $$('[data-tpl]', box).forEach(el => { el.textContent = el.dataset.tpl.replace(':n', n); });
      $$('[data-aria-tpl]', box).forEach(el => { el.setAttribute('aria-label', el.dataset.ariaTpl.replace(':n', n)); });
      $$('[data-value-tpl]', box).forEach(el => { el.value = el.dataset.valueTpl.replace(':i', i); });
      $$('[data-act="q-del"]', box).forEach(el => { el.hidden = $$('[data-q]', qs).length < 2; });
    });
  }
  function addQuestion(){
    const node = tpl.content.firstElementChild.cloneNode(true);
    qs.append(node);
    $$('[data-js]', node).forEach(el => { el.hidden = false; });
    showShelf();
    renumber();
    const first = $('input[type="text"], input:not([type])', node);
    if (first) first.focus();
    changed();
  }
  function removeQuestion(box){
    const next = box.nextElementSibling || box.previousElementSibling;
    box.remove();
    renumber();
    const focus = next && $('input', next);
    if (focus) focus.focus();
    changed();
  }

  /* Shelf -------------------------------------------------------------- */
  const shelf = $('#shelf');
  const topic = $('#topic');
  function showShelf(){
    $$('[data-ref]', form).forEach(el => { el.hidden = el.dataset.ref !== shelf.value; });
    if (topic) {
      $$('option', topic).forEach(o => { o.hidden = o.disabled = o.dataset.shelf !== shelf.value; });
      if (topic.selectedOptions[0] && topic.selectedOptions[0].disabled) topic.value = ($('option:not([disabled])', topic) || {}).value || '';
    }
  }
  if (topic) showShelf();
  if (shelf) shelf.addEventListener('change', showShelf);

  /* Autosave ----------------------------------------------------------- */
  let timer = 0, busy = false, again = false;
  function say(text){ if (status && status.textContent !== text) status.textContent = text; }
  function changed(){ if (!form.dataset.autosave) return; clearTimeout(timer); timer = setTimeout(save, 1500); }
  async function save(){
    if (busy) { again = true; return; }
    busy = true; again = false;
    say(S.saving || '');
    try {
      const body = new FormData(form);
      body.delete('_method');
      ['image', 'remove_image'].forEach(k => body.delete(k));
      const res = await fetch(form.dataset.autosave, { method: 'POST', body, headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token }, credentials: 'same-origin' });
      say(res.ok ? (S.saved || '') : (S.failed || ''));
      if (!res.ok) timer = setTimeout(save, 8000);
    } catch (e) {
      say(S.failed || '');
      timer = setTimeout(save, 8000);
    }
    busy = false;
    if (again) changed();
  }
  form.addEventListener('input', e => { if (!e.target.closest('[data-act="find"], [data-f="search"], [data-f="from"], [data-f="upto"]')) changed(); });
  form.addEventListener('change', e => {
    const f = e.target.dataset.f;
    if (f === 'sermon' || f === 'paragraph') setQuote(e.target.closest('[data-q]'), '');
    if (!e.target.closest('[data-act="find"], [data-f="search"], [data-f="from"], [data-f="upto"]')) changed();
  });

  /* Sermon picker ------------------------------------------------------ */
  const get = async url => {
    const res = await fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
    if (!res.ok) throw new Error(String(res.status));
    return res.json();
  };
  const field = (box, f) => $(`[data-f="${f}"]`, box);
  function setQuote(box, text){
    if (!box) return;
    field(box, 'quote').value = text;
    const fig = $('[data-quote-box]', box);
    $('[data-quote-text]', box).textContent = text;
    fig.hidden = !text;
    const un = $('[data-act="unquote"]', box);
    if (un) un.hidden = !text;
  }
  function pickButton(label, onPick){
    const li = document.createElement('li'), b = document.createElement('button');
    b.type = 'button'; b.className = 'pick'; b.textContent = label;
    b.addEventListener('click', onPick);
    li.append(b);
    return li;
  }
  const finds = new WeakMap();
  async function find(input){
    const box = input.closest('[data-q]'), list = $('[data-picks]', box), q = input.value.trim();
    list.textContent = '';
    if (!q) return;
    try {
      const res = await get('/studio/sermons?q=' + encodeURIComponent(q));
      if (input.value.trim() !== q) return;
      if (!res.sermons.length) { const li = document.createElement('li'); li.className = 'muted'; li.textContent = S.noneFound || ''; list.append(li); return; }
      res.sermons.forEach(s => list.append(pickButton(s.label, () => {
        field(box, 'sermon').value = s.code;
        $('[data-chosen]', box).textContent = (S.chosen || ':label').replace(':label', s.label);
        setQuote(box, '');
        list.textContent = '';
        input.value = '';
        (field(box, 'paragraph') || field(box, 'sermon')).focus();
        changed();
      })));
    } catch (e) {}
  }
  let paraText = new WeakMap();
  async function showParagraph(box){
    const code = field(box, 'sermon').value.trim(), n = parseInt(field(box, 'paragraph').value, 10);
    const panel = $('[data-para]', box), text = $('[data-para-text]', box);
    if (!panel) return;
    panel.hidden = false;
    if (!code || !n) { text.textContent = S.noParagraph || ''; paraText.delete(box); return; }
    try {
      const res = await get('/studio/sermons/' + encodeURIComponent(code) + '/' + n);
      text.textContent = res.text;
      paraText.set(box, res.text);
      const words = res.text.match(/\S+/g) || [];
      field(box, 'from').value = 1; field(box, 'from').max = words.length;
      field(box, 'upto').value = words.length; field(box, 'upto').max = words.length;
      $('[data-chosen]', box).textContent = (S.chosen || ':label').replace(':label', res.label);
    } catch (e) {
      text.textContent = S.noParagraph || '';
      paraText.delete(box);
    }
  }
  /* The exact words from word `from` to word `upto`, as a continuous part of the paragraph. */
  function wordsOf(text, from, upto){
    const spans = [...text.matchAll(/\S+/g)];
    if (!spans.length) return '';
    from = Math.max(1, Math.min(spans.length, from || 1));
    upto = Math.max(from, Math.min(spans.length, upto || spans.length));
    const a = spans[from - 1], b = spans[upto - 1];
    return text.slice(a.index, b.index + b[0].length);
  }
  async function searchText(box){
    const q = field(box, 'search').value.trim(), list = $('[data-hits]', box);
    list.textContent = '';
    if (!q) return;
    try {
      const res = await get('/studio/text?q=' + encodeURIComponent(q));
      if (!res.results.length) { const li = document.createElement('li'); li.className = 'muted'; li.textContent = S.searchNone || ''; list.append(li); return; }
      res.results.forEach(r => {
        const li = pickButton((S.use || '').replace(':n', r.number).replace(':code', r.code), () => {
          field(box, 'sermon').value = r.code;
          field(box, 'paragraph').value = r.number;
          setQuote(box, '');
          list.textContent = '';
          showParagraph(box);
          changed();
        });
        const p = document.createElement('p'); p.className = 'muted'; p.classList.add('fine'); p.textContent = r.label + ' · ' + r.snippet;
        li.append(p);
        list.append(li);
      });
    } catch (e) {}
  }

  form.addEventListener('input', e => {
    const t = e.target;
    if (t.matches('[data-act="find"]')) { clearTimeout(finds.get(t)); finds.set(t, setTimeout(() => find(t), 250)); }
  });
  form.addEventListener('keydown', e => {
    if (e.key === 'Enter' && e.target.matches('[data-act="find"], [data-f="search"]')) {
      e.preventDefault();
      const box = e.target.closest('[data-q]');
      if (e.target.matches('[data-f="search"]')) searchText(box); else find(e.target);
    }
  });
  form.addEventListener('click', e => {
    const b = e.target.closest('[data-act]');
    if (!b || b.matches('input')) return;
    const box = b.closest('[data-q]'), act = b.dataset.act;
    if (act === 'q-add') { e.preventDefault(); addQuestion(); }
    else if (act === 'q-del') { e.preventDefault(); removeQuestion(box); }
    else if (act === 'show-para') showParagraph(box);
    else if (act === 'search') searchText(box);
    else if (act === 'unquote') { setQuote(box, ''); changed(); }
    else if (act === 'quote-all' || act === 'quote-words' || act === 'quote-selected') {
      const text = paraText.get(box);
      if (!text) return;
      let quote = text;
      if (act === 'quote-words') quote = wordsOf(text, parseInt(field(box, 'from').value, 10), parseInt(field(box, 'upto').value, 10));
      if (act === 'quote-selected') {
        const sel = String(window.getSelection ? window.getSelection() : '').trim();
        if (!sel || !text.includes(sel)) return;
        quote = sel;
      }
      setQuote(box, quote);
      changed();
    }
  });

  /* The article editor: a city fills in the place; buttons add the simple formatting */
  const city = $('#city');
  if (city) city.addEventListener('change', () => {
    const o = city.selectedOptions[0];
    if (!o || !o.value) return;
    $('#place').value = o.dataset.name; $('#lat').value = o.dataset.lat; $('#lon').value = o.dataset.lon;
    changed();
  });
  const text = $('#body');
  $$('[data-fmt]', form).forEach(b => b.addEventListener('click', () => {
    const a = text.selectionStart, z = text.selectionEnd, v = text.value, sel = v.slice(a, z), f = b.dataset.fmt;
    const lineStart = v.lastIndexOf('\n', a - 1) + 1;
    let out, from = a;
    if (f === 'bold') out = '**' + sel + '**';
    else if (f === 'italic') out = '_' + sel + '_';
    else { from = lineStart; out = (f === 'heading' ? '## ' : '- ') + v.slice(lineStart, z); }
    text.setRangeText(out, from, z, 'end');
    text.focus();
    changed();
  }));

  renumber();
})();

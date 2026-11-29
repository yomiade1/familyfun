/* Family Fun: the Play screen. Filters the games on the page as you type or
   choose an age, with no reload. Without this script the form still works:
   it asks the server for the same filtered list. Every word shown comes
   from the page (translation files). */
(() => {
  'use strict';
  const form = document.getElementById('finder');
  if (!form) return;
  let data = {};
  try { data = JSON.parse(document.getElementById('play-data').textContent) || {}; } catch (e) {}
  const found = document.getElementById('found'), q = document.getElementById('q');
  const fold = s => String(s || '').toLowerCase().replace(/[’‘]/g, "'");

  function apply(){
    const words = fold(q.value).trim().split(/\s+/).filter(Boolean);
    const checked = form.querySelector('input[name="age"]:checked');
    const age = checked && checked.value ? parseInt(checked.value, 10) : null;
    let count = 0;
    document.querySelectorAll('section.shelf').forEach(shelf => {
      const items = [...shelf.querySelectorAll('.lib > li')];
      let here = 0;
      items.forEach(li => {
        const min = li.dataset.minAge === '' ? null : parseInt(li.dataset.minAge, 10);
        const text = li.dataset.text || '';
        const show = (age === null || min === null || min <= age) && words.every(w => text.includes(w));
        li.hidden = !show;
        if (show) here++;
      });
      count += here;
      shelf.querySelectorAll('.packs > li').forEach(li => { li.hidden = !words.every(w => (li.dataset.text || '').includes(w)); });
      const none = shelf.querySelector('.none');
      if (none && items.length) none.hidden = here > 0;
    });
    const text = (data.found && data.found[count]) || '';
    if (found && found.textContent !== text) found.textContent = text;

    const params = new URLSearchParams();
    if (q.value.trim()) params.set('q', q.value.trim());
    if (age !== null) params.set('age', String(age));
    const url = location.pathname + (params.toString() ? '?' + params : '');
    try { history.replaceState(null, '', url); } catch (e) {}
  }

  let timer = 0;
  q.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(apply, 120); });
  form.addEventListener('change', apply);
  form.addEventListener('submit', e => { e.preventDefault(); clearTimeout(timer); apply(); });
  const button = document.getElementById('apply');
  if (button) button.hidden = true;
})();

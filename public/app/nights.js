/* Game nights (Milestone 7): the countdown on Home, "Remind me" without
   leaving the page, and the form's helper that shows the chosen time in
   every home. Every word shown comes from the page. */
(() => {
  'use strict';
  const $ = (s, el) => (el || document).querySelector(s);
  const $$ = (s, el) => [...(el || document).querySelectorAll(s)];
  // shell.js runs after this script, so window.FF is looked up when needed.
  const FF = () => window.FF || {};

  /* The countdown: days, hours, minutes and seconds to the start */
  $$('.cd[data-to]').forEach(cd => {
    const to = +cd.dataset.to, cells = $$('[data-cd]', cd);
    let id = 0;
    const tick = () => {
      const s = Math.max(0, Math.floor((to - Date.now()) / 1000));
      const parts = [Math.floor(s / 86400), Math.floor(s / 3600) % 24, Math.floor(s / 60) % 60, s % 60];
      cells.forEach(el => { const v = String(parts[+el.dataset.cd]).padStart(2, '0'); if (el.textContent !== v) el.textContent = v; });
      if (!s) clearInterval(id);
    };
    id = setInterval(tick, 1000); tick();
  });

  /* "Remind me": remembered on the server, then the calendar file downloads */
  document.addEventListener('submit', e => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || form.dataset.remind !== 'on' || !window.fetch) return;
    e.preventDefault();
    const btn = $('button', form); btn.disabled = true;
    fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(r => {
        if (!r.ok) throw new Error(String(r.status));
        const a = document.createElement('a');
        a.href = form.dataset.calendar; a.download = ''; a.hidden = true;
        document.body.append(a); a.click(); a.parentNode.removeChild(a);
        // The same form now stops the reminders.
        const m = document.createElement('input'); m.type = 'hidden'; m.name = '_method'; m.value = 'delete';
        form.append(m); form.dataset.remind = 'off';
        btn.textContent = form.dataset.stop; btn.classList.add('plain');
        if (FF().toast) FF().toast(form.dataset.done);
      })
      .catch(() => { form.dataset.remind = 'send'; form.submit(); })
      .finally(() => { btn.disabled = false; });
  });

  /* The form's helper: the chosen time in every home, as it is typed */
  const form = $('#night-form');
  if (form && window.fetch) {
    const box = $('#times'), date = $('#date', form), time = $('#time', form);
    let timer = 0, n = 0;
    const update = () => {
      clearTimeout(timer);
      timer = setTimeout(() => {
        const ask = ++n, q = new URLSearchParams({ date: date.value, time: time.value });
        fetch(form.dataset.times + '?' + q, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
          .then(r => (r.ok ? r.json() : null))
          .then(j => { if (j && ask === n) box.innerHTML = j.html; })
          .catch(() => {});
      }, 250);
    };
    [date, time].forEach(el => { el.addEventListener('input', update); el.addEventListener('change', update); });
  }
})();

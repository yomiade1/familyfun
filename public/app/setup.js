/* First-run setup: preview the chosen colours, and guess the time zone. */
(() => {
  'use strict';
  const root = document.documentElement;
  document.querySelectorAll('input[name="accent"]').forEach(r => r.addEventListener('change', () => { if (r.checked) root.dataset.accent = r.value; }));

  const tz = document.getElementById('timezone');
  if (tz && tz.dataset.guess === '1') {
    try {
      const guess = Intl.DateTimeFormat().resolvedOptions().timeZone;
      if (guess && [...tz.options].some(o => o.value === guess)) tz.value = guess;
    } catch (e) {}
  }

  const errors = document.getElementById('errors');
  if (errors) errors.focus();
})();

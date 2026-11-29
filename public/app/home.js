/* Home (Milestone 7): the globe of the family's homes, and each person's
   local time and part of the day, kept up to date. */
(() => {
  'use strict';
  let data = {};
  try { data = JSON.parse(document.getElementById('home-data').textContent) || {}; } catch (e) {}
  const lite = () => document.documentElement.classList.contains('lite');

  /* The globe stands still under data saver and reduced motion (globe.js) */
  const cv = document.getElementById('globe');
  if (cv && window.FFGlobe) {
    const globe = window.FFGlobe(cv, Array.isArray(data.places) ? data.places : [], { still: lite() });
    globe.start();
    window.FF = Object.assign(window.FF || {}, { globe });
    // The data saver switch in the top bar takes effect at once.
    const sw = document.getElementById('lite');
    if (sw) sw.addEventListener('click', () => setTimeout(() => globe.still(lite()), 0));
  }

  /* Around the family */
  const lang = document.documentElement.lang || 'en';
  const fmt = (tz, o) => { try { return new Intl.DateTimeFormat(lang, Object.assign({ timeZone: tz }, o)).format(new Date()); } catch (e) { return ''; } };
  const part = h => (h >= 6 && h < 19 ? 'day' : h >= 19 && h < 23 ? 'evening' : 'night');
  const people = [...document.querySelectorAll('#around [data-tz]')];
  const tick = () => people.forEach(li => {
    const tz = li.dataset.tz, clock = li.querySelector('[data-clock]'), tag = li.querySelector('[data-part]');
    const t = fmt(tz, { hour: 'numeric', minute: '2-digit' });
    if (t && clock.textContent !== t) clock.textContent = t;
    const h = parseInt(fmt(tz, { hour: 'numeric', hourCycle: 'h23' }), 10);
    if (isNaN(h) || !data.parts) return;
    const p = part(h % 24);
    if (tag.textContent !== data.parts[p]) tag.textContent = data.parts[p];
    li.classList.toggle('away', p === 'night');
  });
  if (people.length) setInterval(tick, 30000);
})();

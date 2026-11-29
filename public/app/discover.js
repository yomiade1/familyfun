/* Family Fun: Discover (Milestone 10). Reads an article aloud with the
   browser's own speech, shows its picture (lazily, and under data saver
   only when asked), and draws the atlas globe. Every word shown comes from
   the page (translation files). */
(() => {
  'use strict';
  const $ = (s, r) => (r || document).querySelector(s);
  let data = {};
  try { data = JSON.parse(($('#discover-data') || {}).textContent || '{}') || {}; } catch (e) {}
  const lite = () => document.documentElement.classList.contains('lite');

  /* Read aloud: the title, then the article's own words and quotes */
  const btn = $('#read-aloud'), synth = window.speechSynthesis;
  if (btn && synth && window.SpeechSynthesisUtterance) {
    btn.hidden = false;
    const stop = () => { synth.cancel(); btn.textContent = data.read || btn.textContent; btn.setAttribute('aria-pressed', 'false'); };
    btn.addEventListener('click', () => {
      if (btn.getAttribute('aria-pressed') === 'true') { stop(); return; }
      synth.cancel();
      const parts = [$('#art-title'), ...document.querySelectorAll(['h2', 'p', 'li', 'blockquote', 'figcaption', 'dt', 'dd'].map(t => '#art-text ' + t).join())]
        .map(el => el && el.textContent.replace(/\s+/g, ' ').trim()).filter(Boolean);
      parts.forEach((text, i) => {
        const u = new SpeechSynthesisUtterance(text);
        if (data.lang) u.lang = data.lang;
        if (i === parts.length - 1) u.onend = stop;
        synth.speak(u);
      });
      btn.textContent = data.stop || btn.textContent;
      btn.setAttribute('aria-pressed', 'true');
    });
    window.addEventListener('pagehide', () => synth.cancel());
  }

  /* The picture: lazy-loaded; under data saver, absent until tapped */
  const fig = $('[data-pic]');
  if (fig) {
    const img = $('img', fig), ask = $('.art-pic-ask', fig);
    const show = () => { img.src = fig.dataset.src; img.hidden = false; ask.hidden = true; };
    if (lite()) {
      ask.hidden = false;
      $('[data-act="pic"]', fig).addEventListener('click', show);
    } else show();
  }

  /* The atlas: the globe from Home, without arcs, standing still under data saver */
  const cv = $('#atlas-globe');
  if (cv && window.FFGlobe) {
    const globe = window.FFGlobe(cv, Array.isArray(data.places) ? data.places : [], { still: lite(), arcs: false, lon: data.lon });
    globe.start();
    window.FF = Object.assign(window.FF || {}, { globe });
    const sw = $('#lite');
    if (sw) sw.addEventListener('click', () => setTimeout(() => globe.still(lite()), 0));
  }
})();

/* Family Fun: the frame a classic game opens in. The game page is shown
   unchanged beneath a slim bar. Links inside the game that lead away from it
   ("All games", an age page, another game) open on the platform instead of
   inside the frame. */
(() => {
  'use strict';
  const frame = document.getElementById('game');
  if (!frame) return;
  let data = {};
  try { data = JSON.parse(document.getElementById('frame-data').textContent) || {}; } catch (e) {}
  const back = data.back || '/play', ages = data.ages || {}, current = data.slug || '';

  /* Where a link inside the game should lead, or null to let the game have it */
  function leadsTo(url){
    if (url.origin !== location.origin) return null;
    const path = url.pathname;
    if (path === '/classic' || path === '/classic/' || path === '/classic/index.html') return back;
    const m = path.match(/^\/classic\/([a-z0-9-]+)\.html$/);
    if (m) {
      if (Object.prototype.hasOwnProperty.call(ages, m[1])) return back + '?age=' + ages[m[1]];
      return m[1] === current ? null : '/play/' + m[1];
    }
    /* The Bible and Message games made for the platform (Milestone 11) */
    const made = path.match(/^\/games\/([a-z0-9-]+)$/);
    if (made) return made[1] === current ? null : '/play/' + made[1];
    if (!path.startsWith('/classic/')) return path + url.search + url.hash;
    return null;
  }

  /* The skip link hands focus to the game */
  const skip = document.querySelector('.skip[href="#game"]');
  if (skip) skip.addEventListener('click', e => { e.preventDefault(); frame.focus(); try { frame.contentWindow.focus(); } catch (err) {} });

  /* Once for each page the frame shows. The game can finish loading before
     this script runs (from the copy kept on the device, Milestone 12), so a
     page already there is taken up at once as well as on "load". */
  const seen = new WeakSet();
  const loaded = () => {
    let win, doc;
    try { win = frame.contentWindow; doc = frame.contentDocument; void win.location.href; } catch (e) {
      /* The frame left this site's pages: go back to the games */
      location.replace(back); return;
    }
    if (!doc || win.location.protocol === 'about:' || seen.has(doc)) return;
    seen.add(doc);
    const there = leadsTo(new URL(win.location.href));
    if (there) { location.replace(there); return; }

    doc.addEventListener('click', e => {
      if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      const a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
      if (!a || (a.target && a.target !== '_self')) return;
      let url;
      try { url = new URL(a.getAttribute('href'), doc.baseURI); } catch (err) { return; }
      const to = leadsTo(url);
      if (to) { e.preventDefault(); location.assign(to); }
    }, true);
  };
  frame.addEventListener('load', loaded);
  try {
    const doc = frame.contentDocument;
    if (doc && doc.readyState !== 'loading') loaded();
  } catch (e) { loaded(); }
})();

/* Family Fun: scores finished without a connection (Milestone 12).
   Games finished offline (public/classic/scores.js, public/app/made.js) wait
   in this browser under "ff.outbox", each with who played and when. The
   platform's pages (the family pages and the frame a game opens in) send
   them when they load with a connection and when the connection returns.
   Only the person signed in now sends their own; anyone else's wait for them.
   Never an error on the page. */
(() => {
  'use strict';
  const KEY = 'ff.outbox', WEEK = 7 * 864e5;
  const me = document.documentElement.dataset.me || '';
  const read = () => { try { const v = JSON.parse(localStorage.getItem(KEY) || '[]'); return Array.isArray(v) ? v : []; } catch (e) { return []; } };
  const write = list => { try { if (list.length) localStorage.setItem(KEY, JSON.stringify(list)); else localStorage.removeItem(KEY); } catch (e) {} };
  // Who is signed in here, for scores.js and made.js to label what they keep.
  try { if (me) localStorage.setItem('ff.who', me); } catch (e) {}

  const cookie = name => { const m = document.cookie.split('; ').find(c => c.startsWith(name + '=')); return m ? decodeURIComponent(m.slice(name.length + 1)) : ''; };
  let sending = false;
  async function flush(){
    if (sending || !me || navigator.onLine === false || !window.fetch) return;
    const now = Date.now();
    let list = read().filter(s => s && s.game && s.at > now - WEEK);
    write(list);
    const mine = list.filter(s => String(s.who) === me);
    if (!mine.length) return;
    sending = true;
    try {
      for (const s of mine) {
        let res = null;
        try {
          res = await fetch('/scores/classic', { method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': cookie('XSRF-TOKEN'), 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ game: s.game, played_at: new Date(s.at).toISOString() }) });
        } catch (e) { break; } // still no connection: try again later
        // Sent (counted or not), or refused for good: either way it leaves the queue.
        if (res.ok || (res.status >= 400 && res.status < 500 && res.status !== 419 && res.status !== 429)) {
          list = read().filter(x => !(x.game === s.game && x.at === s.at && String(x.who) === String(s.who)));
          write(list);
        } else break;
      }
    } finally { sending = false; }
  }
  window.FFOutbox = { flush };
  addEventListener('online', flush);
  if (document.readyState === 'complete') flush(); else addEventListener('load', flush);
})();

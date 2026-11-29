// The steward's Health page (Milestone 13): can this browser open the live
// connection, the way the live quiz and the Village do? Opens the socket,
// waits for the server's hello, and says what happened.
(function () {
  const el = document.getElementById('ff-health-socket');
  if (!el || el.dataset.done) return;
  el.dataset.done = '1';
  const say = ok => { el.dataset.state = ok ? 'ok' : 'down'; el.textContent = ok ? el.dataset.ok : el.dataset.down; };
  if (!window.WebSocket) { say(false); return; }
  const base = (el.dataset.url || ((location.protocol === 'https:' ? 'wss://' : 'ws://') + location.host + '/live-socket')).replace(/\/$/, '');
  let ws, settled = false;
  const finish = ok => { if (settled) return; settled = true; say(ok); try { ws.close(); } catch (e) {} };
  const timer = setTimeout(() => finish(false), 8000);
  try { ws = new WebSocket(base + '/app/' + encodeURIComponent(el.dataset.key) + '?protocol=7&client=js&version=8.4.0&flash=false'); }
  catch (e) { clearTimeout(timer); finish(false); return; }
  ws.onmessage = e => {
    let m; try { m = JSON.parse(e.data); } catch (x) { return; }
    if (m.event === 'pusher:connection_established') { clearTimeout(timer); finish(true); }
  };
  ws.onerror = () => { clearTimeout(timer); finish(false); };
  ws.onclose = () => { clearTimeout(timer); finish(false); };
})();

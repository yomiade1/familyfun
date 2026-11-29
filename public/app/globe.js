/* ============================================================
   THE GLOBE (from docs/prototype/index.html)
   A small canvas globe: rough continents, the family's cities,
   arcs between them and a soft day-and-night shade from the real
   position of the sun. No images and no libraries.
   ============================================================ */
function FFGlobe(cv, places, opts){
  opts = opts || {};
  const ctx = cv.getContext('2d'), D = Math.PI / 180;
  /* Coastlines as lon,lat pairs. Deliberately rough: a few hundred bytes each. */
  const LAND = [
    [-17,21,-17.5,14.7,-15,11,-13,8.5,-8,4.5,-4,5,1,6,4,6.3,7,4.3,9.5,4,9,1,10,-2,12,-5,13.5,-9,12,-15,12,-18,14.5,-23,16,-29,18.3,-34,20,-34.8,26,-34,31,-29.5,33,-25.5,35.5,-23.5,35,-20,40.5,-15,40.5,-10.5,39,-6,41.5,-1.5,48,5,51.2,11.8,44,11.3,43,12.5,39.5,15.5,37,21,35,24,32.5,30,32,31.3,25,31.8,20,31,19,30.3,15,32.4,10.5,33.8,10.2,37,3,36.8,-2,35.2,-5.8,35.8,-9.5,31,-13,27.7],
    [-9.3,38.7,-8.8,43.2,-1.8,43.4,-1.2,46,-4.7,48.4,1.6,50.9,4,52,8.5,54,8.2,56.8,10.6,57.6,10.8,54.2,14,54,19,54.5,21,57,24,57.5,23.5,59.3,29,60,23,60,21.5,63,25,65.5,22,65.8,17.5,62,18.5,60,16.5,56.5,12.8,55.5,11,59,7,58,5,60,5,62,12,66,16,69,25,71,31,70,41,67,44,68,54,68.5,68,69,75,68,75,22,72,21,67,25,57,25.5,59.8,22.5,55,17,52,16,45,12.8,43.3,12.8,42.5,16.5,39,21,35,28,34.3,31.3,36,36,30.5,36.5,27.5,37,26.3,39.5,26,41,24,40.5,23,38,22.5,36.8,21,38,19.5,40.5,19.5,42,13.7,45.5,12.3,44.2,18.5,40.2,16,38,15.7,40,12.5,41.8,10.2,43.8,8.8,44.4,6,43.2,3.2,42.4,0,39.5,-0.5,38,-2,36.8,-5.4,36.1,-9,37],
    [-5.5,50,1.3,51.2,1.7,52.7,0,53.6,-1.7,55.5,-2,57.6,-3.5,58.6,-5,58.5,-6,56.5,-4.8,54.8,-3,53.5,-4.5,53.2,-5,51.7,-3,51.4],
    [-10,51.6,-6.2,52.2,-6,54,-7.5,55.2,-10,54.2],
    [-24,65.5,-22,64,-18,63.4,-14,64.5,-15,66.2,-20,66],
    [-45,60,-42,62,-33,67.5,-22,70,-20,75,-18,80,-30,83.5,-55,82.5,-70,78,-60,76,-54,70,-52,65,-49,61],
    [-168,65.5,-162,70,-156,71.3,-141,69.6,-128,70,-115,68.5,-108,68,-95,68.5,-85,69.5,-82,67,-87,64,-94,61,-94.5,58.7,-92.5,57,-88,56.5,-82.5,55,-82,52.5,-79.5,51.5,-79,54.5,-76.5,56.5,-78,58.7,-77.5,62.4,-72,61.5,-65,60,-61.5,56.5,-56,52.5,-60,50,-66.5,50.2,-64.5,49,-65,47.5,-61,45.5,-66,43.5,-70,43.6,-70.7,41.8,-74,40.6,-75.5,37.5,-75.7,35.2,-81,31.5,-80,26.8,-80.5,25.2,-82,26,-82.8,29,-84.5,30,-89,30.2,-90,29,-94,29.5,-97.3,27.5,-97.7,22.5,-96,19,-94.5,18.2,-91,18.8,-90.3,21,-87,21.5,-88,16,-83.5,15.3,-83.5,11,-81.5,9,-79.5,9.5,-77.5,8.5,-78.5,7.2,-80.5,7.3,-83,8.3,-85.8,10,-87.5,13,-92,14.5,-96,15.7,-102,17.8,-105.5,20,-105.3,22.5,-106.5,24,-110,27.5,-113,31.3,-114.8,31.8,-112,27,-109.7,23,-112,25,-115.5,29.5,-117.2,32.6,-120.5,34.5,-124,40,-124.5,47.5,-128,51,-131,54.5,-135,58.5,-140,59.8,-148,60.5,-152,58.5,-158,56.5,-164,54.8,-160,58.5,-165.5,61,-164,63.5],
    [-85,22,-80,23,-74.2,20.2,-77.5,19.9,-82,21.8],
    [-77.5,8.5,-75,10.8,-71.5,12.3,-68,10.5,-62,10.7,-57,6,-51.5,4.5,-50,0,-44,-2.5,-37,-4.8,-35,-7.5,-39,-13.5,-39,-18,-41,-22,-48.5,-26,-52,-32,-57,-34.8,-57.5,-38,-62,-39,-65,-42.5,-67.5,-46,-66,-48,-69,-51.5,-68.5,-54.5,-72,-53.5,-75,-50,-73.5,-42,-73.5,-37,-71.5,-30,-70.3,-18.5,-76,-14,-81,-6,-80,-2.5,-80,0.5,-77.5,3.8],
    [49.3,-12,50.4,-15.5,47.5,-24.8,44,-25,43.5,-21.5,44.5,-16.5]
  ];
  const vec = (lon, lat) => { const a = lon * D, b = lat * D, c = Math.cos(b); return [c * Math.sin(a), Math.sin(b), c * Math.cos(a)]; };
  /* Extra points along each edge so coasts bend with the sphere */
  const land = LAND.map(p => {
    const out = [], n = p.length / 2;
    for (let i = 0; i < n; i++) {
      const x0 = p[i * 2], y0 = p[i * 2 + 1], x1 = p[(i + 1) % n * 2], y1 = p[(i + 1) % n * 2 + 1];
      const steps = Math.max(1, Math.ceil(Math.max(Math.abs(x1 - x0), Math.abs(y1 - y0)) / 4));
      for (let s = 0; s < steps; s++) out.push(vec(x0 + (x1 - x0) * s / steps, y0 + (y1 - y0) * s / steps));
    }
    return out;
  });
  const spots = places.map(p => ({ p, v: vec(p.lon, p.lat) }));
  /* Arcs: every city to the first one (the family's home base), lifted off the surface */
  const arcs = [];
  /* The atlas (Milestone 10) draws its places without arcs */
  for (let i = 1; opts.arcs !== false && i < spots.length; i++) {
    const a = spots[0].v, b = spots[i].v;
    const w = Math.acos(Math.max(-1, Math.min(1, a[0] * b[0] + a[1] * b[1] + a[2] * b[2])));
    if (w < .08) continue;
    const pts = [], N = 36;
    for (let k = 0; k <= N; k++) {
      const t = k / N, s0 = Math.sin((1 - t) * w) / Math.sin(w), s1 = Math.sin(t * w) / Math.sin(w);
      const lift = 1 + Math.sin(Math.PI * t) * Math.min(.34, w * .22);
      pts.push([(a[0] * s0 + b[0] * s1) * lift, (a[1] * s0 + b[1] * s1) * lift, (a[2] * s0 + b[2] * s1) * lift]);
    }
    arcs.push({ pts, off: i * .37 });
  }

  let W = 0, H = 0, R = 0, cx = 0, cy = 0, lon0 = opts.lon == null ? -30 : opts.lon, lat0 = 18;
  let raf = 0, running = false, held = 0, drag = null, seen = true, t0 = performance.now(), shown = [];
  const still = () => !!opts.still || matchMedia('(prefers-reduced-motion: reduce)').matches;
  const css = n => getComputedStyle(cv).getPropertyValue(n).trim();

  function rot(v){
    const l = lon0 * D, f = lat0 * D;
    const x = v[0] * Math.cos(l) - v[2] * Math.sin(l), z1 = v[0] * Math.sin(l) + v[2] * Math.cos(l);
    return [x, v[1] * Math.cos(f) - z1 * Math.sin(f), v[1] * Math.sin(f) + z1 * Math.cos(f)];
  }
  function size(){
    const r = cv.getBoundingClientRect(), d = Math.min(2, window.devicePixelRatio || 1);
    W = r.width; H = r.height;
    if (!W || !H) return;
    cv.width = Math.round(W * d); cv.height = Math.round(H * d);
    ctx.setTransform(d, 0, 0, d, 0, 0);
    R = Math.min(W, H) / 2 * .8; cx = W / 2; cy = H / 2;
    draw(performance.now());
  }
  function sun(){
    const n = new Date(), day = (Date.UTC(n.getUTCFullYear(), n.getUTCMonth(), n.getUTCDate()) - Date.UTC(n.getUTCFullYear(), 0, 0)) / 864e5;
    const h = n.getUTCHours() + n.getUTCMinutes() / 60;
    return vec((12 - h) * 15, 23.44 * Math.sin(2 * Math.PI * (day - 81) / 365));
  }
  function draw(now){
    if (!W) return;
    const t = (now - t0) / 1000;
    ctx.clearRect(0, 0, W, H);
    /* glow, then the sea */
    let g = ctx.createRadialGradient(cx, cy, R * .9, cx, cy, R * 1.28);
    g.addColorStop(0, css('--globe-glow') || 'rgba(120,150,255,.35)'); g.addColorStop(1, 'rgba(0,0,0,0)');
    ctx.fillStyle = g; ctx.beginPath(); ctx.arc(cx, cy, R * 1.28, 0, 7); ctx.fill();
    g = ctx.createRadialGradient(cx - R * .35, cy - R * .4, R * .1, cx, cy, R);
    g.addColorStop(0, css('--globe-sea-2') || '#3a67c9'); g.addColorStop(1, css('--globe-sea') || '#1d2f7a');
    ctx.fillStyle = g; ctx.beginPath(); ctx.arc(cx, cy, R, 0, 7); ctx.fill();
    /* land; points round the back are pushed out to the rim */
    ctx.save(); ctx.beginPath(); ctx.arc(cx, cy, R, 0, 7); ctx.clip();
    ctx.fillStyle = css('--globe-land') || '#f4c95d';
    for (const poly of land) {
      let any = false; ctx.beginPath();
      for (let i = 0; i < poly.length; i++) {
        const q = rot(poly[i]); let x = q[0], y = q[1];
        if (q[2] < 0) { const m = Math.hypot(x, y) || 1; x /= m; y /= m; } else any = true;
        if (i) ctx.lineTo(cx + x * R, cy - y * R); else ctx.moveTo(cx + x * R, cy - y * R);
      }
      if (any) { ctx.closePath(); ctx.fill(); }
    }
    /* day and night, from where the sun really is right now */
    const s = rot(sun()), m = Math.hypot(s[0], s[1]) || 1e-6, ux = s[0] / m, uy = s[1] / m;
    const sh = ctx.createLinearGradient(cx - ux * R, cy + uy * R, cx + ux * R, cy - uy * R);
    for (let i = 0; i <= 10; i++) {
      const d = -1 + i / 5, lit = d * m + Math.sqrt(Math.max(0, 1 - d * d)) * s[2];
      sh.addColorStop(i / 10, 'rgba(8,6,32,' + (Math.max(0, Math.min(1, .5 - lit * 2.2)) * .62).toFixed(3) + ')');
    }
    ctx.fillStyle = sh; ctx.fillRect(cx - R, cy - R, R * 2, R * 2);
    ctx.restore();
    /* arcs with a light running along each */
    ctx.lineCap = 'round';
    for (const a of arcs) {
      const P = a.pts.map(rot), vis = P.map(q => q[2] > 0 || Math.hypot(q[0], q[1]) > 1);
      ctx.strokeStyle = css('--globe-arc') || 'rgba(255,255,255,.55)'; ctx.lineWidth = 1.4; ctx.beginPath();
      for (let i = 1; i < P.length; i++) if (vis[i] && vis[i - 1]) { ctx.moveTo(cx + P[i - 1][0] * R, cy - P[i - 1][1] * R); ctx.lineTo(cx + P[i][0] * R, cy - P[i][1] * R); }
      ctx.stroke();
      if (!still()) {
        const i = Math.floor(((t * .16 + a.off) % 1) * (P.length - 1));
        if (vis[i]) { ctx.fillStyle = '#fff'; ctx.beginPath(); ctx.arc(cx + P[i][0] * R, cy - P[i][1] * R, 2.6, 0, 7); ctx.fill(); }
      }
    }
    /* cities */
    ctx.font = '700 ' + (W < 340 ? 10 : 12) + 'px ' + (css('--ff') || 'sans-serif'); ctx.textBaseline = 'middle';
    const used = [];
    spots.forEach((sp, i) => {
      const q = rot(sp.v); if (q[2] <= .05) return;
      const x = cx + q[0] * R, y = cy - q[1] * R, pulse = still() ? .5 : (t * .7 + i * .3) % 1;
      ctx.strokeStyle = 'rgba(255,255,255,' + (1 - pulse) * .7 + ')'; ctx.lineWidth = 1.5;
      ctx.beginPath(); ctx.arc(x, y, 4 + pulse * 9, 0, 7); ctx.stroke();
      ctx.fillStyle = css('--globe-dot') || '#ff6b4a'; ctx.beginPath(); ctx.arc(x, y, 4.5, 0, 7); ctx.fill();
      ctx.strokeStyle = '#fff'; ctx.lineWidth = 1.5; ctx.stroke();
      if (opts.labels !== false) {
        const tw = ctx.measureText(sp.p.name).width, left = q[0] < -.1 || x + 16 + tw > W;
        const lx = Math.max(5, Math.min(W - tw - 5, left ? x - 10 - tw : x + 10));
        /* a label that would cover another, or not fit, is left out */
        if (y - 9 < 0 || y + 9 > H || used.some(u => lx - 5 < u[0] + u[2] && lx + tw + 5 > u[0] && y - 9 < u[1] + 18 && y + 9 > u[1])) return;
        used.push([lx - 5, y - 9, tw + 10]);
        ctx.fillStyle = 'rgba(14,10,40,.72)'; ctx.beginPath();
        if (ctx.roundRect) ctx.roundRect(lx - 5, y - 9, tw + 10, 18, 9); else ctx.rect(lx - 5, y - 9, tw + 10, 18);
        ctx.fill(); ctx.fillStyle = '#fff'; ctx.fillText(sp.p.name, lx, y + .5);
      }
    });
    shown = used.map(u => ({ x: u[0], y: u[1], w: u[2], h: 18 }));
  }
  function frame(now){
    raf = 0;
    if (!running) return;
    if (!drag && now > held && !still()) lon0 = -32 + 44 * Math.sin((now - t0) / 9000);
    draw(now);
    if (!still() && seen && !document.hidden) raf = requestAnimationFrame(frame);
  }
  function kick(){ if (running && !raf) raf = requestAnimationFrame(frame); }
  cv.addEventListener('pointerdown', e => { drag = { x: e.clientX, lon: lon0 }; try { cv.setPointerCapture(e.pointerId); } catch (err) {} });
  cv.addEventListener('pointermove', e => { if (!drag) return; lon0 = drag.lon - (e.clientX - drag.x) / Math.max(R, 1) * 60; if (!raf) draw(performance.now()); });
  const drop = () => {
    if (!drag) return; drag = null;
    /* carry on turning from here rather than jumping back */
    const k = Math.max(-1, Math.min(1, (lon0 + 32) / 44));
    t0 = performance.now() - Math.asin(k) * 9000; held = 0;
  };
  cv.addEventListener('pointerup', drop); cv.addEventListener('pointercancel', drop);
  if ('ResizeObserver' in window) new ResizeObserver(size).observe(cv); else addEventListener('resize', size);
  if ('IntersectionObserver' in window) new IntersectionObserver(es => { seen = es[0].isIntersecting; kick(); }).observe(cv);
  document.addEventListener('visibilitychange', kick);
  return {
    start(){ running = true; size(); kick(); },
    stop(){ running = false; },
    redraw(){ draw(performance.now()); kick(); },
    /* data saver switched on or off */
    still(v){ opts.still = !!v; draw(performance.now()); kick(); },
    /* for tests: the label boxes last drawn, and whether a frame is due */
    labels(){ return shown.slice(); },
    animating(){ return running && raf !== 0; },
    size(){ return { w: W, h: H }; }
  };
}
window.FFGlobe = FFGlobe;

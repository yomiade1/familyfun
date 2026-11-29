#!/usr/bin/env node
// Load test for the live quiz (Milestone 6). Documented in docs/LOAD-TEST.md;
// never run in CI. Node 22 or newer (it uses the built-in fetch and WebSocket).
//
//   php artisan live:load-test-people 100 > links.txt
//   node scripts/live-load-test.mjs --links=links.txt --pack=3 [--url=https://family.example] [--socket=wss://family.example/live-socket]
//   php artisan live:load-test-people --remove
//
// Every simulated player signs in with their own personal link (sign-ins are
// spread out to stay inside the install's rate limit for links), joins one
// game, listens on the socket like a browser, and answers each question by
// POST at a random moment. The first player hosts and moves the game on.
// At the end it prints how long answers took, how long state changes took
// to reach every player, and every error.
import { readFileSync } from 'node:fs';

const args = Object.fromEntries(process.argv.slice(2).map(a => a.replace(/^--/, '').split('=')));
const links = readFileSync(args.links, 'utf8').split('\n').map(l => l.trim()).filter(l => /\/invite\//.test(l));
const base = (args.url || new URL(links[0]).origin).replace(/\/$/, '');
const socketBase = (args.socket || base.replace(/^http/, 'ws') + '/live-socket').replace(/\/$/, '');
const pack = args.pack;
const PIN = '4826';
const signInsPerMinute = Number(args.rate || 28);
if (!links.length || !pack) { console.error('Usage: --links=FILE --pack=ID [--url=...] [--socket=...]'); process.exit(1); }

const sleep = ms => new Promise(r => setTimeout(r, ms));
const pct = (list, p) => { const s = [...list].sort((a, b) => a - b); return s.length ? s[Math.min(s.length - 1, Math.floor(s.length * p))] : 0; };
const errors = [];
const answerTimes = [];
const spread = new Map(); // version -> [first arrival, last arrival, count]

class Player {
    constructor(link, n) { this.link = link; this.n = n; this.cookies = new Map(); this.token = ''; }
    jar(res) {
        for (const c of res.headers.getSetCookie()) { const [kv] = c.split(';'); const i = kv.indexOf('='); this.cookies.set(kv.slice(0, i), kv.slice(i + 1)); }
    }
    get cookie() { return [...this.cookies].map(([k, v]) => `${k}=${v}`).join('; '); }
    async req(method, path, body, json = true) {
        const headers = { Cookie: this.cookie, Accept: json ? 'application/json' : 'text/html', 'X-CSRF-TOKEN': this.token, 'X-Requested-With': 'XMLHttpRequest' };
        let payload;
        if (body instanceof URLSearchParams) { headers['Content-Type'] = 'application/x-www-form-urlencoded'; payload = body; }
        else if (body) { headers['Content-Type'] = 'application/json'; payload = JSON.stringify(body); }
        const res = await fetch(base + path, { method, headers, body: payload, redirect: 'manual' });
        this.jar(res);
        return res;
    }
    async signIn() {
        const path = new URL(this.link).pathname;
        const page = await (await this.req('GET', path, null, false)).text();
        this.token = (page.match(/name="_token" value="([^"]+)"/) || [])[1] || '';
        const res = await this.req('POST', path, new URLSearchParams({ _token: this.token, avatar: 'owl', pin: PIN, pin_confirmation: PIN }), false);
        if (res.status !== 302) throw new Error(`player ${this.n}: sign-in answered ${res.status}`);
        // A fresh token for the signed-in session.
        const home = await (await this.req('GET', '/home', null, false)).text();
        this.token = (home.match(/name="_token" value="([^"]+)"/) || [])[1] || this.token;
    }
    listen(channel, onState) {
        return new Promise((resolve, reject) => {
            const ws = new WebSocket(`${socketBase}/app/familyfun?protocol=7&client=js&version=8.4.0&flash=false`);
            this.ws = ws;
            ws.onmessage = async e => {
                const m = JSON.parse(e.data);
                // The game's own messages are URL-safe base64 of their JSON (App\Live\LiveFrame).
                const data = (m.event === 'state') ? JSON.parse(Buffer.from(m.data, 'base64url').toString('utf8'))
                    : (typeof m.data === 'string' ? JSON.parse(m.data) : m.data);
                if (m.event === 'pusher:connection_established') {
                    const res = await this.req('POST', '/broadcasting/auth', { socket_id: data.socket_id, channel_name: channel });
                    if (!res.ok) { reject(new Error(`player ${this.n}: socket auth ${res.status}`)); return; }
                    const a = await res.json();
                    ws.send(JSON.stringify({ event: 'pusher:subscribe', data: { channel, auth: a.auth, channel_data: a.channel_data } }));
                } else if (m.event === 'pusher_internal:subscription_succeeded') resolve();
                else if (m.event === 'pusher:ping') ws.send(JSON.stringify({ event: 'pusher:pong', data: {} }));
                else if (m.event === 'state') onState(data, this);
            };
            ws.onerror = () => reject(new Error(`player ${this.n}: socket error`));
            ws.onclose = () => { if (!this.done) errors.push(`player ${this.n}: socket closed`); };
        });
    }
}

const players = links.map((l, i) => new Player(l, i + 1));
console.log(`Signing in ${players.length} players at ${signInsPerMinute} a minute…`);
for (const p of players) {
    try { await p.signIn(); } catch (e) { errors.push(e.message); }
    await sleep(60_000 / signInsPerMinute);
}
const host = players[0];
const hosted = await host.req('POST', '/live', new URLSearchParams({ _token: host.token, pack }), false);
const code = (hosted.headers.get('location') || '').match(/(\d{6})$/)?.[1];
if (!code) { console.error('Could not host the game', hosted.status); process.exit(1); }
console.log(`Game ${code}. Joining…`);
await Promise.all(players.slice(1).map(p => p.req('POST', '/live/join', new URLSearchParams({ _token: p.token, code }), false)
    .then(r => { if (r.status !== 302) errors.push(`player ${p.n}: join ${r.status}`); })));
const first = await (await host.req('GET', `/live/${code}/state`)).json();
const channel = 'presence-live.' + (await (await host.req('GET', `/live/${code}`, null, false)).text()).match(/presence-live\.(\d+)/)[1];

let finished = null;
const answered = new Set();
function onState(g, p) {
    const now = performance.now();
    const s = spread.get(g.v) || [now, now, 0];
    s[0] = Math.min(s[0], now); s[1] = Math.max(s[1], now); s[2]++;
    spread.set(g.v, s);
    if (g.s === 'question' && !answered.has(`${p.n}:${g.i}`)) {
        answered.add(`${p.n}:${g.i}`);
        const wait = Math.max(0, g.w) + 300 + Math.random() * g.ms * 0.6;
        setTimeout(async () => {
            const t0 = performance.now();
            try {
                const r = await p.req('POST', `/live/${code}/answer`, { i: g.i, choice: Math.floor(Math.random() * g.a.length), ms: Math.round(wait - Math.max(0, g.w)) });
                if (!r.ok) errors.push(`player ${p.n}: answer ${r.status}`);
            } catch (e) { errors.push(`player ${p.n}: answer ${e.message}`); }
            answerTimes.push(performance.now() - t0);
        }, wait);
    }
    if (p === host) {
        if (g.s === 'reveal' || g.s === 'board') setTimeout(() => host.req('POST', `/live/${code}/advance`, { v: g.v }), 2500);
        if (g.s === 'finished') finished = g;
    }
}
console.log('Opening sockets…');
await Promise.all(players.map(p => p.listen(channel, onState).catch(e => errors.push(e.message))));
console.log(`${players.length} listening. Starting the game (${first.game.n} questions).`);
await host.req('POST', `/live/${code}/advance`, { v: first.game.v });
while (!finished) await sleep(500);
players.forEach(p => { p.done = true; p.ws?.close(); });

const delivery = [...spread.values()].filter(s => s[2] > 1).map(s => s[1] - s[0]);
console.log('\nResults');
console.log(`  players: ${players.length}, questions: ${finished.n}, finished with ${finished.p} players`);
console.log(`  answers: ${answerTimes.length}, took p50 ${pct(answerTimes, 0.5).toFixed(0)} ms, p95 ${pct(answerTimes, 0.95).toFixed(0)} ms, max ${Math.max(0, ...answerTimes).toFixed(0)} ms`);
console.log(`  state changes reached every player within: p50 ${pct(delivery, 0.5).toFixed(0)} ms, p95 ${pct(delivery, 0.95).toFixed(0)} ms (first to last player)`);
console.log(`  errors: ${errors.length}`);
errors.slice(0, 20).forEach(e => console.log('   - ' + e));
process.exit(errors.length ? 1 : 0);

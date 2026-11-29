// Milestone 12: offline, data saver, translation and accessibility.
//
// - Journey: load, go offline, play a classic game and a practice quiz, come
//   back online, and the score arrives.
// - Pages that need the network show a friendly offline page; family pages
//   show a quiet offline note.
// - Throttled to slow 3G, Home is usable within five seconds on a first
//   visit and two on later visits.
// - Data saver per person and per device, and on by default for a browser
//   that asks to save data or is on 2G.
// - The pseudo-locale on every route: no string missed, nothing breaks with
//   text 40% longer. The language picker shows only with two languages.
// - No serious or critical axe findings on any route; keyboard and 200% zoom.
//
// Runs last, on the same install. Names carry a mark unique to the run.
import { test, expect } from '@playwright/test';
import { watch } from './watch.js';
import { axe, scrollsSideways, STEWARD } from './helpers.js';

const PIN = '86420';
const mark = () => Array.from({ length: 5 }, () => 'abcdefghijklmnopqrstuvwxyz'[Math.floor(Math.random() * 26)]).join('');
const run = mark();
const sleep = ms => new Promise(r => setTimeout(r, ms));

/** A steward adds an adult and makes their personal link; the adult chooses a PIN. Returns their signed-in state. */
async function newAdult(browser, baseURL, name) {
    const steward = await browser.newContext({ baseURL, storageState: STEWARD });
    const page = await steward.newPage();
    await page.goto('/steward/people/create');
    await page.getByRole('textbox', { name: /^Name/ }).fill(name);
    await page.getByLabel('Picture').selectOption({ label: '🦊  Fox' });
    await page.getByLabel('Role').selectOption({ label: 'Adult' });
    await page.getByRole('button', { name: 'Create', exact: true }).click();
    await expect(page).toHaveURL(/\/steward\/people\/\d+\/edit$/);
    await page.getByRole('button', { name: 'Personal link' }).click();
    await page.getByRole('button', { name: 'Make the link' }).click();
    const link = await page.getByRole('textbox', { name: 'Personal link' }).inputValue();
    await steward.close();

    const context = await browser.newContext({ baseURL });
    const own = await context.newPage();
    await own.goto(link);
    await own.getByLabel('Choose a PIN').fill(PIN);
    await own.getByLabel('Type the PIN again').fill(PIN);
    await own.getByRole('button', { name: 'Come in' }).click();
    await expect(own).toHaveURL(/\/home$/);
    const state = await context.storageState();
    await context.close();
    return state;
}

/** Waits until the service worker controls the page. */
async function controlled(page) {
    await page.evaluate(() => navigator.serviceWorker.ready);
    await expect.poll(() => page.evaluate(() => !!navigator.serviceWorker.controller), { timeout: 10_000 }).toBe(true);
}

/** Plays Connect Four to a win for player 1 (four down the first column), in a frame. */
async function winConnectFour(doc) {
    await doc.locator('#start-btn').click();
    await expect(doc.locator('#board .col').first()).toBeVisible();
    await sleep(500);
    for (const c of [0, 1, 0, 1, 0, 1, 0]) {
        await doc.locator(`#board .col[data-c="${c}"]`).click();
        await sleep(420);
    }
    await expect(doc.locator('#result')).toBeVisible({ timeout: 10_000 });
}

/** This person's points on the League this season. */
async function myPoints(page) {
    await page.goto('/league');
    const row = page.locator('#players li.is-me');
    await expect(row).toHaveCount(1);
    return Number((await row.locator('.pts').evaluate(el => el.firstChild.textContent)).replace(/[^0-9]/g, ''));
}

test.describe('offline', () => {
    test('load, go offline, play a classic game and a practice quiz, come back online: the score arrives', async ({ browser, baseURL }) => {
        test.setTimeout(120_000);
        const state = await newAdult(browser, baseURL, `Offi ${run}`);
        const context = await browser.newContext({ baseURL, storageState: state });
        const page = await context.newPage();
        const problems = watch(page, baseURL);

        // Online: Home, a quiz's practice and a classic game, each opened once.
        await page.goto('/home');
        await controlled(page);
        expect(await myPoints(page)).toBe(0);
        await page.goto('/play');
        const pack = await page.locator('a[href^="/packs/"]').first().getAttribute('href');
        const id = pack.match(/\d+/)[0];
        await page.goto(`/practice/${id}`);
        await expect(page.locator('#qtext')).toBeVisible();
        await page.goto('/play/connect4');
        await expect(page.frameLocator('iframe#game').locator('#start-btn')).toBeVisible();

        // Offline.
        await context.setOffline(true);
        problems.length = 0;
        await page.goto('/home');
        await expect(page.locator('#net-note')).toHaveText('You are offline. Games and quizzes you have opened still work.');

        // A classic game, start to finish.
        await page.goto('/play/connect4');
        await winConnectFour(page.frameLocator('iframe#game'));
        await expect.poll(() => page.evaluate(() => JSON.parse(localStorage.getItem('ff.outbox') || '[]').length)).toBe(1);

        // A practice quiz, start to finish, checked on the device.
        await page.goto(`/practice/${id}`);
        await expect(page.getByText('Practising offline: your answers are checked on this device.')).toBeVisible();
        const total = Number((await page.locator('.g-top span').first().textContent()).match(/of (\d+)/)[1]);
        for (let n = 1; n <= total; n++) {
            await expect(page.locator('.g-top span').first()).toHaveText(`Question ${n} of ${total}`);
            await page.locator('.answers button').first().click();
            await expect(page.locator('#result .result')).toBeVisible();
            await expect(page.locator('#result .reference')).toBeVisible();
            await page.locator('#next').click();
        }
        await expect(page.getByRole('heading', { name: 'Well done!' })).toBeVisible();
        await expect(page.getByText(new RegExp(`^You got \\d+ out of ${total}\\.$`))).toBeVisible();

        // Something that needs the network: a friendly page.
        await page.goto('/village');
        await expect(page.getByRole('heading', { name: 'You are offline' })).toBeVisible();
        await expect(page.getByText('The Village needs a connection to show who is there.')).toBeVisible();

        // Back online: the score is sent and counts.
        const sent = page.waitForResponse(r => r.url().endsWith('/scores/classic') && r.request().method() === 'POST');
        await page.goto(`/practice/${id}`);
        await context.setOffline(false);
        const res = await sent;
        expect(JSON.parse(res.request().postData()).game).toBe('connect4');
        expect(await res.json()).toEqual({ recorded: true, points: 20 });
        await expect.poll(() => page.evaluate(() => localStorage.getItem('ff.outbox'))).toBe(null);
        expect(await myPoints(page)).toBe(20);
        expect(problems.filter(p => !/ERR_INTERNET_DISCONNECTED|net::ERR/.test(p))).toEqual([]);
        await context.close();
    });
});

// Chrome DevTools' "Slow 3G": 2 s round trip, 50 KB/s each way.
const SLOW_3G = { offline: false, latency: 2000, downloadThroughput: 50_000, uploadThroughput: 50_000, connectionType: 'cellular3g' };

/**
 * Slows the service worker's own requests the same way. Page-level throttling
 * does not reach them, and without this a kept copy would never be needed.
 */
async function throttleWorkers(browser, conditions) {
    const cdp = await browser.newBrowserCDPSession();
    const { targetInfos } = await cdp.send('Target.getTargets');
    let n = 0;
    for (const t of targetInfos.filter(t => t.type === 'service_worker')) {
        const { sessionId } = await cdp.send('Target.attachToTarget', { targetId: t.targetId, flatten: false });
        for (const [method, params] of [['Network.enable', {}], ['Network.emulateNetworkConditions', conditions]]) {
            await cdp.send('Target.sendMessageToTarget', { sessionId, message: JSON.stringify({ id: ++n, method, params }) });
        }
    }
    return n / 2;
}

/** Opens Home and returns the milliseconds until it can be used: styled, with the join box ready to type in. */
async function timeHome(page) {
    const t0 = Date.now();
    await page.goto('/home', { waitUntil: 'commit' });
    await page.waitForFunction(() => {
        const input = document.getElementById('join-code');
        const styled = document.styleSheets.length > 0 && getComputedStyle(document.body).margin === '0px';
        return input && !input.disabled && input.getBoundingClientRect().height >= 44 && styled;
    }, null, { polling: 50, timeout: 30_000 });
    return Date.now() - t0;
}

test.describe('slow connections', () => {
    test('throttled to slow 3G, Home is usable within five seconds on a first visit and two on later visits', async ({ browser, baseURL }) => {
        test.setTimeout(180_000);
        const state = await newAdult(browser, baseURL, `Slow ${run}`);
        const context = await browser.newContext({ baseURL, storageState: state });
        const page = await context.newPage();
        const cdp = await context.newCDPSession(page);
        await cdp.send('Network.enable');
        await cdp.send('Network.emulateNetworkConditions', SLOW_3G);
        const first = await timeHome(page);
        console.log(`slow 3G, first visit to Home: ${first} ms`);
        await page.waitForLoadState('load');
        await controlled(page);
        expect(await throttleWorkers(browser, SLOW_3G)).toBeGreaterThan(0);
        // The first visit is finished once Home is kept on the device.
        await expect.poll(() => page.evaluate(async () => !!(await caches.match('/home'))), { timeout: 20_000 }).toBe(true);
        const later = await timeHome(page);
        console.log(`slow 3G, later visit to Home: ${later} ms`);
        // The kept copy says so, with a link to the newest.
        await expect(page.locator('#net-note[data-kind="saved"]')).toBeVisible();
        await expect(page.locator('#net-note a')).toHaveText('Show the newest');
        expect(first).toBeLessThan(5000);
        expect(later).toBeLessThan(2000);
        await context.close();
    });
});

/** Every page of the platform, with real addresses for the ones that need an id. Read from the pages themselves, as the steward. */
async function everyRoute(page) {
    // Homes, notes and game nights were added by the earlier projects.
    const href = async (path, selector) => {
        await page.goto(path);
        const link = page.locator(selector).first();
        return (await link.count()) ? new URL(await link.getAttribute('href'), page.url()).pathname : null;
    };
    const pack = await href('/play', 'a[href^="/packs/"]');
    const article = await href('/discover', 'a[href^="/discover/"][href$="0"], a[href^="/discover/"]:not([href*="timeline"]):not([href*="atlas"])');
    const note = await href('/village', 'a[href^="/village/note/"]');
    const item = await href('/steward/game-items', 'a[href*="/studio/game-items/"]');
    // A game night is planned by earlier tests; only its edit page needs one.
    const night = await href('/nights', 'a[href^="/nights/"][href$="/edit"]');
    // Someone who can be sent a personal link (not a child, not deactivated).
    await page.goto('/steward/people');
    let person = null;
    for (const a of await page.locator('a[href*="/steward/people/"][href$="/edit"]').all()) {
        const edit = new URL(await a.getAttribute('href'), page.url()).pathname;
        if ((await page.request.get(edit.replace(/\/edit$/, '/invitation'))).status() === 200) { person = edit; break; }
    }
    const home = await href('/steward/homes', 'a[href*="/steward/homes/"][href$="/edit"]');
    const id = pack.match(/\d+/)[0];
    await page.goto(pack);
    await page.getByRole('button', { name: 'Host a live game' }).click();
    await expect(page).toHaveURL(/\/live\/\d{6}$/);
    const live = new URL(page.url()).pathname;
    return {
        family: ['/', '/home', '/play', '/play/ark', '/play/verse-builder', '/games/verse-builder', pack, `/practice/${id}`, '/studio', `/studio/${id}`,
            live, '/nights', '/nights/new', ...(night ? [night] : []), '/credits', '/league', '/village', '/village/inbox', note,
            '/discover', '/discover/timeline', '/discover/atlas', article, `/studio/articles/${article.match(/\d+/)[0]}`,
            '/studio/games/finish-the-quote/new', item, '/children', '/children/new', '/offline', '/who'],
        steward: ['/steward/settings', '/steward/people', '/steward/people/create', person, `${person.replace(/\/edit$/, '')}/invitation`,
            '/steward/homes', '/steward/homes/create', home, '/steward/games', '/steward/games/ark/edit', '/steward/packs', `/steward/packs/${id}`,
            '/steward/articles', `/steward/articles/${article.match(/\d+/)[0]}`, '/steward/game-items', '/steward/game-nights', '/steward/notes',
            '/steward/sermon-library'],
    };
}

/** Words on screen (and read out) that are not pseudo-locale strings: should be family data only. */
async function plainWords(page) {
    return page.evaluate(() => {
        const out = [];
        const strip = s => { let t = s, prev; do { prev = t; t = t.replace(/⟦[^⟦⟧]*⟧/g, ' '); } while (t !== prev); return t; };
        const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT);
        const texts = [];
        while (walker.nextNode()) {
            const n = walker.currentNode, el = n.parentElement;
            if (!el || el.closest('script,style,template,svg,noscript,[hidden],[aria-hidden="true"]')) continue;
            const cs = getComputedStyle(el);
            if (cs.display === 'none' || cs.visibility === 'hidden') continue;
            texts.push(n.nodeValue);
        }
        for (const el of document.querySelectorAll('[aria-label],[placeholder],[title],[alt]')) {
            for (const a of ['aria-label', 'placeholder', 'title', 'alt']) if (el.hasAttribute(a)) texts.push(el.getAttribute(a));
        }
        for (const t of texts) {
            const left = strip(t).trim();
            if (/[A-Za-z]{2,}/.test(left)) out.push(left.replace(/\s+/g, ' ').slice(0, 80));
        }
        return [...new Set(out)];
    });
}

/** Controls whose words do not fit inside them (cut off by the control's own edges). */
async function clipped(page) {
    return page.evaluate(() => [...document.querySelectorAll('a.btn, button, .chip, label, select, .tag, nav a, h1, h2, h3')]
        .filter(el => {
            const r = el.getBoundingClientRect();
            // Words only for screen readers sit in a 1px box on purpose.
            if (r.width <= 2 || el.closest('[aria-hidden="true"], .sr-only, .fi-sr-only')) return false;
            const cs = getComputedStyle(el);
            const hides = /hidden|clip/.test(cs.overflowX) || /hidden|clip/.test(cs.overflow);
            return hides && el.scrollWidth > el.clientWidth + 2 && cs.textOverflow !== 'ellipsis';
        })
        .map(el => `${el.tagName.toLowerCase()}.${[...el.classList].join('.')} "${el.textContent.trim().slice(0, 30)}"`));
}

test.describe('every route', () => {
    test.use({ storageState: STEWARD });
    let routes;
    test.beforeAll(async ({ browser, baseURL }) => {
        test.setTimeout(120_000);
        const context = await browser.newContext({ baseURL, storageState: STEWARD });
        routes = await everyRoute(await context.newPage());
        await context.close();
    });

    test('in the pseudo-locale no string is missed and nothing breaks with text 40% longer, at 360px', async ({ page, context, baseURL }) => {
        test.setTimeout(300_000);
        await context.addCookies([{ name: 'ff_lang', value: 'en-XA', url: baseURL }]);
        await page.setViewportSize({ width: 360, height: 800 });
        const problems = [];
        // Data the page scripts fetch (the live quiz's state, for one) is family data too.
        // (and what the live game's socket sends), read in full before checking.
        let fetched = '';
        const reading = [];
        page.on('response', r => {
            if ((r.headers()['content-type'] || '').includes('json')) reading.push(r.text().then(t => { fetched += t; }, () => {}));
        });
        page.on('websocket', ws => ws.on('framereceived', f => { fetched += String(f.payload); }));
        for (const path of [...routes.family, ...routes.steward]) {
            fetched = '';
            const res = await page.goto(path);
            expect(res.status(), path).toBe(200);
            // The page as the server sent it: tests/Feature/PseudoLocaleTest.php checks
            // its words; here, whatever the page scripts add must be translated too.
            const sent = (await res.text()).replace(/\\u([0-9a-f]{4})/gi, (m, h) => String.fromCharCode(parseInt(h, 16))).replace(/\\\//g, '/');
            await page.waitForLoadState('networkidle').catch(() => {});
            expect(await page.locator('html').getAttribute('lang'), path).toBe('en-XA');
            await Promise.all(reading.splice(0));
            // The live game's socket sends its words encoded; its whole state is also here.
            if (/^\/live\/\d{6}$/.test(path)) fetched += await (await page.request.get(`${path}/state`)).text();
            const all = sent + fetched.replace(/\\u([0-9a-f]{4})/gi, (m, h) => String.fromCharCode(parseInt(h, 16)));
            for (const w of await plainWords(page)) {
                // Clock times (from the browser's own Intl, in the page's language) and time zone names.
                if (/^\d{1,2}[:.]\d{2}\s?(AM|PM)?$/i.test(w) || /^([A-Z][A-Za-z_-]+\/[A-Za-z_/+-]+|UTC)$/.test(w)) continue;
                if (!all.includes(w) && !w.split(/[\s·,:]+/).every(p => !/[A-Za-z]{2,}/.test(p) || all.includes(p))) problems.push(`${path}: ${w}`);
            }
            if (await scrollsSideways(page)) problems.push(`${path}: scrolls sideways`);
            for (const c of await clipped(page)) problems.push(`${path}: cut off: ${c}`);
        }
        console.log(problems.join('\n'));
        expect(problems).toEqual([]);
    });

    for (const [colorScheme, width] of [['light', 1280], ['dark', 360]]) {
        test(`no serious or critical axe findings on any route, ${colorScheme} at ${width}px`, async ({ page }) => {
            test.setTimeout(300_000);
            await page.emulateMedia({ colorScheme });
            await page.setViewportSize({ width, height: 900 });
            const problems = [];
            for (const path of [...routes.family, ...routes.steward]) {
                await page.goto(path);
                await page.waitForLoadState('networkidle').catch(() => {});
                for (const f of await axe(page)) problems.push(`${path}: ${f}`);
            }
            expect(problems).toEqual([]);
        });
    }

    test('every route works by keyboard with visible focus, and at 200% zoom', async ({ page }) => {
        test.setTimeout(300_000);
        const problems = [];
        for (const path of [...routes.family, ...routes.steward]) {
            // Keyboard: the first stops of the Tab key each show where focus is.
            await page.setViewportSize({ width: 1280, height: 900 });
            await page.goto(path);
            await page.waitForLoadState('networkidle').catch(() => {});
            for (let i = 0; i < 12; i++) {
                await page.keyboard.press('Tab');
                const f = await page.evaluate(() => {
                    const el = document.activeElement;
                    if (!el || el === document.body) return { none: true };
                    if (el.tagName === 'IFRAME') return { ok: true };
                    const cs = getComputedStyle(el);
                    const ring = (cs.outlineStyle !== 'none' && parseFloat(cs.outlineWidth) > 0) || (cs.boxShadow && cs.boxShadow !== 'none');
                    return { ok: ring, what: `${el.tagName.toLowerCase()}.${[...el.classList].join('.')} "${(el.textContent || el.value || el.getAttribute('aria-label') || '').trim().slice(0, 30)}"` };
                });
                if (f.none) break;
                if (!f.ok) problems.push(`${path}: no visible focus on ${f.what}`);
            }
            // 200% zoom: the same page on a screen half as wide, as browsers zoom.
            await page.setViewportSize({ width: 640, height: 450 });
            await page.goto(path);
            await page.waitForLoadState('networkidle').catch(() => {});
            if (await scrollsSideways(page)) problems.push(`${path}: scrolls sideways at 200%`);
            for (const c of await clipped(page)) problems.push(`${path}: cut off at 200%: ${c}`);
        }
        expect([...new Set(problems)]).toEqual([]);
    });
});

test.describe('data saver', () => {
    test('is on by default for a browser that asks to save data, or is on 2G', async ({ browser, baseURL }) => {
        const cases = [
            ['saveData', { addInit: { saveData: true, effectiveType: '4g' } }, true],
            ['2G', { addInit: { saveData: false, effectiveType: '2g' } }, true],
            ['slow 2G', { addInit: { saveData: false, effectiveType: 'slow-2g' } }, true],
            ['Save-Data header', { headers: { 'Save-Data': 'on' } }, true],
            ['4G', { addInit: { saveData: false, effectiveType: '4g' } }, false],
        ];
        // Someone who has never chosen, on devices that have never chosen.
        const state = await newAdult(browser, baseURL, `Save ${run}`);
        for (const [name, opts, on] of cases) {
            const context = await browser.newContext({ baseURL, storageState: state, extraHTTPHeaders: opts.headers });
            if (opts.addInit) {
                await context.addInitScript(c => { Object.defineProperty(Navigator.prototype, 'connection', { get: () => c, configurable: true }); }, opts.addInit);
            }
            const page = await context.newPage();
            await page.goto('/home');
            await page.evaluate(() => localStorage.removeItem('ff.lite'));
            await page.goto('/home');
            expect(await page.evaluate(() => document.documentElement.classList.contains('lite')), name).toBe(on);
            await expect(page.locator('#lite'), name).toHaveAttribute('aria-pressed', String(on));
            await context.close();
        }
    });

    test('is kept per person and per device', async ({ browser, baseURL }) => {
        const state = await newAdult(browser, baseURL, `Lite ${run}`);
        const lite = page => page.evaluate(() => document.documentElement.classList.contains('lite'));
        const a = await browser.newContext({ baseURL, storageState: state });
        const pa = await a.newPage();
        await pa.goto('/home');
        expect(await lite(pa)).toBe(false);
        const saved = pa.waitForResponse(r => r.url().endsWith('/me/data-saver'));
        await pa.locator('#lite').click();
        expect((await (await saved).json()).on).toBe(true);
        expect(await lite(pa)).toBe(true);

        // Another device that has made no choice follows the person's.
        const b = await browser.newContext({ baseURL, storageState: state });
        const pb = await b.newPage();
        await pb.goto('/home');
        expect(await lite(pb)).toBe(true);
        // It turns it off for itself; the first device keeps its own choice.
        const off = pb.waitForResponse(r => r.url().endsWith('/me/data-saver'));
        await pb.locator('#lite').click();
        await off;
        expect(await lite(pb)).toBe(false);
        await pb.reload();
        expect(await lite(pb)).toBe(false);
        await pa.reload();
        expect(await lite(pa)).toBe(true);

        // Under data saver the globe stands still.
        expect(await pa.evaluate(() => new Promise(r => setTimeout(() => r(window.FF.globe.animating()), 300)))).toBe(false);
        await a.close();
        await b.close();
    });
});

test.describe('screenshots', () => {
    test.skip(!process.env.SCREENSHOTS, 'only when SCREENSHOTS is set');
    test.use({ storageState: STEWARD });
    const dir = 'docs/screenshots/milestone-12';
    for (const colorScheme of ['light', 'dark']) {
        for (const width of [360, 1280]) {
            test(`offline note and page, pseudo-locale Home, at ${width}px ${colorScheme}`, async ({ page, context, baseURL }) => {
                await page.emulateMedia({ colorScheme });
                await page.setViewportSize({ width, height: 900 });
                await page.goto('/home');
                await controlled(page);
                await page.goto('/play');
                await context.setOffline(true);
                await page.goto('/home');
                await expect(page.locator('#net-note')).toBeVisible();
                await page.screenshot({ path: `${dir}/offline-note-${width}-${colorScheme}.png` });
                await page.goto('/village');
                await expect(page.locator('#offline-page')).toBeVisible();
                await page.screenshot({ path: `${dir}/offline-page-${width}-${colorScheme}.png`, fullPage: true });
                await context.setOffline(false);
                await context.addCookies([{ name: 'ff_lang', value: 'en-XA', url: baseURL }]);
                await page.goto('/home');
                await page.screenshot({ path: `${dir}/pseudo-home-${width}-${colorScheme}.png`, fullPage: true });
                await page.goto('/play');
                await page.screenshot({ path: `${dir}/pseudo-play-${width}-${colorScheme}.png` });
            });
        }
    }
});

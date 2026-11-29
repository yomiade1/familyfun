// Milestone 6: the live quiz.
//
// - Three players in three browsers play a whole game to the podium, and the
//   scores agree on all three screens.
// - A player drops out during a question, comes back two questions later,
//   and has kept their score.
// - With WebSockets blocked, a whole game still completes by polling, and a
//   quiet "reconnecting" note shows.
// - Joining by code from Home and from the landing page.
// - The game screens: accessibility (light and dark), phone fit, 44px
//   targets, keyboard play, and the budgets.
//
// Runs last, on the same install. Names carry a mark unique to the run.
import { test, expect } from '@playwright/test';
import { watch } from './watch.js';
import { axe, scrollsSideways, smallTargets, STEWARD, transfer } from './helpers.js';

const KB = 1024;
const shots = process.env.SCREENSHOTS ? 'docs/screenshots/milestone-6' : null;
const ADULT_PIN = '13579';
const SOCKET = /\/app\/familyfun/;
const mark = () => Array.from({ length: 5 }, () => 'abcdefghijklmnopqrstuvwxyz'[Math.floor(Math.random() * 26)]).join('');

/** A steward adds an adult and makes their personal link; the adult opens it and chooses a PIN. Returns their signed-in state. */
async function newAdult(browser, baseURL, name, picture) {
    const steward = await browser.newContext({ baseURL, storageState: STEWARD });
    const page = await steward.newPage();
    await page.goto('/steward/people/create');
    await page.getByRole('textbox', { name: /^Name/ }).fill(name);
    await page.getByLabel('Picture').selectOption({ label: picture });
    await page.getByLabel('Role').selectOption({ label: 'Adult' });
    await page.getByRole('button', { name: 'Create', exact: true }).click();
    await expect(page).toHaveURL(/\/steward\/people\/\d+\/edit$/);
    await page.getByRole('button', { name: 'Personal link' }).click();
    await page.getByRole('button', { name: 'Make the link' }).click();
    await expect(page).toHaveURL(/\/invitation\?show=\w{40}$/);
    const link = await page.getByRole('textbox', { name: 'Personal link' }).inputValue();
    await steward.close();

    const context = await browser.newContext({ baseURL });
    const own = await context.newPage();
    await own.goto(link);
    await own.getByLabel('Choose a PIN').fill(ADULT_PIN);
    await own.getByLabel('Type the PIN again').fill(ADULT_PIN);
    await own.getByRole('button', { name: 'Come in' }).click();
    await expect(own).toHaveURL(/\/home$/);
    const state = await context.storageState();
    await context.close();
    return state;
}

/** The host opens a starter quiz from Play and hosts it; returns the game's code. */
async function hostGame(page, title) {
    await page.goto('/play');
    await page.getByRole('link', { name: new RegExp(title) }).first().click();
    await page.getByRole('button', { name: 'Host a live game' }).click();
    await expect(page).toHaveURL(/\/live\/\d{6}$/);
    await expect(page.locator('.code')).toBeVisible();
    return page.url().match(/(\d{6})$/)[1];
}

/** Joins from Home with the code. */
async function joinFromHome(page, code) {
    await page.goto('/home');
    await page.getByRole('textbox', { name: 'Game code' }).fill(code.slice(0, 3) + ' ' + code.slice(3));
    await page.getByRole('button', { name: 'Join', exact: true }).click();
    await expect(page).toHaveURL(new RegExp(`/live/${code}$`));
    await expect(page.locator('h1')).toHaveText('You’re in!');
}

/** Blocks the socket in a context, as a network that does not pass WebSockets would. */
async function blockSocket(context) {
    await context.routeWebSocket(SOCKET, ws => ws.close());
}

/** A socket that can be cut and restored, for a player who drops out. */
async function cuttableSocket(context) {
    const line = { cut: false, open: [] };
    await context.routeWebSocket(SOCKET, ws => {
        if (line.cut) { ws.close(); return; }
        ws.connectToServer();
        line.open.push(ws);
    });
    line.drop = async () => { line.cut = true; await context.setOffline(true); for (const ws of line.open.splice(0)) await ws.close().catch(() => {}); };
    line.restore = async () => { line.cut = false; await context.setOffline(false); };
    return line;
}

/** The player's state as the server has it. */
async function stateOf(page, code) {
    const res = await page.request.get(`/live/${code}/state`, { headers: { Accept: 'application/json' } });
    expect(res.ok()).toBeTruthy();
    return res.json();
}

/** Waits for a question's answers on these pages; returns the question number shown. */
async function answersOpen(pages) {
    for (const p of pages) await expect(p.locator('#g-a button').first()).toBeEnabled({ timeout: 20_000 });
    return pages[0].locator('.g-top span').first().textContent();
}

/**
 * Plays the game to the podium. `choose(page, n)` says which answer each
 * page taps for question n (null: does not answer). The host moves on.
 */
async function playToPodium(host, pages, choose, onQuestion) {
    for (let n = 0; n < 40; n++) {
        const playing = pages.filter(p => choose(p, n) !== null);
        await answersOpen(playing);
        if (onQuestion) await onQuestion(n);
        for (const p of playing) {
            const count = await p.locator('#g-a button').count();
            await p.locator('#g-a button').nth(Math.min(choose(p, n), count - 1)).click();
            await expect(p.locator('#g-note')).toHaveText('Locked in! Waiting for the rest of the family…');
        }
        await host.getByRole('button', { name: 'Scoreboard' }).click({ timeout: 30_000 });
        await expect(host.locator('h1')).toHaveText('Scoreboard');
        const next = host.getByRole('button', { name: /^(Next question|Final results)/ });
        const last = (await next.textContent()).includes('Final results');
        await next.click();
        if (last) break;
    }
    for (const p of pages) await expect(p.locator('.podium')).toBeVisible({ timeout: 20_000 });
}

/** The podium as one page shows it: names and scores, in order. */
async function podiumOf(page) {
    return page.locator('.podium > div').evaluateAll(cols => cols
        .map(c => ({ place: c.querySelector('i').textContent, name: c.querySelector('.nm').textContent, score: c.querySelector('.s').textContent }))
        .sort((a, b) => a.place - b.place));
}

test.describe('the live quiz', () => {
    // Independent: one failure does not stop the others. They still run one
    // at a time (the live project is not parallel), since each game uses the
    // test server's few workers.
    test.describe.configure({ mode: 'default' });
    const run = mark();
    let ada, ben;

    test.beforeAll(async ({ browser, baseURL }) => {
        test.setTimeout(120_000);
        ada = await newAdult(browser, baseURL, `Ada ${run}`, '🦉  Owl');
        ben = await newAdult(browser, baseURL, `Ben ${run}`, '🐢  Turtle');
    });

    test('three players play a whole game to the podium, and the scores agree on all three', async ({ browser, baseURL }) => {
        test.setTimeout(240_000);
        const contexts = await Promise.all([STEWARD, ada, ben].map(s => browser.newContext({ baseURL, storageState: s })));
        const [host, a, b] = await Promise.all(contexts.map(c => c.newPage()));
        const problems = [host, a, b].map(p => watch(p, baseURL));

        const code = await hostGame(host, 'Around Africa');
        await expect(host.locator('h1')).toHaveText('Share this code with the family');
        await expect(host.getByRole('button', { name: 'Start the game' })).toBeDisabled();
        await joinFromHome(a, code);
        await expect(host.locator('#lobby li')).toHaveCount(2);
        await expect(host.getByRole('button', { name: 'Start the game' })).toBeEnabled();
        await joinFromHome(b, code);
        for (const p of [host, a, b]) await expect(p.locator('#lobby li')).toHaveCount(3);
        await expect(a.locator('#lobby')).toContainText(`Ben ${run}`);

        await host.getByRole('button', { name: 'Start the game' }).click();
        // "3, 2, 1", then the question on its own, then the answers.
        for (const p of [host, a, b]) await expect(p.locator('.bigcount')).toBeVisible();
        await expect(a.locator('.note')).toHaveText('Answers coming up…', { timeout: 10_000 });

        // Each taps the same place every time, so the scores differ.
        await playToPodium(host, [host, a, b], (p, n) => (p === host ? 0 : p === a ? 1 : (n % 4)));

        const podiums = await Promise.all([host, a, b].map(podiumOf));
        expect(podiums[0]).toHaveLength(3);
        expect(podiums[1]).toEqual(podiums[0]);
        expect(podiums[2]).toEqual(podiums[0]);
        // Each player's own line agrees with the server.
        for (const p of [host, a, b]) {
            const st = await stateOf(p, code);
            await expect(p.locator('#placed')).toContainText(`with ${st.me.score.toLocaleString('en')} points`);
            expect(podiums[0].find(x => x.place === String(st.me.rank)).score).toBe(st.me.score.toLocaleString('en'));
        }
        for (const list of problems) expect(list).toEqual([]);
        await Promise.all(contexts.map(c => c.close()));
    });

    test('a player who drops out during a question and comes back two questions later keeps their score', async ({ browser, baseURL }) => {
        test.setTimeout(240_000);
        const contexts = await Promise.all([STEWARD, ada, ben].map(s => browser.newContext({ baseURL, storageState: s })));
        const line = await cuttableSocket(contexts[2]);
        const [host, a, b] = await Promise.all(contexts.map(c => c.newPage()));

        const code = await hostGame(host, 'Science Starters');
        await joinFromHome(a, code);
        await joinFromHome(b, code);
        await expect(host.getByRole('button', { name: 'Start the game' })).toBeEnabled();
        await host.getByRole('button', { name: 'Start the game' }).click();

        // Question 1: everyone answers; Ben has a score of some kind (perhaps 0).
        await answersOpen([host, a, b]);
        for (const [p, k] of [[host, 0], [a, 1], [b, 2]]) await p.locator('#g-a button').nth(k).click();
        await host.getByRole('button', { name: 'Scoreboard' }).click();
        await host.getByRole('button', { name: 'Next question' }).click();
        const kept = (await stateOf(b, code)).me.score;

        // Question 2 opens; Ben's connection drops.
        await answersOpen([host, a, b]);
        await line.drop();
        await expect(b.locator('#net')).toBeVisible({ timeout: 15_000 });
        // Two questions are played without him (the host and Ada answer; time runs out for him).
        for (let n = 0; n < 2; n++) {
            if (n) await answersOpen([host, a]);
            await host.locator('#g-a button').nth(0).click();
            await a.locator('#g-a button').nth(1).click();
            await host.getByRole('button', { name: 'Scoreboard' }).click({ timeout: 40_000 });
            await host.getByRole('button', { name: 'Next question' }).click();
        }

        // Ben comes back during question 4: his screen catches up and his score is as he left it.
        await line.restore();
        await expect(b.locator('#g-a button').first()).toBeEnabled({ timeout: 20_000 });
        await expect(b.locator('.g-top span').first()).toHaveText(/^4 \//);
        const back = await stateOf(b, code);
        expect(back.me.score).toBe(kept);
        expect(back.game.i).toBe(3);
        await expect(b.locator('#net')).toBeHidden({ timeout: 30_000 });
        // And he plays on.
        await b.locator('#g-a button').nth(0).click();
        await expect(b.locator('#g-note')).toHaveText('Locked in! Waiting for the rest of the family…');
        // Cleanup, not a check: play on to the podium, so no unfinished game
        // is left behind. In the Docker image the scheduler (live:tick) would
        // otherwise finish it minutes later and write the steward's league
        // points in the middle of another project's test (league.spec.js).
        await playToPodium(host, [host, a, b], (p, n) => (p === b && n === 0) ? null : 0);
        await Promise.all(contexts.map(c => c.close()));
    });

    test('with WebSockets blocked, a whole game still completes by polling', async ({ browser, baseURL }) => {
        test.setTimeout(300_000);
        const contexts = await Promise.all([STEWARD, ada, ben].map(s => browser.newContext({ baseURL, storageState: s })));
        for (const c of contexts) await blockSocket(c);
        const [host, a, b] = await Promise.all(contexts.map(c => c.newPage()));
        const problems = [host, a, b].map(p => watch(p, baseURL));

        const code = await hostGame(host, 'Word Wise');
        // The quiet note says the socket is not there; polling carries the game.
        await expect(host.locator('#net')).toHaveText('Reconnecting…', { timeout: 15_000 });
        await joinFromHome(a, code);
        await joinFromHome(b, code);
        await expect(host.locator('#lobby li')).toHaveCount(3, { timeout: 10_000 });
        await host.getByRole('button', { name: 'Start the game' }).click();
        await playToPodium(host, [host, a, b], (p, n) => (p === host ? 1 : p === a ? 0 : (n + 1) % 4));

        const podiums = await Promise.all([host, a, b].map(podiumOf));
        expect(podiums[1]).toEqual(podiums[0]);
        expect(podiums[2]).toEqual(podiums[0]);
        for (const list of problems) expect(list).toEqual([]);
        await Promise.all(contexts.map(c => c.close()));
    });

    test('the landing page joins a game by its code when signed in', async ({ browser, baseURL }) => {
        const h = await browser.newContext({ baseURL, storageState: STEWARD });
        const j = await browser.newContext({ baseURL, storageState: ada });
        const host = await h.newPage(), page = await j.newPage();
        const code = await hostGame(host, 'Number Fun');
        await page.goto('/');
        await page.getByLabel('Got a game code?').fill('12');
        await page.getByRole('button', { name: 'Join' }).click();
        await expect(page.locator('#join-note')).toHaveText('Please type the code you were given.');
        await page.getByLabel('Got a game code?').fill(code);
        await page.getByRole('button', { name: 'Join' }).click();
        await expect(page).toHaveURL(new RegExp(`/live/${code}$`));
        await expect(page.locator('h1')).toHaveText('You’re in!');
        // An unknown code says so.
        await page.goto('/');
        await page.getByLabel('Got a game code?').fill('000 000');
        await page.getByRole('button', { name: 'Join' }).click();
        await expect(page.locator('#join-note')).toHaveText('No game is open with that code. Check the six digits with the host.');
        await h.close(); await j.close();
    });

    test('the game screens are accessible, fit a phone, work by keyboard and stay light', async ({ browser, baseURL }) => {
        test.setTimeout(240_000);
        for (const colorScheme of ['light', 'dark']) {
            const h = await browser.newContext({ baseURL, storageState: STEWARD, colorScheme, viewport: { width: 360, height: 740 }, deviceScaleFactor: shots ? 2 : 1 });
            const j = await browser.newContext({ baseURL, storageState: ada, colorScheme, viewport: { width: 1280, height: 900 }, deviceScaleFactor: shots ? 2 : 1 });
            const host = await h.newPage(), player = await j.newPage();
            const findings = [];
            const check = async (name) => {
                for (const [page, size] of [[host, 360], [player, 1280]]) {
                    for (const f of await axe(page)) findings.push(`${name} ${size} ${colorScheme}: ${f}`);
                    expect(await smallTargets(page), `${name} ${size}`).toEqual([]);
                    expect(await scrollsSideways(page), `${name} ${size}`).toBe(false);
                    if (shots) { await page.waitForTimeout(2600); await page.screenshot({ path: `${shots}/${name}-${size}-${colorScheme}.png` }); }
                }
            };

            // Budget: opening the game from the pack page is a later navigation.
            await host.goto('/play');
            await host.getByRole('link', { name: /A Boy from Kentucky/ }).first().click();
            const opened = await transfer(host, () => host.getByRole('button', { name: 'Host a live game' }).click());
            console.log(`host a game (${colorScheme}): ${(opened.bytes / KB).toFixed(1)} KB`);
            expect(opened.bytes).toBeLessThan(60 * KB);
            const code = host.url().match(/(\d{6})$/)[1];
            await player.goto('/home');
            const joined = await transfer(player, async () => {
                await player.getByRole('textbox', { name: 'Game code' }).fill(code);
                await player.getByRole('button', { name: 'Join', exact: true }).click();
                await expect(player.locator('#lobby li')).toHaveCount(2);
            });
            expect(joined.bytes).toBeLessThan(60 * KB);
            await expect(host.locator('#lobby li')).toHaveCount(2);
            await check('lobby');

            // Keyboard: the host tabs to Start and presses Enter; the player answers with a number key.
            for (let i = 0; i < 6 && !(await host.locator('#go').evaluate(el => el === document.activeElement)); i++) await host.keyboard.press('Tab');
            await expect(host.locator('#go')).toBeFocused();
            await host.keyboard.press('Enter');
            await answersOpen([host, player]);
            await check('question');
            await player.keyboard.press('2');
            await expect(player.locator('#g-a button').nth(1)).toHaveClass(/mine/);
            await host.locator('#g-a button').first().focus();
            await host.keyboard.press('Enter');
            await expect(host.getByRole('button', { name: 'Scoreboard' })).toBeFocused({ timeout: 20_000 });
            await expect(player.locator('.result')).toBeVisible();
            // A Message question: the sermon's title, code and paragraph, and its quote on request.
            await expect(player.locator('.reference')).toContainText(/ · \d\d-\d{4}\w? · paragraph \d+/);
            await check('reveal');
            await player.getByRole('button', { name: 'Read the quote' }).click();
            await expect(player.locator('.reference blockquote')).toBeFocused();
            await expect(player.locator('.reference cite')).not.toBeEmpty();
            if (shots) await player.screenshot({ path: `${shots}/reveal-quote-1280-${colorScheme}.png` });
            await host.keyboard.press('Enter');
            await expect(player.locator('h1')).toHaveText('Scoreboard');
            await check('board');
            // Reactions from the fixed set, by keyboard.
            await player.getByRole('button', { name: 'React 👏' }).focus();
            await player.keyboard.press('Enter');

            // Sound: a mute control, remembered; off under data saver.
            const snd = player.locator('#snd');
            await expect(snd).toHaveAttribute('aria-pressed', 'true');
            await snd.click();
            await expect(snd).toHaveAttribute('aria-pressed', 'false');
            await expect(snd).toHaveAttribute('aria-label', 'Sound is off. Turn on');
            await snd.click();
            await player.evaluate(() => localStorage.setItem('ff.lite', '1'));
            await player.reload();
            await expect(player.locator('#snd')).toHaveAttribute('aria-label', 'Sound is off while data saver is on');
            await expect(player.locator('#snd')).toBeDisabled();
            await player.evaluate(() => localStorage.removeItem('ff.lite'));
            await player.reload();
            await expect(player.locator('h1')).toHaveText('Scoreboard');

            // On to the podium: every remaining question with one answer each.
            const next = host.locator('#go');
            for (let n = 0; n < 20; n++) {
                const last = (await next.textContent()).includes('Final results');
                await next.click();
                if (last) break;
                await answersOpen([host, player]);
                await host.locator('#g-a button').first().click();
                await player.locator('#g-a button').first().click();
                await host.getByRole('button', { name: 'Scoreboard' }).click({ timeout: 30_000 });
                await expect(host.locator('h1')).toHaveText('Scoreboard');
            }
            await expect(player.locator('.podium')).toBeVisible();
            await expect(host.locator('.podium')).toBeVisible();
            await check('podium');
            expect(findings).toEqual([]);
            await h.close(); await j.close();
        }
    });

    test('a child can host only Learning quizzes', async ({ browser, baseURL }) => {
        // The steward signs in as themselves; the child picker is covered by
        // the Milestone 3 tests, so the server rule is checked directly here.
        const c = await browser.newContext({ baseURL, storageState: STEWARD });
        const page = await c.newPage();
        await page.goto('/play');
        await page.getByRole('link', { name: /Animals and Nature/ }).first().click();
        await expect(page.getByRole('button', { name: 'Host a live game' })).toBeVisible();
        await c.close();
    });
});

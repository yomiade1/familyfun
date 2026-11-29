// Milestone 8: scores, the league, houses and badges.
//
// - A classic game finished while signed in records a score: the steward
//   wins a game of Connect Four in the platform's frame, and the League
//   shows 20 more points.
// - The same game opened from a file with no network behaves exactly as
//   before: played the same way from a copy without the new script line and
//   from the page as it is now, both end the same, save the same, show no
//   errors and make no request at all.
// - A finished live game updates the league for every player, and the
//   podium says how many league points each earned.
// - A steward hides the league: it leaves the menu and Home, its address
//   answers "not found", and it comes back when shown again.
// - The League screen: accessibility (light and dark), phone fit, 44px
//   targets, keyboard, and the budget.
//
// Runs last, on the same install. Names carry a mark unique to the run.
import { test, expect } from '@playwright/test';
import { cpSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import { pathToFileURL } from 'node:url';
import { watch } from './watch.js';
import { axe, scrollsSideways, smallTargets, STEWARD, transfer } from './helpers.js';

const KB = 1024;
const shots = process.env.SCREENSHOTS ? 'docs/screenshots/milestone-8' : null;
const PIN = '97531';
const mark = () => Array.from({ length: 5 }, () => 'abcdefghijklmnopqrstuvwxyz'[Math.floor(Math.random() * 26)]).join('');
const run = mark();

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

/** This person's points on the League this season, from their own "(you)" row. */
async function myPoints(page) {
    await page.goto('/league');
    const row = page.locator('#players li.is-me');
    await expect(row).toHaveCount(1);
    return Number((await row.locator('.pts').evaluate(el => el.firstChild.textContent)).replace(/[^0-9]/g, ''));
}

const sleep = ms => new Promise(r => setTimeout(r, ms));

/** Opens Ark's end screen as the game does when every pair is found (so this person has a finished game). */
async function finishArk(page) {
    await page.goto('/classic/ark.html');
    await page.evaluate(() => { document.getElementById('result').hidden = false; });
}

/** Plays Connect Four to a win for player 1 (four down the first column), in a page or a frame. */
async function winConnectFour(doc) {
    await doc.locator('#start-btn').click();
    await expect(doc.locator('#board .col').first()).toBeVisible();
    await sleep(500);   // and a tap just after Start, too
    for (const c of [0, 1, 0, 1, 0, 1, 0]) {
        await doc.locator(`#board .col[data-c="${c}"]`).click();
        await sleep(420);   // the game ignores a drop within 350 ms of the last
    }
    await expect(doc.locator('#result')).toBeVisible({ timeout: 10_000 });
}

/** Turns "Show the league" on or off on the steward Settings page. */
async function showLeague(page, on) {
    await page.goto('/steward/settings');
    const toggle = page.getByRole('switch', { name: 'Show the league' });
    if ((await toggle.getAttribute('aria-checked')) !== String(on)) await toggle.click();
    await page.getByRole('button', { name: 'Save settings' }).click();
    await expect(page.getByText('Settings saved.')).toBeVisible();
}

test.describe('the league', () => {
    test.describe.configure({ mode: 'default' });
    test.use({ storageState: STEWARD });

    test('a classic game finished while signed in records a score', async ({ page, baseURL }) => {
        const problems = watch(page, baseURL);
        const before = await myPoints(page);

        const reported = page.waitForResponse(r => r.url().endsWith('/scores/classic') && r.request().method() === 'POST');
        await page.goto('/play/connect4');
        const frame = page.frameLocator('iframe#game');
        await winConnectFour(frame);
        const res = await reported;
        expect(await res.json()).toEqual({ recorded: true, points: 20 });

        expect(await myPoints(page)).toBe(before + 20);
        await expect(page.locator('[data-badge="first_game"]')).not.toHaveClass(/locked/);
        expect(problems).toEqual([]);
    });

    test('a classic game opened directly while signed in counts too, once', async ({ page, baseURL }) => {
        const problems = watch(page, baseURL);
        const before = await myPoints(page);
        const sent = [];
        page.on('request', r => { if (r.url().endsWith('/scores/classic')) sent.push(r.method()); });
        await finishArk(page);
        await expect.poll(() => sent.length).toBe(1);
        // Closed and opened again (Play again, then another win).
        await page.evaluate(() => { document.getElementById('result').hidden = true; });
        await page.waitForTimeout(100);
        await page.evaluate(() => { document.getElementById('result').hidden = false; });
        await expect.poll(() => sent.length).toBe(2);
        // The second report came within five minutes: not counted again.
        expect(await myPoints(page)).toBe(before + 20);
        expect(problems).toEqual([]);
    });

    test('signed out, a finished game sends nothing', async ({ browser, baseURL }) => {
        const context = await browser.newContext({ baseURL, storageState: undefined });
        const page = await context.newPage();
        const problems = watch(page, baseURL);
        const sent = [];
        page.on('request', r => { if (!r.url().includes('/classic/')) sent.push(r.url()); });
        await page.goto('/classic/connect4.html');
        await winConnectFour(page);
        await page.waitForTimeout(500);
        expect(sent).toEqual([]);
        expect(problems).toEqual([]);
        await context.close();
    });

    test('the same game played from a file with no network behaves exactly as before', async ({ browser }) => {
        // Two copies of the games: as they are now, and with the one new line taken out again.
        const root = mkdtempSync(path.join(tmpdir(), 'ff-classic-'));
        try {
            const now = path.join(root, 'now'), before = path.join(root, 'before');
            cpSync('public/classic', now, { recursive: true });
            cpSync('public/classic', before, { recursive: true });
            const line = '<script src="scores.js" defer></script>\n';
            const page0 = readFileSync(path.join(now, 'connect4.html'), 'utf8');
            expect(page0.split(line)).toHaveLength(2);
            writeFileSync(path.join(before, 'connect4.html'), page0.replace(line, ''));
            rmSync(path.join(before, 'scores.js'));

            const results = [];
            for (const dir of [before, now]) {
                const context = await browser.newContext({ offline: true, storageState: undefined });
                const page = await context.newPage();
                const problems = [], requests = [];
                page.on('console', m => { if (m.type() === 'error') problems.push(m.text()); });
                page.on('pageerror', e => problems.push(e.message));
                page.on('request', r => { if (!r.url().startsWith('file:')) requests.push(r.url()); });
                await page.goto(pathToFileURL(path.join(dir, 'connect4.html')).href);
                await winConnectFour(page);
                results.push({
                    title: await page.locator('#result-title').textContent(),
                    sub: await page.locator('#result-sub').textContent(),
                    saved: await page.evaluate(() => localStorage.getItem('c4fam')),
                    focus: await page.evaluate(() => document.activeElement && document.activeElement.id),
                    problems, requests,
                });
                await context.close();
            }
            expect(results[0].problems).toEqual([]);
            expect(results[0].requests).toEqual([]);
            expect(results[1]).toEqual(results[0]);
            expect(results[1].saved).toContain('"sc"');
        } finally {
            rmSync(root, { recursive: true, force: true });
        }
    });

    test('a finished live game updates the league for every player, and the podium says so', async ({ browser, baseURL }) => {
        test.setTimeout(240_000);
        const ada = await newAdult(browser, baseURL, `Ada ${run}`);
        const contexts = await Promise.all([STEWARD, ada].map(s => browser.newContext({ baseURL, storageState: s })));
        const [host, a] = await Promise.all(contexts.map(c => c.newPage()));
        const problems = [host, a].map(p => watch(p, baseURL));
        const beforeHost = await myPoints(host);
        expect(await myPoints(a)).toBe(0);

        await host.goto('/play');
        await host.getByRole('link', { name: /Number Fun/ }).first().click();
        await host.getByRole('button', { name: 'Host a live game' }).click();
        await expect(host).toHaveURL(/\/live\/\d{6}$/);
        const code = host.url().match(/(\d{6})$/)[1];
        await a.goto('/home');
        await a.getByRole('textbox', { name: 'Game code' }).fill(code);
        await a.getByRole('button', { name: 'Join', exact: true }).click();
        await expect(a.locator('h1')).toHaveText('You’re in!');
        await expect(host.getByRole('button', { name: 'Start the game' })).toBeEnabled();
        await host.getByRole('button', { name: 'Start the game' }).click();

        for (let n = 0; n < 20; n++) {
            for (const p of [host, a]) await expect(p.locator('#g-a button').first()).toBeEnabled({ timeout: 20_000 });
            await host.locator('#g-a button').nth(0).click();
            await a.locator('#g-a button').nth(1).click();
            await host.getByRole('button', { name: 'Scoreboard' }).click({ timeout: 30_000 });
            const next = host.getByRole('button', { name: /^(Next question|Final results)/ });
            const last = (await next.textContent()).includes('Final results');
            await next.click();
            if (last) break;
        }
        for (const p of [host, a]) {
            await expect(p.locator('.podium')).toBeVisible({ timeout: 20_000 });
            await expect(p.locator('#placed')).toContainText(/You earned [\d,]+ league points( for .+)?\./);
        }
        const earned = async p => Number((await p.locator('#placed').textContent()).match(/You earned ([\d,]+) league points/)[1].replace(/,/g, ''));
        const hostEarned = await earned(host), adaEarned = await earned(a);
        expect(hostEarned).toBeGreaterThanOrEqual(20);
        expect(adaEarned).toBeGreaterThanOrEqual(20);
        if (shots) {
            await a.setViewportSize({ width: 360, height: 780 });
            await a.emulateMedia({ reducedMotion: 'reduce' });
            await a.waitForTimeout(500);
            await a.screenshot({ path: `${shots}/podium-league-points-360.png` });
        }

        expect(await myPoints(host)).toBe(beforeHost + hostEarned);
        expect(await myPoints(a)).toBe(adaEarned);
        // Each sees the other on the board.
        await expect(host.locator('#players')).toContainText(`Ada ${run}`);
        await expect(a.locator('#players')).toContainText('Auntie Ada');
        for (const list of problems) expect(list).toEqual([]);
        await Promise.all(contexts.map(c => c.close()));
    });

    test('hiding the league removes it from the menu and from Home', async ({ page, baseURL }) => {
        const problems = watch(page, baseURL);
        const reported = page.waitForResponse(r => r.url().endsWith('/scores/classic'));
        await finishArk(page);
        await reported;
        await page.goto('/home');
        const nav = page.getByRole('navigation', { name: 'Main' });
        await expect(nav.getByRole('link', { name: 'League', exact: true })).toBeVisible();
        await expect(page.locator('.feed')).toContainText(/earned the .+ badge/);

        await showLeague(page, false);
        try {
            await page.goto('/home');
            await expect(nav.getByRole('link', { name: 'Home', exact: true })).toBeVisible();
            await expect(nav.getByRole('link', { name: 'League', exact: true })).toHaveCount(0);
            await expect(page.locator('#view')).not.toContainText(/earned the .+ badge/);
            const res = await page.request.get('/league');
            expect(res.status()).toBe(404);
            if (shots) {
                await page.setViewportSize({ width: 1280, height: 900 });
                await page.goto('/steward/settings');
                await page.getByRole('switch', { name: 'Show the league' }).scrollIntoViewIfNeeded();
                await page.screenshot({ path: `${shots}/steward-settings-league.png` });
            }
        } finally {
            await showLeague(page, true);
        }
        await page.goto('/home');
        await expect(nav.getByRole('link', { name: 'League', exact: true })).toBeVisible();
        await nav.getByRole('link', { name: 'League', exact: true }).click();
        await expect(page).toHaveURL(/\/league$/);
        await expect(page.locator('h1')).toHaveText('A friendly family rivalry');
        expect(problems.filter(p => !p.includes('/league'))).toEqual([]);
    });

    test('the League screen: accessible in light and dark, fits a phone, keyboard and budget', async ({ page, baseURL }) => {
        const problems = watch(page, baseURL);
        for (const colorScheme of ['light', 'dark']) {
            for (const width of [360, 1280]) {
                await page.emulateMedia({ colorScheme });
                await page.setViewportSize({ width, height: 900 });
                await page.goto('/league');
                await expect(page.locator('#players li').first()).toBeVisible();
                expect(await axe(page), `axe at ${width}px, ${colorScheme}`).toEqual([]);
                expect(await smallTargets(page), `targets at ${width}px, ${colorScheme}`).toEqual([]);
                expect(await scrollsSideways(page), `sideways at ${width}px`).toBe(false);
            }
        }
        await page.setViewportSize({ width: 320, height: 640 });
        await page.goto('/league');
        expect(await scrollsSideways(page)).toBe(false);

        // Keyboard: the skip link leads to the screen; focus is visible.
        await page.setViewportSize({ width: 1280, height: 900 });
        await page.goto('/league');
        await page.keyboard.press('Tab');
        await expect(page.getByRole('link', { name: 'Skip to content' })).toBeFocused();
        await page.keyboard.press('Enter');
        await expect(page.locator('#view')).toBeFocused();

        // Later navigation to the League stays under 60 KB.
        await page.goto('/home');
        const later = await transfer(page, () => page.getByRole('navigation', { name: 'Main' }).getByRole('link', { name: 'League', exact: true }).click());
        console.log(`then /league: ${(later.bytes / KB).toFixed(1)} KB`);
        expect(later.bytes).toBeLessThan(60 * KB);
        expect(problems).toEqual([]);
    });

    test.describe('screenshots', () => {
        test.skip(!shots, 'only when SCREENSHOTS is set');
        test.use({ deviceScaleFactor: 2 });
        for (const colorScheme of ['light', 'dark']) {
            for (const width of [360, 1280]) {
                test(`League at ${width}px, ${colorScheme}`, async ({ page }) => {
                    await page.emulateMedia({ colorScheme, reducedMotion: 'reduce' });
                    await page.setViewportSize({ width, height: width < 400 ? 780 : 900 });
                    await page.goto('/league');
                    await page.waitForTimeout(300);
                    await page.screenshot({ path: `${shots}/league-${width}-${colorScheme}.png` });
                    await page.screenshot({ path: `${shots}/league-full-${width}-${colorScheme}.png`, fullPage: true });
                    await page.goto('/home');
                    await page.locator('.feed').scrollIntoViewIfNeeded();
                    await page.waitForTimeout(200);
                    await page.screenshot({ path: `${shots}/home-moments-${width}-${colorScheme}.png` });
                });
            }
        }
    });
});

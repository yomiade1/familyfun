// Milestone 11: new Bible and Message games.
//
// - Each game is playable start to finish by touch and by keyboard, at 360px
//   and 1280px, and offline after first load.
// - A finished game records a score; a flagged item no longer appears in its
//   game.
// - Each game opens from the Play screen in the frame and returns to it.
// - The game pages and the steward's editor: accessibility (light and dark),
//   44px targets, no sideways scrolling at 320px, and the budget.
//
// Runs last, after the discover project, on the same install, as the steward.
import { test, expect } from '@playwright/test';
import { watch } from './watch.js';
import { axe, scrollsSideways, smallTargets, STEWARD, transfer } from './helpers.js';

test.use({ storageState: STEWARD });

const KB = 1024;
const shots = process.env.SCREENSHOTS ? 'docs/screenshots/milestone-11' : null;
const GAMES = ['finish-the-quote', 'which-sermon', 'where-preached', 'sermon-timeline', 'verse-builder', 'bible-journeys'];

/** The page's own data: the items it plays with. */
const pageData = page => page.evaluate(() => JSON.parse(document.getElementById('game-data').textContent));

/** Presses Tab until the focused element matches, as a keyboard user would. */
async function tabTo(page, test, limit = 80) {
    for (let i = 0; i < limit; i++) {
        if (await page.evaluate(test)) return;
        await page.keyboard.press('Tab');
    }
    throw new Error('could not reach it by Tab');
}

/** Starts a game from its menu: three turns (or the first journey), and the given level. */
async function start(page, slug, { keyboard = false, level = 'medium' } = {}) {
    await expect(page.locator('#menu')).toBeVisible();
    if (slug === 'verse-builder') await page.locator(`label[for="level-${level}"]`).click();
    if (slug !== 'bible-journeys') await page.locator('label[for="turns-3"]').click();
    if (keyboard) {
        await page.locator('#player-0').focus();
        await tabTo(page, () => document.activeElement && document.activeElement.id === 'start-btn');
        await page.keyboard.press('Enter');
    } else {
        await page.locator('#start-btn').click();
    }
    await expect(page.locator('#game')).toBeVisible();
}

/** Plays one turn; by touch it answers right where it can, by keyboard it uses keys only. */
async function playTurn(page, slug, data, keyboard) {
    await expect(page.locator('#prompt')).not.toBeEmpty();
    if (slug === 'sermon-timeline') {
        if (keyboard) {
            await tabTo(page, () => document.activeElement && document.activeElement.textContent === 'Check the order');
            await page.keyboard.press('Enter');
        } else {
            // Put them in order by moving the earliest up, one at a time.
            const days = await page.locator('.order li').evaluateAll(lis => lis.map(li => li.dataset.id));
            const byId = Object.fromEntries(data.items.map(i => [String(i.id), i.sermon.day]));
            const want = [...days].sort((a, b) => byId[a] < byId[b] ? -1 : 1);
            for (let target = 0; target < want.length; target++) {
                for (;;) {
                    const ids = await page.locator('.order li').evaluateAll(lis => lis.map(li => li.dataset.id));
                    const at = ids.indexOf(want[target]);
                    if (at === target) break;
                    await page.locator(`.order li[data-id="${want[target]}"] button`).first().click();
                }
            }
            await page.getByRole('button', { name: 'Check the order' }).click();
            await expect(page.locator('#verdict')).toHaveText('5 of 5 in the right place');
        }
    } else if (slug === 'verse-builder') {
        if (keyboard) {
            await page.keyboard.press('Tab');
            await tabTo(page, () => document.activeElement && document.activeElement.closest('.tiles'));
            // Each tile moves focus on to the next, then to "Check the verse".
            for (let i = 0; i < 80 && await page.locator('.tiles').count(); i++) {
                const onCheck = await page.evaluate(() => document.activeElement && document.activeElement.textContent === 'Check the verse');
                await page.keyboard.press('Enter');
                if (onCheck) break;
            }
        } else {
            // Tap the words of the verse in order.
            const tiles = page.locator('.tiles .tile:not([disabled])');
            const words = await tiles.evaluateAll(ts => ts.map(t => t.textContent));
            const verse = data.items.find(v => {
                const w = v.text.split(/\s+/);
                return w.length === words.length && [...w].sort().join(' ') === [...words].sort().join(' ');
            });
            for (const word of verse.text.split(/\s+/)) {
                await page.locator('.tiles .tile:not([disabled])', { hasText: new RegExp(`^${word.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}$`) }).first().click();
            }
            await page.getByRole('button', { name: 'Check the verse' }).click();
            await expect(page.locator('#verdict')).toHaveText('Right!');
            await expect(page.locator('#source cite')).toHaveText(verse.ref);
        }
    } else if (keyboard) {
        await page.keyboard.press('1');
    } else {
        // Tap the right answer, known from the page's data.
        const right = await rightAnswer(page, slug, data);
        await page.locator('#stage .choice', { hasText: right }).first().click();
        await expect(page.locator('#verdict')).toHaveText('Right!');
    }
    await expect(page.locator('#reveal')).toBeVisible();
    await expect(page.locator('#source')).not.toBeEmpty();
    await expect(page.locator('#next')).toBeFocused();
    if (keyboard) await page.keyboard.press('Enter'); else await page.locator('#next').click();
}

async function rightAnswer(page, slug, data) {
    const shown = await page.locator('#stage').innerText();
    const prompt = await page.locator('#prompt').innerText();
    for (const it of data.items) {
        if (slug === 'finish-the-quote' && shown.includes(it.quote.replace(it.answer, '?').slice(0, 25))) return it.answer;
        if (slug === 'which-sermon' && shown.includes(it.quote)) return it.sermon.title;
        if (slug === 'where-preached' && shown.startsWith(it.sermon.title + '\n') && shown.includes(it.sermon.date)) return it.sermon.place;
        if (slug === 'bible-journeys' && shown.startsWith(it.question) && prompt.endsWith(it.place)) return it.answers[it.correct];
    }
    throw new Error(`no item matches what ${slug} shows`);
}

/** Plays a whole game to its end sheet. */
async function playAll(page, slug, keyboard) {
    const data = await pageData(page);
    const total = parseInt((await page.locator('#turn-n').textContent()).match(/of (\d+)/)[1], 10);
    for (let n = 0; n < total; n++) await playTurn(page, slug, data, keyboard);
    await expect(page.locator('#final')).toBeVisible();
    await expect(page.locator('#frows li')).toHaveCount(1);
}

for (const slug of GAMES) {
    test.describe(slug, () => {
        test('plays start to finish by touch at 360px, offline after first load, and a finished game records a score', async ({ page, baseURL }) => {
            test.setTimeout(120_000);
            const problems = watch(page, baseURL);
            await page.setViewportSize({ width: 360, height: 780 });
            await page.goto(`/games/${slug}`);
            expect(await scrollsSideways(page)).toBe(false);

            // Offline: the whole game, start to finish, with no connection.
            await page.context().setOffline(true);
            await start(page, slug);
            await playAll(page, slug, false);
            await expect(page.locator('#final-sub')).toHaveText(/^You scored \d+ points?\.$/);
            await page.locator('#final-menu').click();
            await page.context().setOffline(false);

            // Online again: a finished game is reported for the League.
            await start(page, slug);
            const reported = page.waitForResponse(r => r.url().endsWith('/scores/classic') && r.request().method() === 'POST');
            await playAll(page, slug, false);
            const res = await reported;
            expect(JSON.parse(res.request().postData())).toEqual({ game: slug });
            expect((await res.json()).recorded).toBe(true);
            expect(problems).toEqual([]);
        });

        test('plays start to finish by keyboard at 1280px, two players taking turns', async ({ page, baseURL }) => {
            test.setTimeout(120_000);
            const problems = watch(page, baseURL);
            await page.setViewportSize({ width: 1280, height: 900 });
            await page.goto(`/games/${slug}`);
            await page.locator('#add-player').click();
            await page.keyboard.type('Bola');
            await start(page, slug, { keyboard: true, level: 'hard' });
            await expect(page.locator('#whose-name')).toHaveText(/’s turn$/);
            const data = await pageData(page);
            const total = parseInt((await page.locator('#turn-n').textContent()).match(/of (\d+)/)[1], 10);
            for (let n = 0; n < total; n++) {
                await expect(page.locator('#whose-name')).toHaveText(n % 2 ? 'Bola’s turn' : /’s turn$/);
                await playTurn(page, slug, data, true);
            }
            await expect(page.locator('#final')).toBeVisible();
            await expect(page.locator('#frows li')).toHaveCount(2);
            await expect(page.locator('#again')).toBeFocused();
            expect(problems).toEqual([]);
        });
    });
}

test('each game opens from the Play screen in the frame, and its own link returns there', async ({ page, baseURL }) => {
    const problems = watch(page, baseURL);
    for (const slug of GAMES) {
        await page.goto('/play');
        await page.locator(`.lib a[href="/play/${slug}"]`).click();
        await expect(page).toHaveURL(new RegExp(`/play/${slug}$`));
        const frame = page.frameLocator('iframe#game');
        await expect(frame.locator('#start-btn')).toBeVisible();
        await frame.getByRole('link', { name: 'All games' }).click();
        await expect(page).toHaveURL(/\/play$/);
        await expect(page.locator('iframe')).toHaveCount(0);
    }
    expect(problems).toEqual([]);
});

test('a flagged item no longer appears in its game, and a steward restores it', async ({ page, baseURL }) => {
    const problems = watch(page, baseURL);
    await page.goto('/games/which-sermon');
    await start(page, 'which-sermon');
    const quote = await page.locator('#stage .said').textContent();
    const data = await pageData(page);
    const item = data.items.find(i => i.quote === quote);
    await page.locator('#stage .choice').first().click();
    await page.getByRole('button', { name: 'Something wrong here? Flag it' }).click();
    await expect(page.getByRole('dialog', { name: 'Flag this item' })).toBeVisible();
    await page.getByLabel('What is wrong?').fill('The title looks wrong');
    await page.getByRole('button', { name: 'Flag it', exact: true }).click();
    await expect(page.locator('#verdict')).toHaveText(/out of the game/);
    await expect(page.locator('#next')).toBeFocused();

    await page.reload();
    expect((await pageData(page)).items.map(i => i.id)).not.toContain(item.id);

    // The steward's list shows it flagged, with the reason; restoring brings it back.
    await page.goto('/steward/game-items');
    const row = page.getByRole('row', { name: /The title looks wrong/ });
    await expect(row).toHaveCount(1);
    await row.getByRole('button', { name: 'Restore' }).click();
    await expect(page.getByRole('row', { name: /The title looks wrong/ })).toHaveCount(0);
    await page.goto('/games/which-sermon');
    expect((await pageData(page)).items.map(i => i.id)).toContain(item.id);
    expect(problems).toEqual([]);
});

test('the steward adds an item with the Studio\'s Scripture picker, and it is in the game', async ({ page, baseURL }) => {
    const problems = watch(page, baseURL);
    await page.goto('/steward/game-items');
    await page.getByRole('button', { name: 'Add an item' }).click();
    await page.getByText('Add to Verse Builder').click();
    await expect(page).toHaveURL(/\/studio\/games\/verse-builder\/new$/);
    await page.getByLabel('Book').selectOption('Psalms');
    await page.getByLabel('Chapter').fill('100');
    await page.getByLabel('Verse', { exact: true }).fill('2');
    await page.getByLabel('The verse, word for word').fill('Serve the LORD with gladness: come before his presence with singing.');
    await page.getByRole('button', { name: 'Save the item' }).click();
    await expect(page).toHaveURL(/\/studio\/game-items\/\d+$/);
    await page.goto('/games/verse-builder');
    expect((await pageData(page)).items.map(i => i.ref)).toContain('Psalms 100:2');

    // The sermon picker finds a sermon by its title for a catalogue-only item.
    await page.goto('/studio/games/sermon-timeline/new');
    await page.getByLabel('Find a sermon by title, year or code').fill('Seventh Seal');
    await page.locator('[data-picks] .pick').first().click();
    await expect(page.locator('#item-sermon')).toHaveValue('63-0324E');
    expect(problems).toEqual([]);
});

test.describe('quality', () => {
    for (const colorScheme of ['light', 'dark']) {
        for (const width of [360, 1280]) {
            test(`no serious accessibility findings and 44px targets at ${width}px, ${colorScheme}`, async ({ page }) => {
                test.setTimeout(90_000);
                await page.emulateMedia({ colorScheme });
                await page.setViewportSize({ width, height: 900 });
                for (const slug of GAMES) {
                    await page.goto(`/games/${slug}`);
                    expect(await axe(page), `${slug} menu`).toEqual([]);
                    expect(await smallTargets(page), `${slug} menu`).toEqual([]);
                    await start(page, slug);
                    expect(await axe(page), `${slug} turn`).toEqual([]);
                    if (slug === 'sermon-timeline') await page.getByRole('button', { name: 'Check the order' }).click();
                    else if (slug === 'verse-builder') { await page.locator('.tiles .tile').first().click(); await page.getByRole('button', { name: 'Check the verse' }).click(); }
                    else await page.locator('#stage .choice').first().click();
                    expect(await axe(page), `${slug} after the turn`).toEqual([]);
                    expect(await smallTargets(page), `${slug} after the turn`).toEqual([]);
                }
                for (const url of ['/studio/games/finish-the-quote/new', '/studio/games/bible-journeys/new']) {
                    await page.goto(url);
                    expect(await axe(page), url).toEqual([]);
                }
            });
        }
    }

    test('nothing scrolls sideways at 320px', async ({ page }) => {
        await page.setViewportSize({ width: 320, height: 640 });
        for (const slug of GAMES) {
            await page.goto(`/games/${slug}`);
            expect(await scrollsSideways(page), slug).toBe(false);
            await start(page, slug);
            expect(await scrollsSideways(page), `${slug} playing`).toBe(false);
        }
        await page.goto('/studio/games/which-sermon/new');
        expect(await scrollsSideways(page)).toBe(false);
    });

    test('budget: each game is under 60 KB on a later navigation, and asks no other host', async ({ page, baseURL }) => {
        const problems = watch(page, baseURL);
        await page.goto('/play');
        for (const slug of GAMES) {
            const t = await transfer(page, () => page.goto(`/games/${slug}`));
            console.log(`${slug}: ${(t.bytes / KB).toFixed(1)} KB\n  ${t.files.join('\n  ')}`);
            expect(t.bytes, slug).toBeLessThan(60 * KB);
        }
        expect(problems).toEqual([]);
    });

    test('data saver and reduced motion: nothing moves', async ({ page }) => {
        await page.addInitScript(() => { try { localStorage.setItem('ff.lite', '1'); } catch (e) {} });
        await page.goto('/games/finish-the-quote');
        await expect(page.locator('html')).toHaveClass(/lite/);
        await start(page, 'finish-the-quote');
        await page.locator('#stage .choice').first().click();
        expect(await page.locator('#final .sheet').evaluate(el => getComputedStyle(el).animationName)).toBe('none');
    });
});

test.describe('screenshots', () => {
    test.skip(!shots, 'only when SCREENSHOTS is set');
    for (const colorScheme of ['light', 'dark']) {
        for (const width of [360, 1280]) {
            test(`the games at ${width}px, ${colorScheme}`, async ({ page }) => {
                test.setTimeout(120_000);
                await page.emulateMedia({ colorScheme, reducedMotion: 'reduce' });
                await page.setViewportSize({ width, height: width < 400 ? 780 : 860 });
                const shot = name => page.screenshot({ path: `${shots}/${name}-${width}-${colorScheme}.png` });
                for (const slug of GAMES) {
                    await page.goto(`/games/${slug}`);
                    if (slug === 'finish-the-quote') await shot(`${slug}-menu`);
                    await start(page, slug);
                    await shot(`${slug}-turn`);
                    if (slug === 'sermon-timeline') await page.getByRole('button', { name: 'Check the order' }).click();
                    else if (slug === 'verse-builder') await page.locator('.tiles .tile').first().click();
                    else await page.locator('#stage .choice').first().click();
                    if (slug !== 'verse-builder') await shot(`${slug}-after`);
                }
                if (colorScheme === 'light') {
                    await page.goto('/studio/games/finish-the-quote/new');
                    await shot('editor-finish-the-quote');
                    await page.goto('/studio/games/bible-journeys/new');
                    await shot('editor-bible-journeys');
                    if (width === 1280) {
                        await page.goto('/steward/game-items');
                        await shot('steward-game-items');
                    }
                }
            });
        }
    }
});

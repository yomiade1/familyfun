// Milestone 4: the game library, its shelves and the existing games.
//
// - Every seeded game opens from the Play screen and returns to it, by the
//   frame's bar and by the game's own "All games" (or age page) link.
// - Unpublishing a game removes it for everyone but stewards.
// - Classic games still work opened directly, and with no network after
//   first load, on their own and inside the frame.
// - The Play screen's search and age filter, and the frame page's
//   accessibility, phone fit and budget.
//
// Runs last, after the people project, on the same install; whatever it
// unpublishes it publishes again.
import { test, expect } from '@playwright/test';
import { games, watch } from './watch.js';
import { AXE, scrollsSideways, smallTargets, STEWARD, transfer } from './helpers.js';

test.use({ storageState: STEWARD });

const KB = 1024;
const shots = process.env.SCREENSHOTS ? 'docs/screenshots/milestone-4' : null;
const mark = () => Array.from({ length: 5 }, () => 'abcdefghijklmnopqrstuvwxyz'[Math.floor(Math.random() * 26)]).join('');

/** The age page each learning game links back to; the Bible games and Connect Four link to "All games". */
const AGE_OF_PAGE = { 'ages-3-7': 3, 'ages-8-12': 8, 'ages-12-up': 12 };

/** The Bible and Message games made for the platform (Milestone 11), listed beside the classics; games.spec.js covers them. */
const MADE = ['bible-journeys', 'finish-the-quote', 'sermon-timeline', 'verse-builder', 'where-preached', 'which-sermon'];

/** axe on the page itself, leaving the game inside the frame out (the games are unchanged, Milestone 1). */
async function axeOutsideFrame(page) {
    await page.addScriptTag({ path: AXE });
    const result = await page.evaluate(async () => window.axe.run({ exclude: [['iframe']] }, { resultTypes: ['violations'], iframes: false }));
    return result.violations
        .filter(v => v.impact === 'serious' || v.impact === 'critical')
        .map(v => `${v.id} (${v.impact}): ${v.nodes.slice(0, 3).map(n => n.target.join(' ')).join(' | ')}`);
}

/** The game's page inside the frame, once it has loaded. */
async function gameFrame(page, slug) {
    const iframe = page.locator('iframe#game');
    await expect(iframe).toHaveAttribute('src', `/classic/${slug}.html`);
    const frame = await (await iframe.elementHandle()).contentFrame();
    await frame.waitForLoadState('load');
    expect(new URL(frame.url()).pathname).toBe(`/classic/${slug}.html`);
    return frame;
}

test('every seeded game opens from the Play screen and returns to it', async ({ page, baseURL }) => {
    test.setTimeout(300_000);
    const problems = watch(page, baseURL);
    await page.goto('/play');
    await expect(page.locator('#found')).toHaveText('37 games match.');
    const family = (await page.locator('.top [data-family]').textContent()).trim();
    expect(family).not.toBe('');
    const listed = await page.locator('.lib a').evaluateAll(as => as.map(a => a.getAttribute('href').replace('/play/', '')).sort());
    expect(listed).toEqual([...games, ...MADE].sort());

    for (const slug of games) {
        // Open it from the Play screen; come back by the bar.
        await page.goto('/play');
        await page.locator(`.lib a[href="/play/${slug}"]`).click();
        await expect(page).toHaveURL(new RegExp(`/play/${slug}$`));
        // The family name, as the steward set it (the steward tests change it).
        await expect(page.locator('.frame-bar [data-family]')).toHaveText(family);
        const frame = await gameFrame(page, slug);
        await expect(frame.locator('body')).toBeVisible();
        await page.getByRole('link', { name: 'Back to all games' }).click();
        await expect(page).toHaveURL(/\/play$/);

        // Open it again; come back by the game's own link.
        await page.locator(`.lib a[href="/play/${slug}"]`).click();
        const again = await gameFrame(page, slug);
        const own = again.locator('a[href="index.html"], a[href^="ages-"]').first();
        const href = await own.getAttribute('href');
        await own.click();
        const age = AGE_OF_PAGE[href.replace('.html', '')];
        await expect(page, `${slug}: its own "${href}" link`).toHaveURL(age ? new RegExp(`/play\\?age=${age}$`) : /\/play$/);
        await expect(page.locator('iframe')).toHaveCount(0);
        if (age) await expect(page.locator(`.ages input[value="${age}"]`)).toBeChecked();
    }
    expect(problems).toEqual([]);
});

test('search and the age filter narrow the list as you type, and the address keeps them', async ({ page, baseURL }) => {
    const problems = watch(page, baseURL);
    await page.goto('/play');
    await expect(page.getByRole('button', { name: 'Show games' })).toBeHidden();

    await page.getByLabel('Search the games').fill('noah');
    await expect(page.locator('#found')).toHaveText('1 game matches.');
    await expect(page.locator('.lib li:visible')).toHaveCount(1);
    await expect(page.locator('.lib li:visible a')).toHaveAttribute('href', '/play/ark');
    await expect(page.locator('[data-shelf="learning"] .none')).toBeVisible();
    await expect(page).toHaveURL(/\/play\?q=noah$/);

    await page.getByLabel('Search the games').fill('');
    await page.locator('.ages label', { hasText: '3 or 4' }).click();
    await expect(page.locator('#found')).toHaveText('11 games match.');
    await expect(page).toHaveURL(/\/play\?age=3$/);
    // The same list as the server gives for that address.
    const shown = await page.locator('.lib li:visible a').evaluateAll(as => as.map(a => a.getAttribute('href')));
    await page.reload();
    expect(await page.locator('.lib li:visible a').evaluateAll(as => as.map(a => a.getAttribute('href')))).toEqual(shown);

    await page.locator('.ages label', { hasText: 'Any age' }).click();
    await expect(page.locator('#found')).toHaveText('37 games match.');

    // The Message shelf explained itself while it was empty (Milestone 4); from
    // Milestone 5 it holds the starter Message quizzes (packs.spec.js).
    await expect(page.locator('[data-shelf="message"] .packs > li').first()).toBeVisible();
    await expect(page.locator('[data-shelf="message"]')).not.toContainText('This shelf is being filled');
    expect(problems).toEqual([]);
});

test('the Play screen works by keyboard', async ({ page }) => {
    await page.goto('/play');
    await page.getByLabel('Search the games').focus();
    await page.keyboard.type('paper bridge');
    await expect(page.locator('#found')).toHaveText('1 game matches.');
    await page.keyboard.press('Tab');
    // The age chips are one radio group: arrows move between them.
    await expect(page.locator('.ages input[value=""]')).toBeFocused();
    await page.keyboard.press('ArrowRight');
    await expect(page.locator('.ages input[value="3"]')).toBeChecked();
    await expect(page.locator('#found')).toHaveText('No games match.');
    await page.keyboard.press('ArrowLeft');
    await expect(page.locator('#found')).toHaveText('1 game matches.');
    await page.keyboard.press('Tab');
    const link = page.locator('.lib a[href="/play/paper-bridge"]');
    await expect(link).toBeFocused();
    expect(await link.evaluate(el => getComputedStyle(el).outlineStyle)).not.toBe('none');
    await page.keyboard.press('Enter');
    await expect(page).toHaveURL(/\/play\/paper-bridge$/);
    await gameFrame(page, 'paper-bridge');

    // In the frame: the skip link, which hands focus to the game; then the
    // way back, then the game itself.
    await page.goto('/play/paper-bridge');
    const game = await gameFrame(page, 'paper-bridge');
    await page.keyboard.press('Tab');
    const skip = page.getByRole('link', { name: 'Skip to the game' });
    await expect(skip).toBeFocused();
    expect((await skip.boundingBox()).y).toBeGreaterThanOrEqual(0);
    await page.keyboard.press('Enter');
    await expect(page.locator('iframe#game')).toBeFocused();
    await page.keyboard.press('Tab');
    expect(await game.evaluate(() => document.activeElement && document.activeElement !== document.body)).toBe(true);

    await page.goto('/play/paper-bridge');
    await gameFrame(page, 'paper-bridge');
    await page.keyboard.press('Tab');
    await page.keyboard.press('Tab');
    const back = page.getByRole('link', { name: 'Back to all games' });
    await expect(back).toBeFocused();
    expect(await back.evaluate(el => getComputedStyle(el).outlineStyle)).not.toBe('none');
    await page.keyboard.press('Enter');
    await expect(page).toHaveURL(/\/play$/);
});

test('classic games still work opened directly, and with no network after first load', async ({ browser, baseURL }) => {
    test.setTimeout(300_000);
    // Signed out, as anyone opening a game page straight from its address.
    const context = await browser.newContext({ baseURL, storageState: undefined });
    for (const slug of games) {
        const page = await context.newPage();
        const errors = [];
        page.on('pageerror', err => errors.push(`${slug}: ${err.message}`));
        // Offline, the browser cannot fetch a font weight the page had not
        // used yet; the game carries on in the system font. Nothing else may fail.
        page.on('requestfailed', req => { if (!/\/classic\/assets\/fonts\/[\w-]+\.ttf$/.test(new URL(req.url()).pathname)) errors.push(`${slug}: failed: ${req.url()}`); });
        page.on('console', msg => { if (msg.type() === 'error' && !/ERR_INTERNET_DISCONNECTED/.test(msg.text())) errors.push(`${slug}: console: ${msg.text()}`); });
        const response = await page.goto(`/classic/${slug}.html`, { waitUntil: 'load' });
        expect(response.status()).toBe(200);
        await context.setOffline(true);
        // Play a little: press the first few buttons that can be pressed.
        const buttons = page.locator('button:visible:enabled');
        const count = Math.min(await buttons.count(), 3);
        for (let i = 0; i < count; i++) {
            await buttons.nth(i).click({ timeout: 2000, trial: false }).catch(() => {});
            await page.waitForTimeout(150);
        }
        await expect(page.locator('body')).toBeVisible();
        expect(errors).toEqual([]);
        await context.setOffline(false);
        await page.close();
    }
    await context.close();
});

test('a game in the frame keeps working with no network after it has loaded', async ({ page, context, baseURL }) => {
    const problems = watch(page, baseURL);
    await page.goto('/play/ark');
    const frame = await gameFrame(page, 'ark');
    await context.setOffline(true);
    const start = frame.locator('button:visible:enabled').first();
    await start.click();
    await page.waitForTimeout(300);
    await expect(frame.locator('body')).toBeVisible();
    await context.setOffline(false);
    expect(problems).toEqual([]);
});

test('unpublishing a game removes it for everyone but stewards', async ({ browser, baseURL }) => {
    test.setTimeout(120_000);
    const name = `Libby ${mark()}`;

    // A steward adds an adult; the adult opens their link and signs in.
    const steward = await browser.newContext({ baseURL, storageState: STEWARD });
    const admin = await steward.newPage();
    await admin.goto('/steward/people/create');
    await admin.getByRole('textbox', { name: /^Name/ }).fill(name);
    await admin.getByLabel('Role').selectOption({ label: 'Adult' });
    await admin.getByRole('button', { name: 'Create', exact: true }).click();
    await expect(admin).toHaveURL(/\/steward\/people\/\d+\/edit$/);
    await admin.getByRole('button', { name: 'Personal link' }).click();
    await admin.getByRole('button', { name: 'Make the link' }).click();
    const link = await admin.getByRole('textbox', { name: 'Personal link' }).inputValue();
    const grownUp = await browser.newContext({ baseURL });
    const adult = await grownUp.newPage();
    await adult.goto(link);
    await adult.getByLabel('Choose a PIN').fill('97531');
    await adult.getByLabel('Type the PIN again').fill('97531');
    await adult.getByRole('button', { name: 'Come in' }).click();
    await expect(adult).toHaveURL(/\/home$/);
    await adult.goto('/play');
    await expect(adult.locator('.lib a[href="/play/spymaster"]')).toHaveCount(1);

    // The steward unpublishes Spymaster.
    await admin.goto('/steward/games');
    await admin.getByRole('searchbox').first().fill('Spymaster');
    const row = admin.getByRole('row', { name: /Spymaster/ });
    await expect(row).toHaveCount(1);
    await row.getByRole('button', { name: 'Unpublish' }).click();
    await expect(admin.getByText('Spymaster is hidden from the family.')).toBeVisible();

    try {
        // Gone for the adult, from the list and from its own address.
        await adult.goto('/play');
        await expect(adult.locator('#found')).toHaveText('36 games match.');
        await expect(adult.locator('.lib a[href="/play/spymaster"]')).toHaveCount(0);
        expect((await adult.goto('/play/spymaster')).status()).toBe(404);

        // Still there for the steward, marked.
        await admin.goto('/play');
        const card = admin.locator('.lib a[href="/play/spymaster"]');
        await expect(card).toContainText('Hidden from the family');
        await card.click();
        await gameFrame(admin, 'spymaster');
    } finally {
        // Publish it again for the other tests.
        await admin.goto('/steward/games');
        await admin.getByRole('searchbox').first().fill('Spymaster');
        await admin.getByRole('row', { name: /Spymaster/ }).getByRole('button', { name: 'Publish' }).click();
        await expect(admin.getByText('Spymaster is published.')).toBeVisible();
    }
    await adult.goto('/play');
    await expect(adult.locator('.lib a[href="/play/spymaster"]')).toHaveCount(1);
    await steward.close();
    await grownUp.close();
});

test('a steward changes a game\'s shelf, description and minimum age', async ({ page }) => {
    await page.goto('/steward/games');
    await page.getByRole('searchbox').first().fill('Mock Trial');
    await page.getByRole('row', { name: /Mock Trial/ }).getByRole('link', { name: 'Edit' }).click();
    await expect(page.getByLabel('Game')).toHaveValue('Mock Trial');
    await expect(page.getByLabel('Game')).toBeDisabled();
    const before = await page.getByLabel('Description').inputValue();
    try {
        await page.getByLabel('Shelf').selectOption({ label: 'The Bible' });
        await page.getByLabel('Description').fill('A trial, with a judge and a family jury.');
        await page.getByLabel('Minimum age').fill('10');
        await page.getByRole('button', { name: 'Save changes' }).click();
        await expect(page).toHaveURL(/\/steward\/games$/);

        await page.goto('/play');
        const card = page.locator('[data-shelf="bible"] .lib a[href="/play/mock-trial"]');
        await expect(card).toContainText('A trial, with a judge and a family jury.');
        await expect(card).toContainText('Ages 10 and up');
    } finally {
        await page.goto('/steward/games');
        await page.getByRole('searchbox').first().fill('Mock Trial');
        await page.getByRole('row', { name: /Mock Trial/ }).getByRole('link', { name: 'Edit' }).click();
        await page.getByLabel('Shelf').selectOption({ label: 'Learning' });
        await page.getByLabel('Description').fill(before);
        await page.getByLabel('Minimum age').fill('12');
        await page.getByRole('button', { name: 'Save changes' }).click();
        await expect(page).toHaveURL(/\/steward\/games$/);
    }
});

for (const colorScheme of ['light', 'dark']) {
    for (const width of [360, 1280]) {
        test(`the frame page passes axe, fits and has 44px targets at ${width}px, ${colorScheme}`, async ({ page }) => {
            await page.emulateMedia({ colorScheme });
            await page.setViewportSize({ width, height: 900 });
            await page.goto('/play/ark');
            await gameFrame(page, 'ark');
            expect(await axeOutsideFrame(page)).toEqual([]);
            expect(await smallTargets(page)).toEqual([]);
            // The game fills the space under the bar.
            const bar = await page.locator('.frame-bar').boundingBox();
            const game = await page.locator('iframe#game').boundingBox();
            expect(game.y).toBeCloseTo(bar.y + bar.height, 0);
            expect(game.y + game.height).toBeCloseTo(900, 0);
            expect(game.width).toBeCloseTo(width, 0);
        });
    }
}

test('the frame page fits 320px with no sideways scrolling', async ({ page }) => {
    await page.setViewportSize({ width: 320, height: 640 });
    await page.goto('/play/scramble');
    await gameFrame(page, 'scramble');
    expect(await scrollsSideways(page)).toBe(false);
});

test('the frame respects data saver and reduced motion like every platform page', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto('/play/ark');
    const duration = await page.locator('.frame-bar .btn').evaluate(el => getComputedStyle(el).transitionDuration);
    expect(parseFloat(duration)).toBeLessThan(0.001);
});

test('budget: opening a game from Play costs under 60 KB besides the game page itself', async ({ page }) => {
    await page.goto('/play');
    const opened = await transfer(page, async () => {
        await page.locator('.lib a[href="/play/ark"]').click();
        await gameFrame(page, 'ark');
    });
    const own = opened.files.filter(f => !/\/classic\//.test(f)).reduce((n, f) => n + parseInt(f, 10), 0);
    console.log(`open /play/ark: ${(opened.bytes / KB).toFixed(1)} KB in all, ${(own / KB).toFixed(1)} KB for the platform's frame\n  ${opened.files.join('\n  ')}`);
    expect(own).toBeLessThan(60 * KB);
    const back = await transfer(page, () => page.getByRole('link', { name: 'Back to all games' }).click());
    console.log(`then /play: ${(back.bytes / KB).toFixed(1)} KB`);
    expect(back.bytes).toBeLessThan(60 * KB);
});

test.describe('screenshots', () => {
    test.skip(!shots, 'only when SCREENSHOTS is set');
    test.use({ deviceScaleFactor: 2 });
    for (const colorScheme of ['light', 'dark']) {
        for (const width of [360, 1280]) {
            test(`Play and a game at ${width}px, ${colorScheme}`, async ({ page }) => {
                await page.emulateMedia({ colorScheme, reducedMotion: 'reduce' });
                await page.setViewportSize({ width, height: width < 400 ? 780 : 860 });
                await page.goto('/play');
                await page.waitForTimeout(300);
                await page.screenshot({ path: `${shots}/play-${width}-${colorScheme}.png` });
                await page.screenshot({ path: `${shots}/play-full-${width}-${colorScheme}.png`, fullPage: true });
                await page.goto('/play?age=3');
                await page.waitForTimeout(200);
                await page.screenshot({ path: `${shots}/play-age-3-${width}-${colorScheme}.png` });
                await page.goto('/play/ark');
                await gameFrame(page, 'ark');
                await page.waitForTimeout(300);
                await page.screenshot({ path: `${shots}/frame-${width}-${colorScheme}.png` });
            });
        }
    }
    test('the steward games screen', async ({ page }) => {
        await page.setViewportSize({ width: 1280, height: 900 });
        await page.goto('/steward/games');
        await page.waitForTimeout(300);
        await page.screenshot({ path: `${shots}/steward-games-1280-light.png` });
        await page.getByRole('row', { name: /Connect Four/ }).first().getByRole('link', { name: 'Edit' }).click();
        await page.waitForTimeout(300);
        await page.screenshot({ path: `${shots}/steward-game-edit-1280-light.png` });
    });
});

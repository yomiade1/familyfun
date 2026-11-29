// Milestone 10: Discover, the family encyclopedia.
//
// - Journey: an adult writes a Learning article with a quiz in the Studio; it
//   appears in Discover; a child reads it and plays the quiz.
// - Article pages meet the budgets, with the picture lazy-loaded, and absent
//   under data saver until tapped.
// - Read aloud, the timeline and the atlas, by keyboard.
// - The new screens: accessibility (light and dark), 44px targets, no
//   sideways scrolling at 320px.
//
// Runs last, after the village project, on the same install. Names carry a
// mark unique to the run.
import { test, expect } from '@playwright/test';
import { watch } from './watch.js';
import { axe, scrollsSideways, smallTargets, STEWARD, transfer } from './helpers.js';

const KB = 1024;
const shots = process.env.SCREENSHOTS ? 'docs/screenshots/milestone-10' : null;
const ADULT_PIN = '24680';
const mark = () => Array.from({ length: 5 }, () => 'abcdefghijklmnopqrstuvwxyz'[Math.floor(Math.random() * 26)]).join('');

/** A steward adds an adult and makes their personal link; the adult opens it and chooses a PIN. Returns their signed-in state. */
async function newAdult(browser, baseURL, name) {
    const steward = await browser.newContext({ baseURL, storageState: STEWARD });
    const page = await steward.newPage();
    await page.goto('/steward/people/create');
    await page.getByRole('textbox', { name: /^Name/ }).fill(name);
    await page.getByLabel('Picture').selectOption({ label: '🦉  Owl' });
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

/** A small PNG, made in the browser, as a file to upload. */
async function picture(page) {
    const data = await page.evaluate(() => {
        const c = document.createElement('canvas'); c.width = 1600; c.height = 1000;
        const x = c.getContext('2d');
        const g = x.createLinearGradient(0, 0, 1600, 1000); g.addColorStop(0, '#2261c9'); g.addColorStop(1, '#f4b21f');
        x.fillStyle = g; x.fillRect(0, 0, 1600, 1000);
        for (let i = 0; i < 400; i++) { x.fillStyle = `hsl(${i * 37 % 360} 70% 50%)`; x.fillRect((i * 97) % 1600, (i * 61) % 1000, 40, 40); }
        return c.toDataURL('image/png').split(',')[1];
    });
    return { name: 'river.png', mimeType: 'image/png', buffer: Buffer.from(data, 'base64') };
}

test.describe('the Discover journey', () => {
    test.describe.configure({ mode: 'serial' });
    const run = mark();
    const title = `The Niger River ${run}`;
    const quiz = `Niger quiz ${run}`;
    let writer, articleUrl;

    test.beforeAll(async ({ browser, baseURL }) => {
        test.setTimeout(120_000);
        writer = await newAdult(browser, baseURL, `Writer ${run}`);
    });

    test('an adult writes a Learning article with a quiz; it appears in Discover', async ({ browser, baseURL }) => {
        test.setTimeout(90_000);
        const w = await browser.newContext({ baseURL, storageState: writer });
        const page = await w.newPage();
        const problems = watch(page, baseURL);

        // First the quiz, in the Studio as in Milestone 5.
        await page.goto('/studio');
        await page.getByRole('button', { name: 'Make a new quiz' }).click();
        await page.getByLabel('Quiz name').fill(quiz);
        await page.getByLabel('Shelf').selectOption('learning');
        const q1 = page.locator('[data-q]').first();
        await q1.getByRole('textbox', { name: 'Question 1' }).fill('Into which gulf does the Niger flow?');
        await q1.getByRole('textbox', { name: 'Answer 1' }).fill('The Gulf of Aden');
        await q1.getByRole('textbox', { name: 'Answer 2' }).fill('The Gulf of Guinea');
        await q1.getByRole('radio', { name: 'Answer 2 is correct' }).check();
        await page.locator('#save').click();
        await expect(page).toHaveURL(/\/studio$/);

        // Then the article, from the Studio.
        await page.getByRole('button', { name: 'Write an article' }).click();
        await expect(page).toHaveURL(/\/studio\/articles\/\d+$/);
        await page.getByLabel('Title', { exact: true }).fill(title);
        await expect(page.getByLabel('Shelf')).toHaveValue('learning');
        await page.getByLabel('Topic').selectOption({ label: 'Geography' });
        await page.getByLabel('One line about it').fill('West Africa’s great river.');
        const body = page.getByLabel('The article', { exact: true });
        await body.fill('The Niger is the main river of West Africa.\n\nIt flows into the Gulf of Guinea.\n\nIts course');
        // The formatting buttons add the simple marks.
        await body.press('End');
        await page.getByRole('button', { name: 'Heading' }).click();
        await expect(body).toHaveValue(/\n## Its course$/);
        await body.press('End');
        await body.pressSequentially('\nIt bends in a great arc.');
        await page.getByLabel('Its quiz').selectOption(await page.locator('#pack option', { hasText: quiz }).getAttribute('value'));
        // A city fills in the place.
        await page.getByLabel('Fill in a city').selectOption({ label: 'Lagos, Nigeria' });
        await expect(page.getByLabel('Place name')).toHaveValue('Lagos');
        await page.getByLabel('Year', { exact: true }).fill('1830');
        await page.getByLabel('A picture (optional)', { exact: true }).setInputFiles(await picture(page));
        await page.getByLabel('Describe the picture').fill('Blue water and yellow sand');
        await expect(page.locator('#autosave')).toHaveText('Draft saved.', { timeout: 10_000 });
        await page.locator('#save').click();
        await expect(page).toHaveURL(/\/discover\/\d+$/);
        articleUrl = new URL(page.url()).pathname;
        await expect(page.locator('#toasts')).toContainText(`“${title}” is in Discover for the family.`);
        await expect(page.getByRole('heading', { level: 1 })).toHaveText(title);
        await expect(page.locator('.art-text h2')).toHaveText('Its course');
        await expect(page.locator('.art-pic img')).toBeVisible();
        expect(await page.locator('.art-pic img').evaluate(img => img.naturalWidth)).toBeLessThanOrEqual(800);

        // It is in Discover for the family, found by search.
        await page.getByRole('navigation', { name: 'Main' }).getByRole('link', { name: 'Discover' }).click();
        await page.getByLabel('Search the articles').fill(run);
        await page.getByRole('button', { name: 'Search' }).click();
        await expect(page.locator('.found')).toHaveText('1 article matches.');
        await expect(page.locator('.arts a')).toHaveText(new RegExp(title));
        expect(problems).toEqual([]);
        await w.close();
    });

    test('a child reads it and plays the quiz', async ({ browser, baseURL }) => {
        const w = await browser.newContext({ baseURL, storageState: writer });
        const page = await w.newPage();
        const problems = watch(page, baseURL);
        const child = `Ada ${run}`;
        await page.goto('/children/new');
        await page.getByLabel('Their name').fill(child);
        await page.getByRole('button', { name: 'Save', exact: true }).click();
        await expect(page).toHaveURL(/\/children$/);
        await page.goto('/who');
        await page.getByRole('button', { name: new RegExp(child) }).click();
        await expect(page).toHaveURL(/\/home$/);

        await page.getByRole('navigation', { name: 'Main' }).getByRole('link', { name: 'Discover' }).click();
        await page.getByRole('link', { name: new RegExp(title) }).click();
        await expect(page).toHaveURL(new RegExp(`${articleUrl}$`));
        await expect(page.locator('.art-text')).toContainText('It flows into the Gulf of Guinea.');
        // A child reads, but neither edits nor flags.
        await expect(page.getByRole('link', { name: 'Edit in the Studio' })).toHaveCount(0);
        await expect(page.getByText('Flag this article')).toHaveCount(0);

        await page.getByRole('link', { name: 'Play the quiz' }).first().click();
        await expect(page.getByText('Question 1 of 1')).toBeVisible();
        await page.getByRole('button', { name: /The Gulf of Guinea/ }).click();
        await expect(page.getByText('Correct!')).toBeVisible();
        await page.getByRole('link', { name: 'See your score' }).click();
        await expect(page.getByText('You got 1 out of 1.')).toBeVisible();
        expect(problems).toEqual([]);
        await w.close();
    });

    test('under data saver the picture waits until it is tapped', async ({ browser, baseURL }) => {
        const w = await browser.newContext({ baseURL, storageState: writer });
        await w.addInitScript(() => localStorage.setItem('ff.lite', '1'));
        const page = await w.newPage();
        const asked = [];
        page.on('request', r => { if (r.url().includes('/picture')) asked.push(r.url()); });
        await page.goto(articleUrl);
        await page.waitForLoadState('networkidle');
        expect(asked).toEqual([]);
        await expect(page.locator('.art-pic img')).toBeHidden();
        await page.getByRole('button', { name: 'Show the picture' }).click();
        await expect(page.locator('.art-pic img')).toBeVisible();
        await expect.poll(() => asked.length).toBe(1);
        await w.close();
    });

    test('budget: an article page with its picture is under 60 KB on a later navigation', async ({ browser, baseURL }) => {
        const w = await browser.newContext({ baseURL, storageState: writer });
        const page = await w.newPage();
        const problems = watch(page, baseURL);
        await page.goto('/home');
        await page.waitForLoadState('networkidle');
        const discover = await transfer(page, () => page.getByRole('navigation', { name: 'Main' }).getByRole('link', { name: 'Discover' }).click());
        const article = await transfer(page, () => page.goto(articleUrl));
        const timeline = await transfer(page, () => page.goto('/discover/timeline'));
        const atlas = await transfer(page, () => page.goto('/discover/atlas'));
        const nile = await transfer(page, () => page.goto('/discover?q=nile').then(() => page.locator('.arts a').first().click()));
        for (const [name, t] of Object.entries({ discover, article, timeline, atlas, nile })) {
            console.log(`${name}: ${(t.bytes / KB).toFixed(1)} KB\n  ${t.files.join('\n  ')}`);
            expect(t.bytes, name).toBeLessThan(60 * KB);
        }
        expect(article.files.some(f => f.includes('/picture'))).toBe(true);
        expect(problems).toEqual([]);
        await w.close();
    });
});

test.describe('reading', () => {
    test.use({ storageState: STEWARD });

    test('read aloud speaks the article with the browser’s own voice, and stops', async ({ page }) => {
        await page.addInitScript(() => {
            window.__spoken = [];
            window.speechSynthesis.speak = u => { window.__spoken.push(u.text); };
            window.speechSynthesis.cancel = () => {};
        });
        await page.goto('/discover?q=nile');
        await page.locator('.arts a').first().click();
        const btn = page.getByRole('button', { name: 'Read aloud' });
        await btn.focus();
        await page.keyboard.press('Enter');
        await expect(page.getByRole('button', { name: 'Stop reading' })).toHaveAttribute('aria-pressed', 'true');
        const spoken = await page.evaluate(() => window.__spoken);
        expect(spoken[0]).toBe('The River Nile');
        expect(spoken).toContain('Flowing north');
        await page.keyboard.press('Enter');
        await expect(page.getByRole('button', { name: 'Read aloud' })).toHaveAttribute('aria-pressed', 'false');
    });

    test('the timeline and the atlas work by keyboard, and the globe stands still under reduced motion', async ({ page }) => {
        await page.emulateMedia({ reducedMotion: 'reduce' });
        await page.goto('/discover');
        await page.getByRole('link', { name: 'Timeline', exact: true }).focus();
        await page.keyboard.press('Enter');
        await expect(page).toHaveURL(/\/discover\/timeline$/);
        await expect(page.locator('.tl-item').first()).toContainText('about 2560 BC');
        await page.getByRole('link', { name: 'The Bible', exact: true }).click();
        await expect(page.getByRole('heading', { level: 1 })).toHaveText('Bible timeline');
        await expect(page.getByRole('heading', { name: 'In the order of the Bible' })).toBeVisible();

        await page.goto('/discover/atlas');
        await expect(page.locator('#atlas-globe')).toHaveAttribute('aria-label', /Mount Everest/);
        await expect.poll(() => page.evaluate(() => window.FF && window.FF.globe && window.FF.globe.animating())).toBe(false);
        const everest = page.getByRole('link', { name: /Mount Everest/ });
        await everest.focus();
        await page.keyboard.press('Enter');
        await expect(page.getByRole('heading', { level: 1 })).toHaveText('Mount Everest');
    });
});

test.describe('quality', () => {
    test.use({ storageState: STEWARD });
    const pages = async page => {
        await page.goto('/discover?q=nile');
        const nile = await page.locator('.arts a').first().getAttribute('href');
        await page.goto('/discover?q=experiences');
        const message = await page.locator('.arts a').first().getAttribute('href');
        return ['/discover', '/discover?shelf=learning&topic=history', '/discover/timeline', '/discover/atlas', nile, message, '/studio'];
    };

    for (const colorScheme of ['light', 'dark']) {
        for (const width of [360, 1280]) {
            test(`no serious accessibility findings and 44px targets at ${width}px, ${colorScheme}`, async ({ page, baseURL }) => {
                test.setTimeout(90_000);
                const problems = watch(page, baseURL);
                await page.emulateMedia({ colorScheme });
                await page.setViewportSize({ width, height: 900 });
                for (const path of await pages(page)) {
                    await page.goto(path);
                    expect(await axe(page), `axe on ${path}`).toEqual([]);
                    expect(await smallTargets(page), `touch targets on ${path}`).toEqual([]);
                }
                // The editor, with the Message shelf's quote picker showing.
                await page.goto('/studio');
                await page.getByRole('button', { name: 'Write an article' }).click();
                await page.getByLabel('Shelf').selectOption('message');
                expect(await axe(page), 'axe on the editor').toEqual([]);
                expect(await smallTargets(page), 'touch targets on the editor').toEqual([]);
                await page.getByLabel('Shelf').selectOption('bible');
                expect(await axe(page), 'axe on the editor, Bible').toEqual([]);
                expect(problems).toEqual([]);
            });
        }
    }

    test('nothing scrolls sideways at 320px', async ({ page }) => {
        await page.setViewportSize({ width: 320, height: 640 });
        for (const path of await pages(page)) {
            await page.goto(path);
            expect(await scrollsSideways(page), path).toBe(false);
        }
        await page.goto('/studio');
        await page.getByRole('button', { name: 'Write an article' }).click();
        await page.getByLabel('Shelf').selectOption('message');
        expect(await scrollsSideways(page), 'editor').toBe(false);
    });
});

test.describe('screenshots', () => {
    test.skip(!shots, 'only when SCREENSHOTS is set');
    test.use({ deviceScaleFactor: 2, storageState: STEWARD });
    for (const colorScheme of ['light', 'dark']) {
        for (const width of [360, 1280]) {
            test(`the new screens at ${width}px, ${colorScheme}`, async ({ page }) => {
                test.setTimeout(90_000);
                await page.emulateMedia({ colorScheme, reducedMotion: 'reduce' });
                await page.setViewportSize({ width, height: width < 400 ? 780 : 860 });
                const shot = (name, full = false) => page.screenshot({ path: `${shots}/${name}-${width}-${colorScheme}.png`, fullPage: full });
                await page.goto('/discover');
                await shot('discover');
                await page.goto('/discover?shelf=learning&topic=history');
                await shot('discover-topic');
                await page.goto('/discover?q=nile');
                await page.locator('.arts a').first().click();
                await shot('article-learning');
                await page.goto('/discover?q=experiences');
                await page.locator('.arts a').first().click();
                await page.locator('.art-facts').scrollIntoViewIfNeeded();
                await shot('article-message');
                await page.goto('/discover?shelf=bible');
                await page.locator('.arts a').first().click();
                await shot('article-bible');
                await page.goto('/discover/timeline');
                await shot('timeline');
                await page.goto('/discover/atlas');
                await page.waitForTimeout(300);
                await shot('atlas');
                await page.goto('/studio');
                await page.getByRole('button', { name: 'Write an article' }).click();
                await page.getByLabel('Title', { exact: true }).fill('The Great Wall of China');
                await shot('editor');
                await page.getByLabel('Shelf').selectOption('message');
                await page.locator('#passages').scrollIntoViewIfNeeded();
                await shot('editor-message');
                if (width === 1280 && colorScheme === 'light') {
                    await page.goto('/steward/articles');
                    await page.waitForTimeout(300);
                    await shot('steward-articles');
                }
            });
        }
    }
});

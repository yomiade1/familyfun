// Milestone 5: quiz packs, references, review and the Studio.
//
// - Journey: an adult writes a Bible pack in the Studio; another adult can
//   practise it at once and it is on the steward's review list; with the
//   approval setting on, the next one stays hidden until a steward approves.
// - Journey: an adult flags a starter Message question; it disappears for the
//   family; the steward restores it and it returns.
// - The sermon picker searches the catalogue; practice works by keyboard.
// - The new screens: accessibility (light and dark), phone fit, 44px targets,
//   and the budgets.
//
// Runs last, after the library project, on the same install. Names carry a
// mark unique to the run; the approval setting is turned off again.
import { test, expect } from '@playwright/test';
import { watch } from './watch.js';
import { axe, scrollsSideways, smallTargets, STEWARD, transfer } from './helpers.js';

const KB = 1024;
const shots = process.env.SCREENSHOTS ? 'docs/screenshots/milestone-5' : null;
const scale = shots ? 2 : 1;
const ADULT_PIN = '24680';
const mark = () => Array.from({ length: 5 }, () => 'abcdefghijklmnopqrstuvwxyz'[Math.floor(Math.random() * 26)]).join('');

/** A steward adds an adult and makes their personal link; the adult opens it and chooses a PIN. Returns their signed-in state. */
async function newAdult(browser, baseURL, name) {
    const steward = await browser.newContext({ baseURL, storageState: STEWARD });
    const page = await steward.newPage();
    await page.goto('/steward/people/create');
    await page.getByRole('textbox', { name: /^Name/ }).fill(name);
    await page.getByLabel('Picture').selectOption({ label: '🦁  Lion' });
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

/** Writes a one-question Bible quiz in the Studio, with the page script; returns its id. */
async function writeBiblePack(page, title) {
    await page.goto('/studio');
    await page.getByRole('button', { name: 'Make a new quiz' }).click();
    await expect(page).toHaveURL(/\/studio\/\d+$/);
    const id = page.url().match(/(\d+)$/)[1];
    await page.getByLabel('Quiz name').fill(title);
    await page.getByLabel('Shelf').selectOption('bible');
    const q1 = page.locator('[data-q]').first();
    await q1.getByRole('textbox', { name: 'Question 1' }).fill('What did God set in the cloud?');
    await q1.getByRole('textbox', { name: 'Answer 1' }).fill('A star');
    await q1.getByRole('textbox', { name: 'Answer 2' }).fill('A bow');
    await q1.getByRole('radio', { name: 'Answer 2 is correct' }).check();
    await q1.getByLabel('Book').selectOption('Genesis');
    await q1.getByLabel('Chapter').fill('9');
    await q1.getByLabel('Verse', { exact: true }).fill('13');
    // The draft is kept as you type.
    await expect(page.locator('#autosave')).toHaveText('Draft saved.', { timeout: 10_000 });
    // A second question, added and filled by the page script.
    await page.getByRole('button', { name: 'Add a question' }).click();
    const q2 = page.locator('[data-q]').nth(1);
    await expect(q2.getByRole('textbox', { name: 'Question 2' })).toBeFocused();
    await q2.getByRole('textbox', { name: 'Question 2' }).fill('Who built the ark?');
    await q2.getByRole('textbox', { name: 'Answer 1' }).fill('Noah');
    await q2.getByRole('textbox', { name: 'Answer 2' }).fill('Moses');
    await q2.getByLabel('Book').selectOption('Genesis');
    await q2.getByLabel('Chapter').fill('6');
    await q2.getByLabel('Verse', { exact: true }).fill('14');
    await q2.getByLabel('To verse (optional)').fill('16');
    await page.locator('#save').click();
    await expect(page).toHaveURL(/\/studio$/);
    return id;
}

/** The steward's review list, searched for one quiz. */
async function reviewRow(page, title) {
    await page.goto('/steward/packs');
    await page.getByRole('searchbox').first().fill(title);
    const row = page.getByRole('row', { name: new RegExp(title) });
    await expect(row).toHaveCount(1);
    return row;
}

test.describe('the Studio journey', () => {
    test.describe.configure({ mode: 'serial' });
    const run = mark();
    let writer, reader;

    test.beforeAll(async ({ browser, baseURL }) => {
        test.setTimeout(120_000);
        writer = await newAdult(browser, baseURL, `Writer ${run}`);
        reader = await newAdult(browser, baseURL, `Reader ${run}`);
    });

    test('an adult writes a Bible pack; others practise it at once; it is on the review list', async ({ browser, baseURL }) => {
        const title = `Noah ${run}`;
        const w = await browser.newContext({ baseURL, storageState: writer });
        const page = await w.newPage();
        const problems = watch(page, baseURL);
        const id = await writeBiblePack(page, title);
        await expect(page.locator('#toasts')).toContainText(`“${title}” is live for the family.`);
        await expect(page.locator(`[data-pack="${id}"]`)).toContainText('Live');
        expect(problems).toEqual([]);
        await w.close();

        const r = await browser.newContext({ baseURL, storageState: reader });
        const other = await r.newPage();
        await other.goto('/play');
        await other.locator(`.packs a[href="/packs/${id}"]`).click();
        await other.getByRole('link', { name: 'Practise alone' }).click();
        await expect(other.locator('#qtext')).toHaveText('What did God set in the cloud?');
        await other.getByRole('button', { name: /Diamond: A bow/ }).click();
        await expect(other.locator('.result')).toHaveText('Correct!');
        await expect(other.locator('.reference')).toContainText('Genesis 9:13');
        await other.getByRole('link', { name: 'Next question' }).click();
        await other.getByRole('button', { name: /Diamond: Moses/ }).click();
        await expect(other.locator('.result')).toHaveText('Not this time. The answer was Noah.');
        await expect(other.locator('.reference')).toContainText('Genesis 6:14-16');
        await other.getByRole('link', { name: 'See your score' }).click();
        await expect(other.locator('.qtext')).toHaveText('You got 1 out of 2.');
        await r.close();

        const s = await browser.newContext({ baseURL, storageState: STEWARD });
        const steward = await s.newPage();
        const row = await reviewRow(steward, title);
        await expect(row).toContainText('Not yet reviewed');
        await s.close();
    });

    test('with the approval setting on, a Bible pack stays hidden until a steward approves it', async ({ browser, baseURL }) => {
        const s = await browser.newContext({ baseURL, storageState: STEWARD });
        const steward = await s.newPage();
        const setApproval = async on => {
            await steward.goto('/steward/settings');
            const toggle = steward.getByRole('switch', { name: 'Bible and Message quizzes wait for a steward' });
            if ((await toggle.getAttribute('aria-checked')) !== String(on)) await toggle.click();
            await steward.getByRole('button', { name: 'Save settings' }).click();
            await expect(steward.getByText('Settings saved.')).toBeVisible();
        };
        await setApproval(true);
        try {
            const title = `Waiting ${run}`;
            const w = await browser.newContext({ baseURL, storageState: writer });
            const page = await w.newPage();
            const id = await writeBiblePack(page, title);
            await expect(page.locator('#toasts')).toContainText(`“${title}” is saved and waiting for approval.`);
            await w.close();

            const r = await browser.newContext({ baseURL, storageState: reader });
            const other = await r.newPage();
            await other.goto('/play');
            await expect(other.locator(`a[href="/packs/${id}"]`)).toHaveCount(0);
            expect((await other.goto(`/packs/${id}`)).status()).toBe(404);

            const row = await reviewRow(steward, title);
            await expect(row).toContainText('Waiting for approval');
            await row.getByRole('button', { name: 'Approve' }).click();
            await expect(steward.getByText(`“${title}” is live for the family.`)).toBeVisible();

            expect((await other.goto(`/packs/${id}`)).status()).toBe(200);
            await other.goto('/play');
            await expect(other.locator(`a[href="/packs/${id}"]`)).toHaveCount(1);
            await r.close();
        } finally {
            await setApproval(false);
            await s.close();
        }
    });

    test('an adult flags a starter Message question; it disappears for the family; the steward restores it', async ({ browser, baseURL }) => {
        const r = await browser.newContext({ baseURL, storageState: reader });
        const page = await r.newPage();
        await page.goto('/play');
        await page.locator('[data-shelf="message"] .packs a', { hasText: 'Going to Africa' }).click();
        const packUrl = page.url();
        await page.getByRole('link', { name: 'Practise alone' }).click();
        const question = (await page.locator('#qtext').textContent()).trim();
        // The quote can be read first, and is shown with the answer.
        await page.getByText('Read the quote first').click();
        await expect(page.locator('.read-first .sermon-quote')).toBeVisible();
        await page.locator('.answers button').first().click();
        await expect(page.locator('.reference')).toContainText('South Africa Testimony');
        await expect(page.locator('.reference')).toContainText('54-0902');
        await expect(page.locator('.reference')).toContainText('paragraph 37');
        await page.getByText('Flag this question').click();
        await page.getByLabel('What looks wrong?').fill(`Checking ${run}`);
        await page.getByRole('button', { name: 'Flag it' }).click();
        await expect(page.locator('#toasts')).toContainText('hidden from the family until a steward has looked');
        await r.close();

        // Gone for the rest of the family.
        const w = await browser.newContext({ baseURL, storageState: writer });
        const other = await w.newPage();
        await other.goto(packUrl);
        await other.getByRole('link', { name: 'Practise alone' }).click();
        await expect(other.locator('#qtext')).not.toHaveText(question);

        // The steward sees the count on Home, and restores it.
        const s = await browser.newContext({ baseURL, storageState: STEWARD });
        const steward = await s.newPage();
        await steward.goto('/home');
        await expect(steward.locator('#review')).toContainText('hidden from the family');
        const row = await reviewRow(steward, 'Going to Africa');
        await row.getByRole('link', { name: 'View', exact: true }).click();
        const qrow = steward.getByRole('row', { name: new RegExp(question.replace(/[?.()]/g, '.')) });
        await expect(qrow).toContainText('Flagged');
        await expect(qrow).toContainText(`Checking ${run}`);
        await qrow.getByRole('button', { name: 'Restore' }).click();
        await expect(qrow).toContainText('Reviewed');
        await s.close();

        await other.goto(packUrl);
        await other.getByRole('link', { name: 'Practise alone' }).click();
        await expect(other.locator('#qtext')).toHaveText(question);
        await w.close();
    });

    test('the sermon picker finds a sermon by title, year or code', async ({ browser, baseURL }) => {
        const w = await browser.newContext({ baseURL, storageState: writer });
        const page = await w.newPage();
        const problems = watch(page, baseURL);
        await page.goto('/studio');
        await page.getByRole('button', { name: 'Make a new quiz' }).click();
        await page.getByLabel('Shelf').selectOption('message');
        const q = page.locator('[data-q]').first();
        await expect(q.getByLabel('Book')).toBeHidden();
        await q.getByLabel('Find a sermon by title, year or code').fill('1947 faith substance');
        await q.getByRole('button', { name: /47-0412 · Faith Is the Substance/ }).click();
        await expect(q.getByLabel('Sermon code')).toHaveValue('47-0412');
        await expect(q.getByLabel('Paragraph number')).toBeFocused();
        await expect(q.locator('[data-chosen]')).toContainText('Oakland, CA');
        // The full text is not installed here, so no quote can be attached.
        await expect(q).toContainText('The full sermon text is not installed');
        // A Message question cannot be saved without its paragraph.
        await q.getByRole('textbox', { name: 'Question 1' }).fill('Where was it preached?');
        await q.getByRole('textbox', { name: 'Answer 1' }).fill('Oakland');
        await q.getByRole('textbox', { name: 'Answer 2' }).fill('Phoenix');
        await page.getByLabel('Quiz name').fill(`Picker ${run}`);
        await page.locator('#save').click();
        await expect(page.locator('#errors')).toContainText('Question 1 needs its paragraph number.');
        // The Table is a plain link that opens elsewhere.
        await expect(page.getByRole('link', { name: 'Look things up on The Table' })).toHaveAttribute('target', '_blank');
        expect(problems.filter(p => !/HTTP 422/.test(p))).toEqual([]);
        await w.close();
    });
});

test('practice works by keyboard alone', async ({ browser, baseURL }) => {
    const s = await browser.newContext({ baseURL, storageState: STEWARD });
    const page = await s.newPage();
    await page.goto('/play');
    await page.locator('[data-shelf="learning"] .packs a').first().click();
    await page.getByRole('link', { name: 'Practise alone' }).focus();
    await page.keyboard.press('Enter');
    await expect(page).toHaveURL(/\/practice\/\d+$/);
    await page.locator('.answers button').first().focus();
    await page.keyboard.press('Tab');
    await expect(page.locator('.answers button').nth(1)).toBeFocused();
    await page.keyboard.press('Enter');
    await expect(page.locator('#result')).toBeFocused();
    await page.keyboard.press('Tab');
    await expect(page.locator('#next')).toBeFocused();
    await s.close();
});

test('the new screens are accessible in light and dark, fit a phone and have 44px targets', async ({ browser, baseURL }) => {
    test.setTimeout(180_000);
    const s = await browser.newContext({ baseURL, storageState: STEWARD });
    const page = await s.newPage();
    await page.goto('/studio');
    await page.getByRole('button', { name: 'Make a new quiz' }).click();
    const editor = new URL(page.url()).pathname;
    await page.goto('/play');
    const packPath = await page.locator('[data-shelf="message"] .packs a').first().getAttribute('href');
    const id = packPath.split('/').pop();
    const paths = ['/studio', editor, '/play', packPath, `/practice/${id}?again=1`, '/credits'];
    const problems = [];
    for (const colorScheme of ['light', 'dark']) {
        for (const width of [360, 1280]) {
            await page.emulateMedia({ colorScheme });
            await page.setViewportSize({ width, height: 800 });
            for (const path of paths) {
                await page.goto(path);
                for (const v of await axe(page)) problems.push(`${path} ${width} ${colorScheme}: ${v}`);
                if (await scrollsSideways(page)) problems.push(`${path} ${width}: scrolls sideways`);
                for (const t of await smallTargets(page)) problems.push(`${path} ${width}: small target ${t}`);
            }
            // The answered state too: the reference and the flag form.
            await page.goto(`/practice/${id}?again=1`);
            await page.locator('.answers button').first().click();
            await page.getByText('Flag this question').click();
            for (const v of await axe(page)) problems.push(`reveal ${width} ${colorScheme}: ${v}`);
            if (await scrollsSideways(page)) problems.push(`reveal ${width}: scrolls sideways`);
            for (const t of await smallTargets(page)) problems.push(`reveal ${width}: small target ${t}`);
        }
    }
    expect(problems).toEqual([]);
    await s.close();
});

test('budget: the Studio, a quiz and practice are light', async ({ browser, baseURL }) => {
    const s = await browser.newContext({ baseURL, storageState: STEWARD });
    const page = await s.newPage();
    await page.goto('/home');
    const studio = await transfer(page, () => page.goto('/studio'));
    await page.getByRole('button', { name: 'Make a new quiz' }).click();
    const editor = page.url();
    await page.goto('/home');
    const edit = await transfer(page, () => page.goto(editor));
    const play = await transfer(page, () => page.goto('/play'));
    const packPath = await page.locator('.packs a').first().getAttribute('href');
    const pack = await transfer(page, () => page.goto(packPath));
    const practice = await transfer(page, () => page.getByRole('link', { name: 'Practise alone' }).click());
    const answer = await transfer(page, () => page.locator('.answers button').first().click());
    for (const [name, t] of Object.entries({ studio, edit, play, pack, practice, answer })) {
        console.log(`${name}: ${(t.bytes / KB).toFixed(1)} KB`);
        expect(t.bytes, name).toBeLessThan(60 * KB);
    }
    await s.close();
});

test.describe('screenshots', () => {
    test.skip(!shots, 'only when SCREENSHOTS is set');
    test.use({ deviceScaleFactor: 2, storageState: STEWARD });
    for (const colorScheme of ['light', 'dark']) {
        for (const width of [360, 1280]) {
            test(`the new screens at ${width}px, ${colorScheme}`, async ({ page }) => {
                await page.emulateMedia({ colorScheme, reducedMotion: 'reduce' });
                await page.setViewportSize({ width, height: width < 400 ? 780 : 860 });
                const shot = name => page.screenshot({ path: `${shots}/${name}-${width}-${colorScheme}.png` });
                await page.goto('/play');
                await page.locator('[data-shelf="message"]').scrollIntoViewIfNeeded();
                await shot('play-message-shelf');
                await page.goto('/studio');
                await shot('studio');
                await page.getByRole('button', { name: 'Make a new quiz' }).click();
                await page.getByLabel('Quiz name').fill('The Parables of Jesus');
                await shot('studio-editor-bible');
                await page.getByLabel('Shelf').selectOption('message');
                await page.locator('[data-q]').first().getByLabel('Find a sermon by title, year or code').fill('Faith Is the Substance');
                await page.waitForTimeout(600);
                await page.locator('[data-q]').first().scrollIntoViewIfNeeded();
                await shot('studio-editor-message');
                await page.goto('/play');
                await page.locator('[data-shelf="message"] .packs a').first().click();
                await shot('pack');
                await page.getByRole('link', { name: 'Practise alone' }).click();
                await shot('practice-question');
                await page.locator('.answers button').nth(1).click();
                await page.waitForTimeout(200);
                await shot('practice-answer');
                await page.goto('/credits');
                await shot('credits');
                if (width === 1280 && colorScheme === 'light') {
                    await page.goto('/home');
                    await page.locator('#review').scrollIntoViewIfNeeded();
                    await shot('home-review-count');
                    await page.goto('/steward/packs');
                    await page.waitForTimeout(300);
                    await shot('steward-review-list');
                    await page.goto('/steward/sermon-library');
                    await page.waitForTimeout(300);
                    await shot('steward-sermon-library');
                    await page.goto('/steward/settings');
                    await page.getByText('Bible and Message quizzes wait for a steward').scrollIntoViewIfNeeded();
                    await shot('steward-settings-approval');
                }
            });
        }
    }
});

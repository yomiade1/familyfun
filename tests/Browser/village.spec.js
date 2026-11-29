// Milestone 9: the Village.
//
// - Two people in two browsers: each sees the other walk, and a knock from
//   one appears for the other.
// - With the socket blocked, the Village still shows who is there, without
//   their walking.
// - A child leaves a note from the ready-made phrases a steward can change,
//   and cannot send words of their own by any request; the note waits in the
//   home's inbox and Home shows it is unread.
// - The layout: 1, 2, 10 and 24 homes, with no houses or labels overlapping,
//   at 360px and 1280px.
// - The new screens: accessibility (light and dark), phone fit, 44px
//   targets and the keyboard path.
//
// Runs last, on the same install. Names carry a mark unique to the run.
import { test, expect } from '@playwright/test';
import { watch } from './watch.js';
import { axe, scrollsSideways, smallTargets, STEWARD } from './helpers.js';

const shots = process.env.SCREENSHOTS ? 'docs/screenshots/milestone-9' : null;
const PIN = '86420';
const mark = () => Array.from({ length: 5 }, () => 'abcdefghijklmnopqrstuvwxyz'[Math.floor(Math.random() * 26)]).join('');
const run = mark();
const HomeA = `Ama house ${run}`;
const HomeB = `Bayo house ${run}`;
let adultA, adultB, nameA, nameB;

async function addHome(page, name, city) {
    await page.goto('/steward/homes/create');
    await page.locator('.fi-fo-field:has-text("Fill in from a city") .fi-select-input-btn').click();
    await page.keyboard.type(city.split(',')[0]);
    await page.getByRole('option', { name: city }).click();
    await expect(page.getByLabel('City label')).toHaveValue(city.split(',')[0]);
    await expect(page.getByRole('button', { name: /^Time zone/ })).not.toHaveText('');
    await page.getByLabel('Display name').fill(name);
    await page.getByLabel('Roof colour').selectOption({ index: 2 });
    await page.getByRole('button', { name: 'Create', exact: true }).click();
    await expect(page).toHaveURL(/\/steward\/homes$/, { timeout: 15_000 });
}

/** A steward adds an adult in a home and makes their link; the adult chooses a PIN. Returns their signed-in state. */
async function newAdult(browser, baseURL, name, home, city, picture) {
    const steward = await browser.newContext({ baseURL, storageState: STEWARD });
    const page = await steward.newPage();
    await page.goto('/steward/people/create');
    await page.getByRole('textbox', { name: /^Name/ }).fill(name);
    await page.getByLabel('Picture').selectOption({ label: picture });
    await page.getByLabel('Role').selectOption({ label: 'Adult' });
    await page.getByLabel('Home').selectOption({ label: `${home} · ${city}` });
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

/** This page's own person and the people it knows, from the page's data. */
const boot = page => page.evaluate(() => JSON.parse(document.getElementById('ff-village').textContent));
const actor = (page, id) => page.evaluate(id => (window.FFVillage.actors().find(a => a.id === id) || null), id);
async function openVillage(page) {
    await page.goto('/village');
    await expect.poll(() => page.evaluate(() => !!window.FFVillage)).toBe(true);
}

test.beforeAll(async ({ browser, baseURL }) => {
    test.setTimeout(120_000);
    const context = await browser.newContext({ baseURL, storageState: STEWARD });
    const page = await context.newPage();
    await addHome(page, HomeA, 'Accra, Ghana');
    await addHome(page, HomeB, 'Toronto, Canada');
    await context.close();
    nameA = `Ama ${run}`; nameB = `Bayo ${run}`;
    adultA = await newAdult(browser, baseURL, nameA, HomeA, 'Accra', '🦁  Lion');
    adultB = await newAdult(browser, baseURL, nameB, HomeB, 'Toronto', '🐢  Turtle');
});

test('two people in the Village see each other walk, and a knock from one appears for the other', async ({ browser, baseURL }) => {
    test.setTimeout(60_000);
    const a = await browser.newContext({ baseURL, storageState: adultA });
    const b = await browser.newContext({ baseURL, storageState: adultB });
    const pa = await a.newPage(), pb = await b.newPage();
    const problems = [...watch(pa, baseURL), ...watch(pb, baseURL)];
    await openVillage(pa); await openVillage(pb);
    const idA = (await boot(pa)).me, idB = (await boot(pb)).me;
    await expect.poll(() => pa.evaluate(() => window.FFVillage.socketUp())).toBe(true);
    await expect.poll(() => pb.evaluate(() => window.FFVillage.socketUp())).toBe(true);

    // Each sees the other, in the picture and in the list.
    await expect.poll(() => actor(pa, idB)).not.toBeNull();
    await expect.poll(() => actor(pb, idA)).not.toBeNull();
    await expect(pa.locator(`[data-person="${idB}"] [data-status]`)).toHaveText('In the Village');

    // A walks to the Game Hall; B sees A move there.
    const startA = await actor(pb, idA);
    await pa.getByRole('button', { name: 'Walk to Game Hall' }).click();
    await expect(pa.locator('#here')).toContainText('Game Hall');
    const hall = await pa.evaluate(id => window.FFVillage.actors().find(x => x.id === id), idA);
    await expect.poll(async () => { const x = await actor(pb, idA); return Math.hypot(x.x - startA.x, x.y - startA.y); }, { timeout: 10_000 }).toBeGreaterThan(40);
    await expect.poll(async () => { const x = await actor(pb, idA); return Math.round(Math.hypot(x.tx - hall.tx, x.ty - hall.ty)); }).toBeLessThan(2);

    // B walks with the arrow keys; A sees B move.
    const startB = await actor(pa, idB);
    await pb.locator('#scene-wrap').focus();
    for (let i = 0; i < 3; i++) { await pb.keyboard.press('ArrowLeft'); await pb.waitForTimeout(300); }
    await expect.poll(async () => { const x = await actor(pa, idB); return startB.x - x.tx; }, { timeout: 10_000 }).toBeGreaterThan(100);

    // A knocks at B's house: B gets the wave, and A hears B saw it.
    await pa.getByRole('button', { name: `Knock at ${HomeB}` }).click();
    await expect(pa.locator('#toasts')).toContainText(`${nameB} saw your wave 👋`);
    await expect(pb.locator('#toasts')).toContainText(`${nameA} knocked on your door 👋`);

    // B leaves; A sees B go.
    await pb.goto('/home');
    await expect.poll(() => actor(pa, idB), { timeout: 15_000 }).toBeNull();
    await expect(pa.locator(`[data-person="${idB}"] [data-status]`)).toHaveText('Not here just now');

    expect(problems.filter(p => !p.includes('/village/leave'))).toEqual([]);
    await a.close(); await b.close();
});

test('with the socket blocked, the Village still shows who is there, standing still', async ({ browser, baseURL }) => {
    test.setTimeout(60_000);
    const a = await browser.newContext({ baseURL, storageState: adultA });
    const b = await browser.newContext({ baseURL, storageState: adultB });
    await b.routeWebSocket(/.*/, ws => ws.close());
    const pa = await a.newPage(), pb = await b.newPage();
    await openVillage(pa); await openVillage(pb);
    const idA = (await boot(pa)).me;
    await expect(pb.locator('#v-net')).toBeVisible();
    await expect(pb.locator('#v-net')).toContainText('Not connected');
    // A comes into B's view by polling, and shows in B's list.
    await expect.poll(() => actor(pb, idA), { timeout: 10_000 }).not.toBeNull();
    await expect(pb.locator(`[data-person="${idA}"] [data-status]`)).toHaveText('In the Village');
    // A knock still reaches B, with B's next "still here".
    await pa.getByRole('button', { name: `Knock at ${HomeB}` }).click();
    await expect(pb.locator('#toasts')).toContainText(`${nameA} knocked on your door 👋`, { timeout: 10_000 });
    await a.close(); await b.close();
});

test('a child leaves a ready-made note, never their own words, and it waits in the inbox', async ({ browser, baseURL }) => {
    test.setTimeout(60_000);
    // A steward adds a phrase.
    const phrase = `Hello from the village ${run}`;
    const s = await browser.newContext({ baseURL, storageState: STEWARD });
    const sp = await s.newPage();
    await sp.goto('/steward/settings');
    const boxes = sp.getByRole('textbox', { name: /^Phrase/ });
    const before = await boxes.count();
    await sp.getByRole('button', { name: 'Add a phrase' }).click();
    await expect(boxes).toHaveCount(before + 1);
    await boxes.last().fill(phrase);
    await sp.getByRole('button', { name: 'Save settings' }).click();
    await expect(sp.getByText('Settings saved.')).toBeVisible();
    await s.close();

    // A adds a child and hands the device over.
    const child = `Kofi ${run}`;
    const a = await browser.newContext({ baseURL, storageState: adultA });
    const page = await a.newPage();
    const problems = watch(page, baseURL);
    await page.goto('/children/new');
    await page.getByLabel('Their name').fill(child);
    await page.getByRole('button', { name: 'Save', exact: true }).click();
    await expect(page).toHaveURL(/\/children$/);
    await page.goto('/who');
    await page.getByRole('button', { name: new RegExp(child) }).click();
    await expect(page).toHaveURL(/\/home$/);

    // The child's note form: phrases only.
    await openVillage(page);
    await page.getByRole('link', { name: `Leave a note at ${HomeB}` }).click();
    await expect(page.getByRole('heading', { level: 1 })).toHaveText(`A note for ${HomeB}`);
    await expect(page.locator('textarea')).toHaveCount(0);
    expect(await axe(page)).toEqual([]);
    // Own words by a direct request are refused.
    const direct = await page.evaluate(async () => {
        const token = document.querySelector('input[name="_token"]').value;
        const home = document.querySelector('input[name="home"]').value;
        const r = await fetch('/village/notes', { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
            body: JSON.stringify({ home, text: 'words of my own', phrase: 'hello' }) });
        return r.status;
    });
    expect(direct).toBe(422);
    await page.getByText(phrase).click();
    await page.getByRole('button', { name: 'Leave the note' }).click();
    await expect(page).toHaveURL(/\/village$/);
    await expect(page.locator('#toasts')).toContainText(`Your note is on the door at ${HomeB}.`);
    // The one refusal was the direct request above.
    expect(problems.filter(p => !p.includes('/village/notes') && !p.includes('status of 422') && !p.includes('/village/leave'))).toEqual([]);
    await a.close();

    // B sees it on Home, then in the inbox.
    const b = await browser.newContext({ baseURL, storageState: adultB });
    const pb = await b.newPage();
    await pb.goto('/home');
    await expect(pb.locator('#home-unread')).toContainText('at your door');
    await pb.getByRole('link', { name: 'Open your inbox' }).click();
    await expect(pb).toHaveURL(/\/village\/inbox$/);
    await expect(pb.locator('#inbox')).toContainText(phrase);
    await expect(pb.locator('#inbox')).toContainText(`From ${child}`);
    await pb.goto('/home');
    await expect(pb.locator('#home-unread')).toHaveCount(0);
    await b.close();
});

test('an adult leaves a note of their own, and a steward can remove it', async ({ browser, baseURL }) => {
    const words = `Sunday dinner at ours ${run}`;
    const b = await browser.newContext({ baseURL, storageState: adultB });
    const pb = await b.newPage();
    await pb.goto(`/village`);
    await pb.getByRole('link', { name: `Leave a note at ${HomeA}` }).click();
    await pb.getByLabel('Your note').fill(words);
    await pb.getByRole('button', { name: 'Leave the note' }).click();
    await expect(pb.locator('#toasts')).toContainText(`Your note is on the door at ${HomeA}.`);
    await b.close();

    const s = await browser.newContext({ baseURL, storageState: STEWARD });
    const sp = await s.newPage();
    await sp.goto('/steward/notes');
    const row = sp.locator('tr', { hasText: words });
    await expect(row).toBeVisible();
    expect(await axe(sp)).toEqual([]);
    await row.getByRole('button', { name: 'Delete' }).click();
    await sp.getByRole('alertdialog').getByRole('button', { name: 'Delete' }).click();
    await expect(sp.locator('tr', { hasText: words })).toHaveCount(0);
    await s.close();
});

test('the layout has no houses or labels overlapping for 1, 2, 10 and 24 homes, at 360px and 1280px', async ({ browser, baseURL }) => {
    const names = ['Grandma and Grandpa Adeyemi', 'Lagos', 'The Okonkwo-Bello family house', 'Toronto', 'Uncle Femi', 'Aunt Bisi in Manchester',
        'Abuja', 'Vancouver', 'Kemi and Tunde', 'Accra', 'Houston', 'London flat', 'Ibadan', 'Epe', 'Maryland', 'Virginia', 'Nairobi', 'Sydney',
        'Johannesburg', 'Kinshasa', 'Dubai', 'Paris', 'Berlin', 'Wellington'];
    const homes = names.map((name, i) => ({ id: 9000 + i, name, tz: ['Africa/Lagos', 'Europe/London', 'America/Toronto', 'Asia/Tokyo'][i % 4], roof: '#d8432a', people: ['Someone'] }));
    for (const width of [360, 1280]) {
        const context = await browser.newContext({ baseURL, storageState: STEWARD, viewport: { width, height: 900 } });
        const page = await context.newPage();
        const problems = watch(page, baseURL);
        await openVillage(page);
        for (const n of [1, 2, 10, 24]) {
            const result = await page.evaluate(list => {
                const box = document.createElement('div');
                box.className = 'scene-wrap';
                document.querySelector('#view').append(box);
                const { scene } = window.FFVillage.draw(list, box);
                const frame = scene.getBoundingClientRect();
                const parts = [...scene.querySelectorAll('.bld')].map((b, i) => [b.querySelector('.body'), ...b.querySelectorAll('.lbl, .sign')]
                    .map(e => { const r = e.getBoundingClientRect(); return { b: i, x: r.x, y: r.y, w: r.width, h: r.height }; }));
                box.remove();
                return { frame: { x: frame.x, y: frame.y, w: frame.width, h: frame.height }, parts, houses: scene.querySelectorAll('.bld:not(.hall)').length };
            }, homes.slice(0, n));
            expect(result.houses).toBe(n);
            const all = result.parts.flat();
            for (const [i, p] of all.entries()) {
                expect(p.w, `${n} homes: a drawn part has size`).toBeGreaterThan(0);
                expect(p.x).toBeGreaterThanOrEqual(result.frame.x - 0.5);
                expect(p.y).toBeGreaterThanOrEqual(result.frame.y - 0.5);
                expect(p.x + p.w).toBeLessThanOrEqual(result.frame.x + result.frame.w + 0.5);
                expect(p.y + p.h).toBeLessThanOrEqual(result.frame.y + result.frame.h + 0.5);
                for (const q of all.slice(i + 1)) {
                    if (q.b === p.b) continue;
                    const overlap = p.x < q.x + q.w && q.x < p.x + p.w && p.y < q.y + q.h && q.y < p.y + p.h;
                    expect(overlap, `${n} homes at ${width}px: ${JSON.stringify(p)} and ${JSON.stringify(q)} overlap`).toBe(false);
                }
            }
        }
        expect(problems).toEqual([]);
        await context.close();
    }
});

test('the Village, the note form and the inbox are accessible, fit a phone and have 44px targets, in light and dark', async ({ browser, baseURL }) => {
    test.setTimeout(120_000);
    for (const colorScheme of ['light', 'dark']) {
        for (const width of [360, 1280]) {
            const context = await browser.newContext({ baseURL, storageState: adultA, colorScheme, viewport: { width, height: 900 }, deviceScaleFactor: shots ? 2 : 1, reducedMotion: 'reduce' });
            const page = await context.newPage();
            const problems = watch(page, baseURL);
            const homeB = await (async () => { await openVillage(page); return (await boot(page)).homes.find(h => h.name === HomeB).id; })();
            for (const [name, path] of [['village', '/village'], ['note', `/village/note/${homeB}`], ['inbox', '/village/inbox']]) {
                await page.goto(path);
                if (name === 'village') await page.waitForTimeout(400);
                expect(await axe(page), `axe on ${path} at ${width}px, ${colorScheme}`).toEqual([]);
                expect(await smallTargets(page), `targets on ${path} at ${width}px`).toEqual([]);
                expect(await scrollsSideways(page), path).toBe(false);
                if (shots) await page.screenshot({ path: `${shots}/${name}-${width}-${colorScheme}.png`, fullPage: name !== 'village' });
            }
            await page.setViewportSize({ width: 320, height: 700 });
            await page.goto('/village');
            expect(await scrollsSideways(page)).toBe(false);
            expect(problems.filter(p => !p.includes('/village/leave'))).toEqual([]);
            await context.close();
        }
    }
});

test('everything the picture does can be done by keyboard from the lists', async ({ browser, baseURL }) => {
    const context = await browser.newContext({ baseURL, storageState: adultA });
    const page = await context.newPage();
    await openVillage(page);
    // A house in the picture takes focus and Enter walks there.
    const house = page.locator(`.scene .bld[aria-label^="${HomeB} house"]`);
    await house.focus();
    expect(await page.evaluate(() => getComputedStyle(document.activeElement).cursor)).toBe('pointer');
    await page.keyboard.press('Enter');
    await expect(page.locator('#here')).toContainText(HomeB, { timeout: 10_000 });
    // The lists: walk, knock and leave a note, by keyboard alone.
    await page.getByRole('button', { name: 'Walk to Game Hall' }).focus();
    await page.keyboard.press('Enter');
    await expect(page.locator('#here')).toContainText('Game Hall', { timeout: 10_000 });
    await page.getByRole('button', { name: `Knock at ${HomeB}` }).focus();
    await page.keyboard.press('Enter');
    await expect(page.locator('#toasts')).toContainText(/wave|waiting/);
    await page.getByRole('link', { name: `Leave a note at ${HomeB}` }).focus();
    await page.keyboard.press('Enter');
    await expect(page).toHaveURL(/\/village\/note\/\d+$/);
    await page.getByLabel('Your note').focus();
    await page.keyboard.type(`By keyboard ${run}`);
    await page.keyboard.press('Tab');
    // On to the send button, past the phrases.
    await page.getByRole('button', { name: 'Leave the note' }).focus();
    await page.keyboard.press('Enter');
    await expect(page.locator('#toasts')).toContainText(`Your note is on the door at ${HomeB}.`);
    await context.close();
});

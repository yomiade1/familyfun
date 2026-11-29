// Milestone 7: Home, the globe and game nights.
//
// - Journey: an adult in London plans a game night in their own time; the
//   helper shows it in every home and warns that it is late in Tokyo; an
//   adult in Tokyo sees it on their Home in their own local time, asks to be
//   reminded and gets the calendar file.
// - The reminder banner shows from an hour before, on every family page.
// - The globe draws with zero, one and twenty homes with no labels
//   overlapping, and stops animating under data saver and reduced motion.
// - The new screens: accessibility (light and dark), phone fit, 44px targets.
//
// Runs last, on the same install. Names carry a mark unique to the run.
import { test, expect } from '@playwright/test';
import { readFileSync } from 'node:fs';
import { watch } from './watch.js';
import { axe, scrollsSideways, smallTargets, STEWARD } from './helpers.js';

const shots = process.env.SCREENSHOTS ? 'docs/screenshots/milestone-7' : null;
const PIN = '24680';
const mark = () => Array.from({ length: 5 }, () => 'abcdefghijklmnopqrstuvwxyz'[Math.floor(Math.random() * 26)]).join('');
const run = mark();
const London = `London ${run}`, Tokyo = `Tokyo ${run}`;
let london, tokyo; // signed-in states

/** The parts of an instant on the clock of a time zone. */
function local(date, tz) {
    const o = {};
    for (const p of new Intl.DateTimeFormat('en-US', { timeZone: tz, year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23', weekday: 'long' }).formatToParts(date)) o[p.type] = p.value;
    return o;
}
/** "Sat 8:00 PM" and "Saturday 6 December, 8:00 PM", as the pages write them (lang/en/nights.php). */
function shapes(date, tz) {
    const f = o => new Intl.DateTimeFormat('en-US', Object.assign({ timeZone: tz }, o)).format(date);
    const time = f({ hour: 'numeric', minute: '2-digit', hour12: true }).replace(/ /g, ' ');
    return { day: `${f({ weekday: 'short' })} ${time}`, full: `${f({ weekday: 'long' })} ${f({ day: 'numeric' })} ${f({ month: 'long' })}, ${time}` };
}
/** The instant that a date and time in a time zone mean. */
function instant(y, m, d, h, min, tz) {
    let t = Date.UTC(y, m - 1, d, h, min);
    for (let i = 0; i < 3; i++) {
        const p = local(new Date(t), tz);
        const seen = Date.UTC(+p.year, +p.month - 1, +p.day, +p.hour % 24, +p.minute);
        t += Date.UTC(y, m - 1, d, h, min) - seen;
    }
    return new Date(t);
}

async function addHome(page, name, city) {
    await page.goto('/steward/homes/create');
    await page.locator('.fi-fo-field:has-text("Fill in from a city") .fi-select-input-btn').click();
    await page.keyboard.type(city.split(',')[0]);
    await page.getByRole('option', { name: city }).click();
    await expect(page.getByLabel('City label')).toHaveValue(city.split(',')[0]);
    await expect(page.getByRole('button', { name: /^Time zone/ })).not.toHaveText('');
    await page.getByLabel('Display name').fill(name);
    await page.getByLabel('Roof colour').selectOption({ index: 1 });
    await page.getByRole('button', { name: 'Create', exact: true }).click();
    await expect(page).toHaveURL(/\/steward\/homes$/, { timeout: 15_000 });
}

/** A steward adds an adult in a home and makes their link; the adult chooses a PIN. Returns their signed-in state. */
async function newAdult(browser, baseURL, name, home, city) {
    const steward = await browser.newContext({ baseURL, storageState: STEWARD });
    const page = await steward.newPage();
    await page.goto('/steward/people/create');
    await page.getByRole('textbox', { name: /^Name/ }).fill(name);
    await page.getByLabel('Picture').selectOption({ label: '🦉  Owl' });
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

/** Removes every game night planned so far, so this run's are the next ones. */
async function clearNights(browser, baseURL) {
    const context = await browser.newContext({ baseURL, storageState: STEWARD });
    const page = await context.newPage();
    await page.goto('/nights');
    for (;;) {
        const bin = page.getByRole('button', { name: /^Remove / }).first();
        if (!(await bin.count())) break;
        await bin.click();
        await expect(page).toHaveURL(/\/nights$/);
    }
    await context.close();
}

/** Plans a night from the form, in the planner's own time zone. */
async function plan(page, title, date, time, check) {
    await page.goto('/home');
    await page.getByRole('link', { name: 'Plan a game night' }).first().click();
    await expect(page).toHaveURL(/\/nights\/new$/);
    await page.getByLabel('What to call it').fill(title);
    await page.getByLabel('Date', { exact: true }).fill(date);
    await page.getByLabel('Time', { exact: true }).fill(time);
    if (check) await check(page);
    await page.getByRole('button', { name: 'Save the game night' }).click();
    await expect(page).toHaveURL(/\/home$/);
}

// Independent tests (not serial): one failure does not stop the others. The
// project runs them one at a time (playwright.config.js), since each counts
// on being the next game night.

test.beforeAll(async ({ browser, baseURL }) => {
    test.setTimeout(120_000);
    const context = await browser.newContext({ baseURL, storageState: STEWARD });
    const page = await context.newPage();
    await addHome(page, London, 'London, United Kingdom');
    await addHome(page, Tokyo, 'Tokyo, Japan');
    await context.close();
    london = await newAdult(browser, baseURL, `Lola ${run}`, London, 'London');
    tokyo = await newAdult(browser, baseURL, `Taro ${run}`, Tokyo, 'Tokyo');
    await clearNights(browser, baseURL);
});

test('a game night planned in London shows on a Tokyo Home in Tokyo time, with a calendar file', async ({ browser, baseURL }) => {
    test.setTimeout(90_000);
    // Tomorrow at 8 pm in London: early morning in Tokyo, so the helper warns.
    const now = local(new Date(Date.now() + 86400e3), 'Europe/London');
    const date = `${now.year}-${now.month}-${now.day}`;
    const start = instant(+now.year, +now.month, +now.day, 20, 0, 'Europe/London');
    const title = `Quiz night ${run}`;

    const a = await browser.newContext({ baseURL, storageState: london });
    const pa = await a.newPage();
    const problemsA = watch(pa, baseURL);
    await plan(pa, title, date, '20:00', async page => {
        await expect(page.getByText('In your own time zone: Europe/London')).toBeVisible();
        const times = page.locator('#times');
        await expect(times).toContainText(`${London} ${shapes(start, 'Europe/London').day}`);
        await expect(times).toContainText(`${Tokyo} ${shapes(start, 'Asia/Tokyo').day}`);
        await expect(times.locator('.warn')).toContainText(Tokyo);
        // An hour that suits everyone this run knows of: the warning goes.
        await page.getByLabel('Time', { exact: true }).fill('10:00');
        await expect(times).toContainText(`${Tokyo} ${shapes(instant(+now.year, +now.month, +now.day, 10, 0, 'Europe/London'), 'Asia/Tokyo').day}`);
        const warning = async () => ((await times.locator('.warn').count()) ? times.locator('.warn').innerText() : '');
        await expect.poll(warning).not.toContain(Tokyo);
        await page.getByLabel('Time', { exact: true }).fill('20:00');
        await expect(times.locator('.warn')).toContainText(Tokyo);
    });
    await expect(pa.locator('#toasts')).toContainText('Game night saved.');
    expect(problemsA).toEqual([]);

    // Another person, in Tokyo, sees it on their Home in their own time.
    const b = await browser.newContext({ baseURL, storageState: tokyo, acceptDownloads: true });
    const pb = await b.newPage();
    const problemsB = watch(pb, baseURL);
    await pb.goto('/home');
    const card = pb.locator('.next-night');
    await expect(card.locator('h2')).toHaveText(title);
    await expect(card.locator('.your-time')).toHaveText(`Your time: ${shapes(start, 'Asia/Tokyo').full}`);
    await expect(card.locator('#night-zones')).toContainText(`${London} ${shapes(start, 'Europe/London').day}`);
    await expect(card.locator('#night-zones')).toContainText(`${Tokyo} ${shapes(start, 'Asia/Tokyo').day}`);
    await expect(card.getByRole('timer')).toBeVisible();

    // "Remind me": the calendar file downloads and the button changes.
    const [download] = await Promise.all([pb.waitForEvent('download'), card.getByRole('button', { name: 'Remind me' }).click()]);
    expect(download.suggestedFilename()).toBe(`quiz-night-${run}.ics`);
    const ics = readFileSync(await download.path(), 'utf8');
    const stamp = start.toISOString().replace(/[-:]/g, '').replace(/\.\d{3}/, '');
    expect(ics).toContain('BEGIN:VCALENDAR');
    expect(ics).toContain(`SUMMARY:${title}`);
    expect(ics).toContain(`DTSTART:${stamp}`);
    await expect(card.getByRole('button', { name: 'Stop reminding me' })).toBeVisible();
    await pb.reload();
    await expect(pb.locator('.next-night').getByRole('button', { name: 'Stop reminding me' })).toBeVisible();
    expect(problemsB).toEqual([]);
    await a.close(); await b.close();
});

test('the reminder banner shows from an hour before, on every family page, to those who asked', async ({ browser, baseURL }) => {
    test.setTimeout(60_000);
    // Half an hour from now, to the next five minutes, in London.
    const soon = new Date(Math.ceil((Date.now() + 30 * 60e3) / 300e3) * 300e3);
    const p = local(soon, 'Europe/London');
    const title = `Soon ${run}`;
    const a = await browser.newContext({ baseURL, storageState: london });
    const pa = await a.newPage();
    await plan(pa, title, `${p.year}-${p.month}-${p.day}`, `${p.hour}:${p.minute}`);
    // The host has it at once, with a way to open the lobby.
    await pa.goto('/play');
    await expect(pa.getByRole('complementary', { name: 'Game night reminder' })).toContainText(`${title} starts in`);
    await expect(pa.getByRole('button', { name: `Open the lobby for ${title}` }).first()).toBeVisible();

    const b = await browser.newContext({ baseURL, storageState: tokyo });
    const pb = await b.newPage();
    const problems = watch(pb, baseURL);
    await pb.goto('/nights');
    await expect(pb.getByRole('complementary', { name: 'Game night reminder' })).toHaveCount(0);
    await pb.locator('.night-card', { hasText: title }).getByRole('button', { name: 'Remind me' }).click();
    await expect(pb.locator('#toasts')).toContainText('You’ll be reminded here');
    for (const path of ['/home', '/play', '/studio']) {
        await pb.goto(path);
        await expect(pb.getByRole('complementary', { name: 'Game night reminder' })).toContainText(new RegExp(`${title} starts in \\d+ minutes\\.`));
    }
    expect(await axe(pb)).toEqual([]);
    expect(problems).toEqual([]);
    await a.close(); await b.close();
});

test('the globe draws zero, one and twenty homes with no labels overlapping, at 360px and 1280px', async ({ browser, baseURL }) => {
    const twenty = [
        ['Lagos', 6.45, 3.4], ['London', 51.51, -0.13], ['New York', 40.71, -74.01], ['Vancouver', 49.28, -123.12], ['Tokyo', 35.68, 139.69],
        ['Sydney', -33.87, 151.21], ['Nairobi', -1.29, 36.82], ['Accra', 5.6, -0.19], ['Abuja', 9.06, 7.49], ['Johannesburg', -26.2, 28.05],
        ['Toronto', 43.65, -79.38], ['Houston', 29.76, -95.37], ['São Paulo', -23.55, -46.63], ['Paris', 48.86, 2.35], ['Berlin', 52.52, 13.4],
        ['Dubai', 25.2, 55.27], ['Mumbai', 19.08, 72.88], ['Singapore', 1.35, 103.82], ['Auckland', -36.85, 174.76], ['Kinshasa', -4.44, 15.27],
    ].map(([name, lat, lon]) => ({ name, lat, lon, tz: 'UTC' }));
    for (const width of [360, 1280]) {
        const context = await browser.newContext({ baseURL, storageState: STEWARD, viewport: { width, height: 900 } });
        const page = await context.newPage();
        const problems = watch(page, baseURL);
        await page.goto('/home');
        await expect.poll(() => page.evaluate(() => !!(window.FF && window.FF.globe))).toBe(true);
        for (const places of [[], twenty.slice(0, 1), twenty]) {
            const result = await page.evaluate(async places => {
                const cv = document.createElement('canvas');
                cv.className = 'globe';
                cv.style.cssText = 'width:340px;max-width:100%;aspect-ratio:1;display:block';
                document.querySelector('.hero').append(cv);
                const g = window.FFGlobe(cv, places, {});
                g.start();
                // Several turns of the globe, so labels are drawn from many sides.
                const boxes = [];
                for (let i = 0; i < 20; i++) { await new Promise(r => setTimeout(r, 120)); boxes.push(g.labels()); }
                const size = g.size();
                g.stop(); cv.parentNode.removeChild(cv);
                return { boxes, size };
            }, places);
            expect(result.size.w).toBeGreaterThan(100);
            for (const labels of result.boxes) {
                expect(labels.length).toBeLessThanOrEqual(places.length);
                for (const [i, a] of labels.entries()) {
                    expect(a.x).toBeGreaterThanOrEqual(0); expect(a.y).toBeGreaterThanOrEqual(0);
                    expect(a.x + a.w).toBeLessThanOrEqual(result.size.w + 0.5); expect(a.y + a.h).toBeLessThanOrEqual(result.size.h + 0.5);
                    for (const b of labels.slice(i + 1)) {
                        const overlap = a.x < b.x + b.w && b.x < a.x + a.w && a.y < b.y + b.h && b.y < a.y + a.h;
                        expect(overlap, `labels ${JSON.stringify(a)} and ${JSON.stringify(b)} overlap`).toBe(false);
                    }
                }
            }
            if (places.length) expect(Math.max(...result.boxes.map(l => l.length))).toBeGreaterThan(0);
        }
        expect(problems).toEqual([]);
        await context.close();
    }
});

test('the globe stops animating under data saver and reduced motion', async ({ browser, baseURL }) => {
    const animating = page => page.evaluate(() => new Promise(r => setTimeout(() => r(window.FF.globe.animating()), 300)));

    const context = await browser.newContext({ baseURL, storageState: STEWARD });
    const page = await context.newPage();
    await page.goto('/home');
    await page.evaluate(() => localStorage.setItem('ff.lite', '0'));
    await page.reload();
    await expect.poll(() => animating(page)).toBe(true);
    // Data saver from the top bar: it stops at once, and stays still on the next visit.
    await page.getByRole('button', { name: 'Data saver' }).click();
    await expect.poll(() => animating(page)).toBe(false);
    await page.reload();
    await expect.poll(() => animating(page)).toBe(false);
    await page.getByRole('button', { name: 'Data saver' }).click();
    await expect.poll(() => animating(page)).toBe(true);
    await context.close();

    const calm = await browser.newContext({ baseURL, storageState: STEWARD, reducedMotion: 'reduce' });
    const p = await calm.newPage();
    await p.goto('/home');
    await expect.poll(() => p.evaluate(() => !!(window.FF && window.FF.globe))).toBe(true);
    expect(await animating(p)).toBe(false);
    await calm.close();
});

test('the new screens are accessible, fit a phone and have 44px targets, in light and dark', async ({ browser, baseURL }) => {
    test.setTimeout(180_000);
    for (const colorScheme of ['light', 'dark']) {
        for (const width of [360, 1280]) {
            const context = await browser.newContext({ baseURL, storageState: london, colorScheme, viewport: { width, height: 900 }, deviceScaleFactor: shots ? 2 : 1 });
            const page = await context.newPage();
            const problems = watch(page, baseURL);
            for (const [name, path] of [['home', '/home'], ['nights', '/nights'], ['plan', '/nights/new']]) {
                await page.goto(path);
                if (name === 'plan') {
                    await page.getByLabel('What to call it').fill('Saturday quiz');
                    await page.getByLabel('Time', { exact: true }).fill('21:30');
                    await expect(page.locator('#times .warn')).toBeVisible();
                    await expect(page.locator('#times')).toContainText(`${London} `);
                    await expect(page.locator('#times')).toContainText('9:30 PM');
                }
                expect(await axe(page), `${path} ${colorScheme} ${width}`).toEqual([]);
                expect(await smallTargets(page), `${path} ${width}`).toEqual([]);
                expect(await scrollsSideways(page), `${path} ${width}`).toBe(false);
                if (shots) await page.screenshot({ path: `${shots}/${name}-${width}-${colorScheme}.png`, fullPage: true });
            }
            expect(problems).toEqual([]);
            await context.close();
        }
    }
});

test('planning works by keyboard alone', async ({ browser, baseURL }) => {
    const context = await browser.newContext({ baseURL, storageState: london });
    const page = await context.newPage();
    await page.goto('/nights/new');
    await page.getByLabel('What to call it').focus();
    await page.keyboard.type(`Keys ${run}`);
    await page.keyboard.press('Tab');
    await expect(page.getByLabel('Date', { exact: true })).toBeFocused();
    // The rest of the form is reachable with Tab, each with visible focus.
    const seen = [];
    for (let i = 0; i < 12; i++) {
        await page.keyboard.press('Tab');
        seen.push(await page.evaluate(() => {
            const el = document.activeElement;
            const style = getComputedStyle(el);
            return `${el.tagName.toLowerCase()}:${el.name || el.textContent.trim().slice(0, 20)}:${style.outlineStyle !== 'none' || style.boxShadow !== 'none'}`;
        }));
    }
    for (const want of ['input:time', 'input:weekly', 'select:pack', 'button:check', 'button:Save the game night']) {
        expect(seen.some(s => s.startsWith(want)), `${want} in ${seen.join(', ')}`).toBe(true);
    }
    // Date and time inputs hold the browser's own day, month and year parts,
    // which Tab moves through; every other control shows its focus.
    expect(seen.filter(s => /^(input|select|button)/.test(s) && !/^input:(date|time):/.test(s)).every(s => s.endsWith(':true')), seen.join(', ')).toBe(true);
    await context.close();
});

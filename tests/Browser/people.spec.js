// Milestone 3: homes, people, invitation links and signing in.
//
// The journey from the build plan: a steward invites an adult; the adult opens
// the link, sets a PIN and lands on Home; adds a child; the child is chosen on
// that device without a PIN and cannot reach any adult or steward screen.
//
// Runs after the steward project, on the same install. Every name made here
// carries a mark unique to the run, so a retry on the same install never
// meets what an earlier attempt left behind. The journey is one serial group;
// the accessibility, budget and lockout checks each set up their own adult and
// run on their own, so one failing never stops the others.
import { test, expect } from '@playwright/test';
import { watch } from './watch.js';
import { axe, scrollsSideways, smallTargets, STEWARD, transfer } from './helpers.js';

const shots = process.env.SCREENSHOTS ? 'docs/screenshots/milestone-3' : null;
const scale = shots ? 2 : 1;
const ADULT_PIN = '13579';
/** A fresh mark for names, so no run meets an earlier one's leftovers: letters only. */
const mark = () => Array.from({ length: 5 }, () => 'abcdefghijklmnopqrstuvwxyz'[Math.floor(Math.random() * 26)]).join('');

/** A steward adds an adult and makes their personal link. Returns the link. */
async function inviteAdult(browser, baseURL, name) {
    const context = await browser.newContext({ baseURL, storageState: STEWARD, deviceScaleFactor: scale });
    const page = await context.newPage();
    await page.goto('/steward/people/create');
    await page.getByRole('textbox', { name: /^Name/ }).fill(name);
    await page.getByLabel('Picture').selectOption({ label: '🦁  Lion' });
    await page.getByLabel('Role').selectOption({ label: 'Adult' });
    await page.getByRole('button', { name: 'Create', exact: true }).click();
    await expect(page).toHaveURL(/\/steward\/people\/\d+\/edit$/);
    await page.getByRole('button', { name: 'Personal link' }).click();
    await page.getByRole('button', { name: 'Make the link' }).click();
    await expect(page).toHaveURL(/\/steward\/people\/\d+\/invitation\?show=\w{40}$/);
    const link = await page.getByRole('textbox', { name: 'Personal link' }).inputValue();
    await context.close();
    return link;
}

/** The adult opens their link and chooses a PIN. Returns their signed-in browser state. */
async function acceptLink(browser, baseURL, link) {
    const context = await browser.newContext({ baseURL });
    const page = await context.newPage();
    await page.goto(link);
    await page.getByLabel('Choose a PIN').fill(ADULT_PIN);
    await page.getByLabel('Type the PIN again').fill(ADULT_PIN);
    await page.getByRole('button', { name: 'Come in' }).click();
    await expect(page).toHaveURL(/\/home$/);
    const state = await context.storageState();
    await context.close();
    return state;
}

/** The steward's people table, searched for one person, so paging never hides them. */
async function personRow(page, name) {
    await page.goto('/steward/people');
    await page.getByRole('searchbox').first().fill(name);
    const row = page.getByRole('row', { name: new RegExp(name) });
    await expect(row).toHaveCount(1);
    return row;
}

/** Reads the latitude and longitude fields of the home form. */
async function position(page) {
    return [Number(await page.getByLabel('Latitude').inputValue()), Number(await page.getByLabel('Longitude').inputValue())];
}

/** Taps the home form's map at a latitude and longitude. */
async function tapMap(page, lat, lon) {
    const map = page.getByRole('img', { name: /World map/ });
    const box = await map.boundingBox();
    await map.click({ position: { x: box.width * (lon + 180) / 360, y: box.height * (90 - lat) / 180 } });
}

test.describe('the journey', () => {
    test.describe.configure({ mode: 'serial' });

    let home = '';
    let adult = '';
    let child = '';
    let link = '';
    let adultState = null;

    // New names each time the group runs, including a retry.
    test.beforeAll(() => {
        const run = mark();
        home = `The Okafors in Canada ${run}`;
        adult = `Uncle Tunde ${run}`;
        child = `Kemi ${run}`;
    });

    test('a steward adds a home from the city list, and it appears on the globe', async ({ browser, baseURL }) => {
        const context = await browser.newContext({ baseURL, storageState: STEWARD });
        const page = await context.newPage();
        const problems = watch(page, baseURL);

        await page.goto('/steward/homes');
        await page.getByRole('link', { name: 'Add a home' }).first().click();
        await expect(page).toHaveURL(/\/steward\/homes\/create$/);

        // One-tap fill from the bundled list.
        await page.locator('.fi-fo-field:has-text("Fill in from a city") .fi-select-input-btn').click();
        await page.keyboard.type('Vancouver');
        await page.getByRole('option', { name: 'Vancouver, Canada' }).click();
        await expect(page.getByLabel('City label')).toHaveValue('Vancouver');
        await expect(page.getByLabel('Latitude')).toHaveValue('49.28');
        await expect(page.getByLabel('Longitude')).toHaveValue('-123.12');

        // The map covers the whole world: the dot sits on the home, and a tap
        // anywhere moves it. One pixel of map is about a degree.
        await expect(page.getByRole('img', { name: /World map/ }).locator('g')).toBeVisible();
        for (const [lat, lon] of [[6.45, 3.4], [-33.87, 151.21], [35.68, 139.69], [-36.85, 174.76]]) {
            await tapMap(page, lat, lon);
            await expect.poll(async () => {
                const [y, x] = await position(page);
                return Math.max(Math.abs(y - lat), Math.abs(x - lon));
            }, { message: `tap at ${lat}, ${lon}` }).toBeLessThan(2);
        }
        // Typed coordinates win.
        await page.getByLabel('Latitude').fill('49.28');
        await page.getByLabel('Longitude').fill('-123.12');

        await page.getByLabel('Display name').fill(home);
        await page.getByRole('button', { name: 'Create', exact: true }).click();
        await expect(page).toHaveURL(/\/steward\/homes$/);
        // Searched for, so paging never hides it; and checked once Filament's
        // "Created" notification has gone, not while it fades in.
        await page.reload();
        await page.getByRole('searchbox').first().fill(home);
        await expect(page.getByRole('row', { name: new RegExp(home) })).toHaveCount(1);
        expect(await axe(page)).toEqual([]);

        await page.goto('/');
        await expect(page.locator('#clocks')).toContainText('Vancouver');
        expect(problems).toEqual([]);
        await context.close();
    });

    test('a steward adds an adult and makes their personal link', async ({ browser, baseURL }) => {
        const context = await browser.newContext({ baseURL, storageState: STEWARD, deviceScaleFactor: scale });
        const page = await context.newPage();
        const problems = watch(page, baseURL);

        await page.goto('/steward/people');
        await expect(page.getByText('Auntie Ada')).toBeVisible();
        await page.getByRole('link', { name: 'Add a person' }).first().click();
        await page.getByRole('textbox', { name: /^Name/ }).fill(adult);
        await page.getByLabel('Picture').selectOption({ label: '🦁  Lion' });
        await page.getByLabel('Role').selectOption({ label: 'Adult' });
        await page.getByLabel('Home').selectOption({ label: `${home} · Vancouver` });
        await page.getByRole('button', { name: 'Create', exact: true }).click();
        await expect(page).toHaveURL(/\/steward\/people\/\d+\/edit$/);

        await page.getByRole('button', { name: 'Personal link' }).click();
        await page.getByRole('button', { name: 'Make the link' }).click();
        await expect(page).toHaveURL(/\/steward\/people\/\d+\/invitation\?show=\w{40}$/);
        await expect(page.getByRole('heading', { name: `Personal link for ${adult}` })).toBeVisible();
        link = await page.getByRole('textbox', { name: 'Personal link' }).inputValue();
        expect(link).toMatch(/\/invite\/[A-Za-z0-9]{48}$/);
        await expect(page.getByRole('link', { name: 'Share by WhatsApp' })).toHaveAttribute('href', /^https:\/\/wa\.me\/\?text=.*invite%2F/);
        await expect(page.getByRole('button', { name: 'Copy the link' })).toBeVisible();
        expect(await axe(page)).toEqual([]);
        if (shots) await page.screenshot({ path: `${shots}/steward-link-1280-light.png` });

        // Shown once only.
        await page.reload();
        await expect(page.getByText('The link is shown only once')).toBeVisible();
        await expect(page.getByRole('textbox', { name: 'Personal link' })).toHaveCount(0);

        await expect(await personRow(page, adult)).toContainText('Invited, link open until');
        expect(problems).toEqual([]);
        await context.close();
    });

    test('the adult opens the link, sets a PIN and lands on Home', async ({ browser, baseURL }) => {
        const context = await browser.newContext({ baseURL });
        const page = await context.newPage();
        const problems = watch(page, baseURL);

        await page.goto(link);
        await expect(page.getByRole('heading', { level: 1 })).toHaveText(`Welcome, ${adult}`);
        expect(await axe(page)).toEqual([]);
        await page.getByRole('radio', { name: 'Owl' }).check();
        await page.getByLabel('Choose a PIN').fill(ADULT_PIN);
        await page.getByLabel('Type the PIN again').fill('97531');
        await page.getByRole('button', { name: 'Come in' }).click();
        await expect(page.getByRole('alert')).toContainText('The two PINs do not match.');

        await page.getByLabel('Choose a PIN').fill(ADULT_PIN);
        await page.getByLabel('Type the PIN again').fill(ADULT_PIN);
        await page.getByRole('button', { name: 'Come in' }).click();
        await expect(page).toHaveURL(/\/home$/);
        await expect(page.getByRole('heading', { level: 1 })).toContainText(adult);
        await expect(page.locator('#toasts')).toContainText(`Welcome, ${adult}! You are in.`);
        await expect(page.getByRole('link', { name: 'Open the steward screens' })).toHaveCount(0);
        expect(problems).toEqual([]);
        adultState = await context.storageState();
        await context.close();
    });

    test('a used link shows a friendly page and gives no access', async ({ browser, baseURL }) => {
        const context = await browser.newContext({ baseURL });
        const page = await context.newPage();
        const response = await page.goto(link);
        expect(response.status()).toBe(410);
        await expect(page.getByRole('heading', { level: 1 })).toHaveText('This link cannot be used');
        await expect(page.getByLabel('Choose a PIN')).toHaveCount(0);
        expect(await axe(page)).toEqual([]);
        await page.goto('/home');
        await expect(page).toHaveURL(new URL('/', baseURL).href);
        await context.close();
    });

    test('the adult adds a child, who is chosen with a tap and cannot reach grown-up screens', async ({ browser, baseURL }) => {
        const context = await browser.newContext({ baseURL, storageState: adultState });
        const page = await context.newPage();
        const problems = watch(page, baseURL);

        await page.goto('/home');
        await page.getByRole('link', { name: 'Your children' }).click();
        await expect(page).toHaveURL(/\/children$/);
        await page.getByRole('link', { name: 'Add a child' }).click();
        await page.getByLabel('Their name').fill(child);
        await page.getByRole('radio', { name: 'Butterfly' }).check();
        await page.getByLabel('Year of birth (optional)').fill('2017');
        await page.getByRole('button', { name: 'Save', exact: true }).click();
        await expect(page).toHaveURL(/\/children$/);
        await expect(page.locator('#toasts')).toContainText(`${child} has been added.`);
        await expect(page.getByRole('heading', { name: child })).toBeVisible();

        // Hand the device to the child: tap the picture on "Who's playing?".
        await page.getByRole('link', { name: new RegExp(`Playing as ${adult}`) }).click();
        await expect(page).toHaveURL(/\/who$/);
        await expect(page.getByRole('heading', { level: 1 })).toHaveText('Who’s playing?');
        await page.getByRole('button', { name: new RegExp(child) }).click();
        await expect(page).toHaveURL(/\/home$/);
        await expect(page.getByRole('heading', { level: 1 })).toContainText(child);
        await expect(page.getByRole('link', { name: 'Your children' })).toHaveCount(0);

        // No adult or steward screen opens for the child.
        for (const path of ['/children', '/children/new', '/steward', '/steward/people', '/steward/homes', '/steward/settings']) {
            const response = await page.goto(path);
            expect(response.status(), path).toBe(403);
        }
        // The grown-up needs their PIN to come back.
        await page.goto('/who');
        await page.getByRole('link', { name: new RegExp(adult) }).click();
        await expect(page.getByRole('heading', { level: 1 })).toHaveText(`Hello, ${adult}`);
        await page.getByLabel('Your PIN').fill('0000');
        await page.getByRole('button', { name: 'Sign in' }).click();
        await expect(page.getByRole('alert')).toContainText('That PIN is not right. 4 tries left.');
        await expect(page.getByLabel('Your PIN')).toBeFocused();
        await page.getByLabel('Your PIN').fill(ADULT_PIN);
        await page.getByRole('button', { name: 'Sign in' }).click();
        await expect(page).toHaveURL(/\/home$/);
        await expect(page.getByRole('heading', { level: 1 })).toContainText(adult);

        // Signing out keeps the device remembered; the child waits for the grown-up.
        await page.goto('/who');
        await page.getByRole('button', { name: `Sign ${adult} out` }).click();
        await expect(page).toHaveURL(/\/who$/);
        await expect(page.getByRole('link', { name: new RegExp(adult) })).toBeVisible();
        await expect(page.getByRole('button', { name: new RegExp(child) })).toHaveCount(0);
        await page.goto('/home');
        await expect(page).toHaveURL(/\/who$/);
        // The six 403s above are expected.
        expect(problems.filter(p => !/(HTTP 403|status of 403)/.test(p))).toEqual([]);
        await context.close();
    });
});

test('the new screens are accessible, fit a phone, have 44px targets and work by keyboard', async ({ browser, baseURL }) => {
    // Two invitations and 28 pages checked one by one: more than the default 30 seconds.
    test.setTimeout(180_000);
    const adult = `Auntie Funmi ${mark()}`;
    const child = `Dayo ${mark()}`;
    const used = await inviteAdult(browser, baseURL, adult);
    const state = await acceptLink(browser, baseURL, used);

    // A fresh personal link, for the invitation page, and the steward screens.
    const steward = await browser.newContext({ baseURL, storageState: STEWARD, deviceScaleFactor: scale });
    const sp = await steward.newPage();
    await (await personRow(sp, adult)).getByRole('button', { name: 'Personal link' }).click();
    await sp.getByRole('button', { name: 'Make the link' }).click();
    await expect(sp).toHaveURL(/\/invitation\?show=\w{40}$/);
    const fresh = await sp.getByRole('textbox', { name: 'Personal link' }).inputValue();
    const adultId = sp.url().match(/people\/(\d+)\//)[1];
    for (const path of ['/steward/people', '/steward/homes', '/steward/homes/create', `/steward/people/${adultId}/edit`]) {
        await sp.goto(path);
        expect(await axe(sp), `axe on ${path}`).toEqual([]);
    }
    if (shots) {
        await sp.setViewportSize({ width: 1280, height: 860 });
        for (const [name, path] of [['steward-people', '/steward/people'], ['steward-home', '/steward/homes/create']]) {
            await sp.goto(path);
            await sp.screenshot({ path: `${shots}/${name}-1280-light.png`, fullPage: true });
        }
    }
    await steward.close();

    const context = await browser.newContext({ baseURL, storageState: state, deviceScaleFactor: scale });
    const page = await context.newPage();
    const problems = watch(page, baseURL);
    await page.goto('/children/new');
    await page.getByLabel('Their name').fill(child);
    await page.getByRole('button', { name: 'Save', exact: true }).click();
    await expect(page).toHaveURL(/\/children$/);
    const childPage = await page.getByRole('link', { name: new RegExp(`Change ${child}`) }).getAttribute('href');

    // Signing out, then back in with the PIN, by keyboard alone.
    await page.goto('/who');
    await page.getByRole('button', { name: `Sign ${adult} out` }).click();
    await expect(page).toHaveURL(/\/who$/);
    await page.keyboard.press('Tab');
    await expect(page.getByRole('link', { name: 'Skip to content' })).toBeFocused();
    await page.keyboard.press('Tab');
    await expect(page.getByRole('link', { name: new RegExp(adult) })).toBeFocused();
    expect(await page.evaluate(() => getComputedStyle(document.activeElement).outlineStyle)).not.toBe('none');
    await page.keyboard.press('Enter');
    await expect(page.getByLabel('Your PIN')).toBeFocused();
    await page.keyboard.type(ADULT_PIN);
    await page.keyboard.press('Enter');
    await expect(page).toHaveURL(/\/home$/);

    const pages = {
        who: '/who', children: '/children', 'child-form': childPage, 'child-new': '/children/new',
        invite: new URL(fresh).pathname, 'invite-used': new URL(used).pathname,
    };
    for (const colorScheme of ['light', 'dark']) {
        await page.emulateMedia({ colorScheme, reducedMotion: 'reduce' });
        for (const width of [360, 1280]) {
            await page.setViewportSize({ width, height: width < 400 ? 780 : 860 });
            for (const [name, path] of Object.entries(pages)) {
                await page.goto(path);
                expect(await axe(page), `axe on ${path} at ${width}px, ${colorScheme}`).toEqual([]);
                expect(await smallTargets(page), `touch targets on ${path} at ${width}px`).toEqual([]);
                if (shots) await page.screenshot({ path: `${shots}/${name}-${width}-${colorScheme}.png` });
            }
        }
    }
    await page.setViewportSize({ width: 320, height: 700 });
    for (const path of Object.values(pages)) {
        await page.goto(path);
        expect(await scrollsSideways(page), path).toBe(false);
    }

    // The PIN page, signed out on this remembered browser: loaded afresh in
    // each colour scheme, and checked once it has finished loading.
    await page.goto('/who');
    await page.getByRole('button', { name: `Sign ${adult} out` }).click();
    await expect(page).toHaveURL(/\/who$/);
    const pinPage = await page.getByRole('link', { name: new RegExp(adult) }).getAttribute('href');
    for (const colorScheme of ['light', 'dark']) {
        await page.emulateMedia({ colorScheme, reducedMotion: 'reduce' });
        for (const width of [360, 1280]) {
            await page.setViewportSize({ width, height: width < 400 ? 780 : 860 });
            await page.goto(pinPage, { waitUntil: 'load' });
            await expect(page.getByRole('heading', { level: 1 })).toHaveText(`Hello, ${adult}`);
            await expect(page.getByLabel('Your PIN')).toBeFocused();
            expect(await axe(page), `axe on the PIN page at ${width}px, ${colorScheme}`).toEqual([]);
            expect(await smallTargets(page)).toEqual([]);
            if (shots) await page.screenshot({ path: `${shots}/pin-${width}-${colorScheme}.png` });
        }
    }
    await page.setViewportSize({ width: 320, height: 700 });
    expect(await scrollsSideways(page)).toBe(false);
    expect(problems.filter(p => !/(HTTP 410|status of 410)/.test(p))).toEqual([]);
    await context.close();
});

test('budget: "Who\'s playing?" and the children screens are light', async ({ browser, baseURL }) => {
    const adult = `Cousin Bola ${mark()}`;
    const state = await acceptLink(browser, baseURL, await inviteAdult(browser, baseURL, adult));
    const context = await browser.newContext({ baseURL, storageState: state });
    const page = await context.newPage();
    await page.goto('/who');
    await page.getByRole('button', { name: `Sign ${adult} out` }).click();
    await expect(page).toHaveURL(/\/who$/);

    // A fresh tab with nothing cached, on the remembered browser.
    const fresh = await browser.newContext({ baseURL, storageState: await context.storageState() });
    await context.close();
    const p = await fresh.newPage();
    const first = await transfer(p, () => p.goto('/who'));
    console.log(`first visit to /who: ${(first.bytes / 1024).toFixed(1)} KB`);
    expect(first.bytes).toBeLessThan(150 * 1024);
    await p.getByRole('link', { name: new RegExp(adult) }).click();
    await expect(p.getByLabel('Your PIN')).toBeVisible();
    const later = await transfer(p, async () => { await p.getByLabel('Your PIN').fill(ADULT_PIN); await p.getByRole('button', { name: 'Sign in' }).click(); });
    console.log(`then signing in to /home: ${(later.bytes / 1024).toFixed(1)} KB`);
    expect(later.bytes).toBeLessThan(60 * 1024);
    const children = await transfer(p, () => p.goto('/children'));
    expect(children.bytes).toBeLessThan(60 * 1024);
    await fresh.close();
});

test('five wrong PINs lock the person for 15 minutes', async ({ browser, baseURL }) => {
    const adult = `Brother Femi ${mark()}`;
    const state = await acceptLink(browser, baseURL, await inviteAdult(browser, baseURL, adult));
    const context = await browser.newContext({ baseURL, storageState: state });
    const page = await context.newPage();
    await page.goto('/who');
    await page.getByRole('button', { name: `Sign ${adult} out` }).click();
    await page.getByRole('link', { name: new RegExp(adult) }).click();
    for (let i = 0; i < 5; i++) {
        await page.getByLabel('Your PIN').fill('0000');
        await page.getByRole('button', { name: 'Sign in' }).click();
        await expect(page.getByRole('alert')).toBeVisible();
    }
    await expect(page.getByRole('alert')).toHaveText(`Too many wrong PINs. ${adult} can try again in 15 minutes.`);
    await page.getByLabel('Your PIN').fill(ADULT_PIN);
    await page.getByRole('button', { name: 'Sign in' }).click();
    await expect(page.getByRole('alert')).toContainText('Too many wrong PINs.');
    await page.goto('/home');
    await expect(page).toHaveURL(/\/who$/);
    await context.close();
});

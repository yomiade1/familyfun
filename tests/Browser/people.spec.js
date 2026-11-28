// Milestone 3: homes, people, invitation links and signing in.
//
// The journey from the build plan: a steward invites an adult; the adult opens
// the link, sets a PIN and lands on Home; adds a child; the child is chosen on
// that device without a PIN and cannot reach any adult or steward screen.
// Runs after the steward project, on the same install.
import { test, expect } from '@playwright/test';
import { watch } from './watch.js';
import { axe, scrollsSideways, smallTargets, STEWARD, transfer } from './helpers.js';

const shots = process.env.SCREENSHOTS ? 'docs/screenshots/milestone-3' : null;
const ADULT_PIN = '13579';

test.describe.configure({ mode: 'serial' });

let link = '';
let adultState = null;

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

    // The map: the dot sits on the home; a tap moves it.
    const map = page.getByRole('img', { name: /World map/ });
    await expect(map.locator('g')).toBeVisible();
    const box = await map.boundingBox();
    await map.click({ position: { x: box.width * (3.4 + 180) / 360, y: box.height * (90 - 6.45) / 180 } });
    // Near Lagos: one pixel of map is about a degree.
    await expect.poll(async () => Math.abs(Number(await page.getByLabel('Latitude').inputValue()) - 6.45)).toBeLessThan(2);
    await expect.poll(async () => Math.abs(Number(await page.getByLabel('Longitude').inputValue()) - 3.4)).toBeLessThan(2);
    // Typed coordinates win.
    await page.getByLabel('Latitude').fill('49.28');
    await page.getByLabel('Longitude').fill('-123.12');

    await page.getByLabel('Display name').fill('The Okafors in Canada');
    await page.getByRole('button', { name: 'Create', exact: true }).click();
    await expect(page).toHaveURL(/\/steward\/homes$/);
    await expect(page.getByText('The Okafors in Canada')).toBeVisible();
    expect(await axe(page)).toEqual([]);

    await page.goto('/');
    await expect(page.locator('#clocks')).toContainText('Vancouver');
    expect(problems).toEqual([]);
    await context.close();
});

test('a steward adds an adult and makes their personal link', async ({ browser, baseURL }) => {
    const context = await browser.newContext({ baseURL, storageState: STEWARD, deviceScaleFactor: shots ? 2 : 1 });
    const page = await context.newPage();
    const problems = watch(page, baseURL);

    await page.goto('/steward/people');
    await expect(page.getByText('Auntie Ada')).toBeVisible();
    await page.getByRole('link', { name: 'Add a person' }).first().click();
    await page.getByRole('textbox', { name: /^Name/ }).fill('Uncle Tunde');
    await page.getByLabel('Picture').selectOption({ label: '🦁  Lion' });
    await page.getByLabel('Role').selectOption({ label: 'Adult' });
    await page.getByLabel('Home').selectOption({ label: 'The Okafors in Canada · Vancouver' });
    await page.getByRole('button', { name: 'Create', exact: true }).click();
    await expect(page).toHaveURL(/\/steward\/people\/\d+\/edit$/);

    await page.getByRole('button', { name: 'Personal link' }).click();
    await page.getByRole('button', { name: 'Make the link' }).click();
    await expect(page).toHaveURL(/\/steward\/people\/\d+\/invitation$/);
    await expect(page.getByRole('heading', { name: 'Personal link for Uncle Tunde' })).toBeVisible();
    link = await page.getByLabel('Personal link').inputValue();
    expect(link).toMatch(/\/invite\/[A-Za-z0-9]{48}$/);
    await expect(page.getByRole('link', { name: 'Share by WhatsApp' })).toHaveAttribute('href', /^https:\/\/wa\.me\/\?text=.*invite%2F/);
    await expect(page.getByRole('button', { name: 'Copy the link' })).toBeVisible();
    expect(await axe(page)).toEqual([]);
    if (shots) await page.screenshot({ path: `${shots}/steward-link-1280-light.png` });

    // Shown once only.
    await page.reload();
    await expect(page.getByText('The link is shown only once')).toBeVisible();
    await expect(page.getByLabel('Personal link')).toHaveCount(0);

    await page.goto('/steward/people');
    await expect(page.getByText(/Invited, link open until/)).toBeVisible();
    expect(problems).toEqual([]);
    await context.close();
});

test('the adult opens the link, sets a PIN and lands on Home', async ({ browser, baseURL }) => {
    const context = await browser.newContext({ baseURL });
    const page = await context.newPage();
    const problems = watch(page, baseURL);

    await page.goto(link);
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('Welcome, Uncle Tunde');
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
    await expect(page.getByRole('heading', { level: 1 })).toContainText('Uncle Tunde');
    await expect(page.locator('#toasts')).toContainText('Welcome, Uncle Tunde! You are in.');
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
    await page.getByLabel('Their name').fill('Kemi');
    await page.getByRole('radio', { name: 'Butterfly' }).check();
    await page.getByLabel('Year of birth (optional)').fill('2017');
    await page.getByRole('button', { name: 'Save', exact: true }).click();
    await expect(page).toHaveURL(/\/children$/);
    await expect(page.locator('#toasts')).toContainText('Kemi has been added.');
    await expect(page.getByRole('heading', { name: 'Kemi' })).toBeVisible();

    // Hand the device to the child: tap the picture on "Who's playing?".
    await page.getByRole('link', { name: /Playing as Uncle Tunde/ }).click();
    await expect(page).toHaveURL(/\/who$/);
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('Who’s playing?');
    await page.getByRole('button', { name: /Kemi/ }).click();
    await expect(page).toHaveURL(/\/home$/);
    await expect(page.getByRole('heading', { level: 1 })).toContainText('Kemi');
    await expect(page.getByRole('link', { name: 'Your children' })).toHaveCount(0);

    // No adult or steward screen opens for the child.
    for (const path of ['/children', '/children/new', '/steward', '/steward/people', '/steward/homes', '/steward/settings']) {
        const response = await page.goto(path);
        expect(response.status(), path).toBe(403);
    }
    // The grown-up needs their PIN to come back.
    await page.goto('/who');
    await page.getByRole('link', { name: /Uncle Tunde/ }).click();
    await expect(page.getByRole('heading', { level: 1 })).toHaveText('Hello, Uncle Tunde');
    await page.getByLabel('Your PIN').fill('0000');
    await page.getByRole('button', { name: 'Sign in' }).click();
    await expect(page.getByRole('alert')).toContainText('That PIN is not right. 4 tries left.');
    await expect(page.getByLabel('Your PIN')).toBeFocused();
    await page.getByLabel('Your PIN').fill(ADULT_PIN);
    await page.getByRole('button', { name: 'Sign in' }).click();
    await expect(page).toHaveURL(/\/home$/);
    await expect(page.getByRole('heading', { level: 1 })).toContainText('Uncle Tunde');

    // Signing out keeps the device remembered; the child waits for the grown-up.
    await page.goto('/who');
    await page.getByRole('button', { name: 'Sign Uncle Tunde out' }).click();
    await expect(page).toHaveURL(/\/who$/);
    await expect(page.getByRole('link', { name: /Uncle Tunde/ })).toBeVisible();
    await expect(page.getByRole('button', { name: /Kemi/ })).toHaveCount(0);
    await page.goto('/home');
    await expect(page).toHaveURL(/\/who$/);
    // The six 403s above are expected.
    expect(problems.filter(p => !/(HTTP 403|status of 403)/.test(p))).toEqual([]);
    adultState = await context.storageState();
    await context.close();
});

test('the new screens are accessible, fit a phone, have 44px targets and work by keyboard', async ({ browser, baseURL }) => {
    // A fresh personal link, for the invitation page.
    const steward = await browser.newContext({ baseURL, storageState: STEWARD, deviceScaleFactor: shots ? 2 : 1 });
    const sp = await steward.newPage();
    await sp.goto('/steward/people');
    await sp.getByRole('row', { name: /Uncle Tunde/ }).getByRole('button', { name: 'Personal link' }).click();
    await sp.getByRole('button', { name: 'Make the link' }).click();
    await expect(sp).toHaveURL(/\/invitation$/);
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

    // The adult signs in again with their PIN, by keyboard alone.
    const context = await browser.newContext({ baseURL, storageState: adultState, deviceScaleFactor: shots ? 2 : 1 });
    const page = await context.newPage();
    const problems = watch(page, baseURL);
    await page.goto('/who');
    await page.keyboard.press('Tab');
    await expect(page.getByRole('link', { name: 'Skip to content' })).toBeFocused();
    await page.keyboard.press('Tab');
    await expect(page.getByRole('link', { name: /Uncle Tunde/ })).toBeFocused();
    expect(await page.evaluate(() => getComputedStyle(document.activeElement).outlineStyle)).not.toBe('none');
    await page.keyboard.press('Enter');
    await expect(page.getByLabel('Your PIN')).toBeFocused();
    await page.keyboard.type(ADULT_PIN);
    await page.keyboard.press('Enter');
    await expect(page).toHaveURL(/\/home$/);

    const kemi = await page.goto('/children').then(() => page.getByRole('link', { name: /Change Kemi/ }).getAttribute('href'));
    const pages = {
        who: '/who', children: '/children', 'child-form': kemi, 'child-new': '/children/new',
        invite: new URL(fresh).pathname, 'invite-used': new URL(link).pathname,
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

    // The PIN page, signed out on this remembered browser.
    await page.goto('/who');
    await page.getByRole('button', { name: 'Sign Uncle Tunde out' }).click();
    await page.getByRole('link', { name: /Uncle Tunde/ }).click();
    for (const colorScheme of ['light', 'dark']) {
        await page.emulateMedia({ colorScheme });
        for (const width of [360, 1280]) {
            await page.setViewportSize({ width, height: width < 400 ? 780 : 860 });
            expect(await axe(page), `axe on the PIN page at ${width}px, ${colorScheme}`).toEqual([]);
            expect(await smallTargets(page)).toEqual([]);
            if (shots) await page.screenshot({ path: `${shots}/pin-${width}-${colorScheme}.png` });
        }
    }
    await page.setViewportSize({ width: 320, height: 700 });
    expect(await scrollsSideways(page)).toBe(false);
    expect(problems.filter(p => !/(HTTP 410|status of 410)/.test(p))).toEqual([]);
    adultState = await context.storageState();
    await context.close();
});

test('budget: "Who\'s playing?" and the children screens are light', async ({ browser, baseURL }) => {
    const context = await browser.newContext({ baseURL, storageState: adultState });
    const page = await context.newPage();
    const first = await transfer(page, () => page.goto('/who'));
    console.log(`first visit to /who: ${(first.bytes / 1024).toFixed(1)} KB`);
    expect(first.bytes).toBeLessThan(150 * 1024);
    await page.getByRole('link', { name: /Uncle Tunde/ }).click();
    const later = await transfer(page, async () => { await page.getByLabel('Your PIN').fill(ADULT_PIN); await page.getByRole('button', { name: 'Sign in' }).click(); });
    console.log(`then signing in to /home: ${(later.bytes / 1024).toFixed(1)} KB`);
    expect(later.bytes).toBeLessThan(60 * 1024);
    const children = await transfer(page, () => page.goto('/children'));
    expect(children.bytes).toBeLessThan(60 * 1024);
    adultState = await context.storageState();
    await context.close();
});

test('five wrong PINs lock the person for 15 minutes', async ({ browser, baseURL }) => {
    const context = await browser.newContext({ baseURL, storageState: adultState });
    const page = await context.newPage();
    await page.goto('/who');
    await page.getByRole('button', { name: 'Sign Uncle Tunde out' }).click();
    await page.getByRole('link', { name: /Uncle Tunde/ }).click();
    for (let i = 0; i < 5; i++) {
        await page.getByLabel('Your PIN').fill('0000');
        await page.getByRole('button', { name: 'Sign in' }).click();
    }
    await expect(page.getByRole('alert')).toHaveText('Too many wrong PINs. Uncle Tunde can try again in 15 minutes.');
    await page.getByLabel('Your PIN').fill(ADULT_PIN);
    await page.getByRole('button', { name: 'Sign in' }).click();
    await expect(page.getByRole('alert')).toContainText('Too many wrong PINs.');
    await page.goto('/home');
    await expect(page).toHaveURL(/\/who$/);
    await context.close();
});

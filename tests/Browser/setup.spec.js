// First-run setup, on a fresh install. Runs before every other platform test
// and leaves the steward signed in for them (playwright/.auth/steward.json).
import { test, expect } from '@playwright/test';
import { watch } from './watch.js';
import { axe, PIN, scrollsSideways, smallTargets, STEWARD } from './helpers.js';

const shots = process.env.SCREENSHOTS ? 'docs/screenshots/milestone-2' : null;

test.describe.configure({ mode: 'serial' });

test('a fresh install sends every page to /setup', async ({ page }) => {
    for (const path of ['/', '/home', '/play', '/steward', '/steward/settings', '/platform']) {
        await page.goto(path);
        await expect(page, `${path} leads to setup`).toHaveURL(/\/setup$/);
    }
});

test('the setup screen is accessible, fits a phone and works by keyboard', async ({ page, baseURL }) => {
    const problems = watch(page, baseURL);
    for (const colorScheme of ['light', 'dark']) {
        await page.emulateMedia({ colorScheme });
        for (const width of [360, 1280]) {
            await page.setViewportSize({ width, height: 900 });
            await page.goto('/setup');
            expect(await axe(page), `axe at ${width}px, ${colorScheme}`).toEqual([]);
            expect(await smallTargets(page), `touch targets at ${width}px`).toEqual([]);
            if (shots) await page.screenshot({ path: `${shots}/setup-${width}-${colorScheme}.png` });
        }
    }
    await page.setViewportSize({ width: 320, height: 800 });
    expect(await scrollsSideways(page)).toBe(false);

    await page.keyboard.press('Tab');
    await expect(page.getByRole('link', { name: 'Skip to content' })).toBeFocused();
    await page.keyboard.press('Tab');
    await expect(page.getByLabel('Family name')).toBeFocused();
    expect(problems).toEqual([]);
});

test('setup checks the PIN and keeps what was typed', async ({ page }) => {
    await page.goto('/setup');
    await page.getByLabel('Family name').fill('The Adeyemi Family');
    await page.getByLabel('Your name').fill('Auntie Ada');
    await page.getByLabel('Choose a PIN').fill('12');
    await page.getByLabel('Type the PIN again').fill('12');
    await page.getByRole('button', { name: 'Finish setup' }).click();
    await expect(page).toHaveURL(/\/setup$/);
    await expect(page.getByRole('alert')).toContainText('The PIN must be 4 to 6 digits.');
    await expect(page.getByRole('alert')).toBeFocused();
    await expect(page.getByLabel('Family name')).toHaveValue('The Adeyemi Family');
});

test('finishing setup signs the steward in, and /setup is gone', async ({ page, baseURL }) => {
    const problems = watch(page, baseURL);
    await page.goto('/setup');
    await page.getByLabel('Family name').fill('The Adeyemi Family');
    await page.getByText('Ocean', { exact: true }).click();
    await expect(page.locator('html')).toHaveAttribute('data-accent', 'ocean');
    await page.getByLabel('Main time zone').selectOption('Africa/Lagos');
    await page.getByLabel('Your name').fill('Auntie Ada');
    await page.getByRole('radio', { name: 'Giraffe' }).check();
    await page.getByLabel('Choose a PIN').fill(PIN);
    await page.getByLabel('Type the PIN again').fill(PIN);
    await page.getByRole('button', { name: 'Finish setup' }).click();

    await expect(page).toHaveURL(/\/home$/);
    await expect(page.getByRole('heading', { level: 1 })).toContainText('Auntie Ada');
    await expect(page.locator('#toasts')).toContainText('Welcome! The Adeyemi Family is set up.');
    await expect(page.locator('html')).toHaveAttribute('data-accent', 'ocean');
    expect(problems).toEqual([]);

    const gone = await page.goto('/setup');
    expect(gone.status()).toBe(404);

    await page.context().storageState({ path: STEWARD });
});

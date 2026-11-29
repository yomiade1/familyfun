// The public landing page, rebuilt from the prototype.
import { test, expect } from '@playwright/test';
import { watch } from './watch.js';
import { STEWARD } from './helpers.js';

test('shows the family name and colours from settings, and a globe with no cities yet', async ({ page, baseURL }) => {
    const problems = watch(page, baseURL);
    await page.goto('/');
    await expect(page.locator('.brand small')).toHaveText('The Adeyemi Family');
    await expect(page.locator('html')).toHaveAttribute('data-accent', 'ocean');
    await expect(page.locator('#globe')).toBeVisible();
    await expect(page.locator('#clocks')).toHaveCount(0);
    // The globe draws: some pixels are painted.
    const painted = await page.locator('#globe').evaluate(cv => {
        const d = cv.getContext('2d').getImageData(0, 0, cv.width, cv.height).data;
        let n = 0; for (let i = 3; i < d.length; i += 4) if (d[i]) n++; return n;
    });
    expect(painted).toBeGreaterThan(1000);
    expect(problems).toEqual([]);
});

test('the game code box asks a new device to sign in first (live games arrived in Milestone 6)', async ({ page }) => {
    await page.goto('/');
    await page.getByRole('button', { name: 'Join' }).click();
    await expect(page.locator('#join-note')).toHaveText('Please type the code you were given.');
    await page.getByLabel('Got a game code?').fill('123456');
    await page.getByRole('button', { name: 'Join' }).click();
    await expect(page.locator('#join-note')).toHaveText('Live games are for the family. Open your personal invitation link on this device first, then type the code again.');
});

test('number keys open games, as in the prototype', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 900 });
    await page.goto('/');
    await page.keyboard.press('1');
    await expect(page).toHaveURL(/\/classic\/ark\.html$/);
});

test.describe('signed in', () => {
    test.use({ storageState: STEWARD });

    test('"Enter" leads into the family space', async ({ page }) => {
        await page.goto('/');
        await page.getByRole('link', { name: 'Enter the family space' }).click();
        await expect(page).toHaveURL(/\/home$/);
    });
});

test('the brand shows in the top bar on phones and wide screens', async ({ page }) => {
    for (const width of [360, 1280]) {
        await page.setViewportSize({ width, height: 800 });
        await page.goto('/');
        await expect(page.getByRole('link', { name: 'Family Fun home' })).toBeVisible();
    }
});

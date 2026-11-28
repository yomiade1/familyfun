import { test, expect } from '@playwright/test';
import { games, watch } from './watch.js';

test('there are 31 games', () => {
    expect(games).toHaveLength(31);
});

test('the landing page loads and links to the games', async ({ page, baseURL }) => {
    const problems = watch(page, baseURL);
    await page.goto('/');
    await expect(page).toHaveTitle(/Family Fun/);
    await page.locator('a.game[href="/classic/ark.html"]').click();
    await expect(page).toHaveURL(/\/classic\/ark\.html$/);
    await page.getByRole('link', { name: /All games/ }).click();
    await expect(page).toHaveURL(new URL('/', baseURL).href);
    expect(problems).toEqual([]);
});

test('the age pages list their games', async ({ page, baseURL }) => {
    const problems = watch(page, baseURL);
    for (const age of ['ages-3-7', 'ages-8-12', 'ages-12-up']) {
        await page.goto(`/classic/${age}.html`);
        expect(await page.locator('a[href$=".html"]').count()).toBeGreaterThan(1);
    }
    expect(problems).toEqual([]);
});

for (const game of games) {
    test(`game loads with no errors: ${game}`, async ({ page, baseURL }) => {
        const problems = watch(page, baseURL);
        const response = await page.goto(`/classic/${game}.html`, { waitUntil: 'load' });
        expect(response.status()).toBe(200);
        await expect(page.locator('body')).toBeVisible();
        expect(await page.locator('button, a, [tabindex], canvas').count()).toBeGreaterThan(0);
        // Give start-up scripts a moment to run.
        await page.waitForTimeout(500);
        expect(problems).toEqual([]);
    });
}

// The Cloudflare Pages build (dist/) keeps the old flat layout.
import { test, expect } from '@playwright/test';
import { games, watch } from './watch.js';

test('the static landing page links to the games and back', async ({ page, baseURL }) => {
    const problems = watch(page, baseURL);
    await page.goto('/');
    await expect(page).toHaveTitle(/Family Fun/);
    await page.locator('a.game[href="ark.html"]').click();
    await expect(page).toHaveURL(/\/ark\.html$/);
    await page.getByRole('link', { name: /All games/ }).click();
    await expect(page).toHaveURL(/\/index\.html$/);
    await page.goto('/platform.html');
    await expect(page.locator('body')).toBeVisible();
    expect(problems).toEqual([]);
});

for (const game of games) {
    test(`static game loads with no errors: ${game}`, async ({ page, baseURL }) => {
        const problems = watch(page, baseURL);
        const response = await page.goto(`/${game}.html`);
        expect(response.status()).toBe(200);
        await page.waitForTimeout(300);
        expect(problems).toEqual([]);
    });
}

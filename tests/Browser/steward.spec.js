// The steward screens. Runs last: it changes the family's settings.
import { test, expect } from '@playwright/test';
import { watch } from './watch.js';
import { STEWARD } from './helpers.js';

test.use({ storageState: STEWARD });

test('changing the family name and accent changes every page at the next load', async ({ page, baseURL }) => {
    const problems = watch(page, baseURL);
    await page.goto('/home');
    await page.getByRole('link', { name: 'Open the steward screens' }).first().click();
    await expect(page).toHaveURL(/\/steward\/settings$/);

    await page.getByLabel('Family name').fill('The Okafor Family');
    await page.getByLabel('Berry').check();
    await page.getByRole('button', { name: 'Save settings' }).click();
    await expect(page.getByText('Settings saved.')).toBeVisible();

    for (const path of ['/', '/home', '/play', '/steward/settings']) {
        await page.goto(path);
        await expect(page.locator('body')).toContainText('The Okafor Family');
        await expect(page.locator('body')).not.toContainText('The Adeyemi Family');
        if (!path.startsWith('/steward')) await expect(page.locator('html')).toHaveAttribute('data-accent', 'berry');
    }
    expect(problems).toEqual([]);
});

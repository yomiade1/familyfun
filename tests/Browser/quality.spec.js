// Accessibility, phone fit, touch targets and the transfer budgets for every
// family-facing screen built so far, in light and dark.
import { test, expect } from '@playwright/test';
import { watch } from './watch.js';
import { axe, SCREENS, scrollsSideways, smallTargets, STEWARD, transfer } from './helpers.js';

test.use({ storageState: STEWARD });

const PAGES = ['/', ...SCREENS.map(s => `/${s}`)];
const KB = 1024;

for (const colorScheme of ['light', 'dark']) {
    for (const width of [360, 1280]) {
        test(`no serious accessibility findings and 44px targets at ${width}px, ${colorScheme}`, async ({ page }) => {
            await page.emulateMedia({ colorScheme });
            await page.setViewportSize({ width, height: 900 });
            for (const path of PAGES) {
                await page.goto(path);
                expect(await axe(page), `axe on ${path}`).toEqual([]);
                expect(await smallTargets(page), `touch targets on ${path}`).toEqual([]);
            }
        });
    }
}

test('nothing scrolls sideways at 320px', async ({ page }) => {
    await page.setViewportSize({ width: 320, height: 640 });
    for (const path of PAGES) {
        await page.goto(path);
        expect(await scrollsSideways(page), path).toBe(false);
    }
});

test('the steward screens load nothing from other hosts and pass axe', async ({ page, baseURL }) => {
    const problems = watch(page, baseURL);
    await page.goto('/steward/settings');
    await expect(page.getByLabel('Family name')).toBeVisible();
    expect(problems).toEqual([]);
    expect(await axe(page)).toEqual([]);
});

test('budget: first visit to Home is under 150 KB, later navigation under 60 KB', async ({ page, baseURL }) => {
    const problems = watch(page, baseURL);
    const first = await transfer(page, () => page.goto('/home'));
    console.log(`first visit to /home: ${(first.bytes / KB).toFixed(1)} KB\n  ${first.files.join('\n  ')}`);
    expect(first.bytes).toBeLessThan(150 * KB);

    for (const screen of ['play', 'village', 'home']) {
        const later = await transfer(page, () => page.getByRole('navigation', { name: 'Main' }).getByRole('link', { name: new RegExp(`^${screen}$`, 'i') }).click());
        console.log(`then /${screen}: ${(later.bytes / KB).toFixed(1)} KB`);
        expect(later.bytes, `/${screen}`).toBeLessThan(60 * KB);
    }
    const landing = await transfer(page, () => page.goto('/'));
    console.log(`then /: ${(landing.bytes / KB).toFixed(1)} KB`);
    expect(landing.bytes).toBeLessThan(60 * KB);
    expect(problems).toEqual([]);
});

test('budget: a first visit to the landing page is under 150 KB', async ({ page }) => {
    const first = await transfer(page, () => page.goto('/'));
    console.log(`first visit to /: ${(first.bytes / KB).toFixed(1)} KB`);
    expect(first.bytes).toBeLessThan(150 * KB);
});

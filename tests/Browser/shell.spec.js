// The family space's shell: navigation, coming-soon screens, data saver.
import { test, expect } from '@playwright/test';
import { watch } from './watch.js';
import { SCREENS, STEWARD } from './helpers.js';

test.use({ storageState: STEWARD });

test('every navigation entry opens its screen', async ({ page, baseURL }) => {
    const problems = watch(page, baseURL);
    await page.goto('/home');
    const nav = page.getByRole('navigation', { name: 'Main' });
    for (const screen of SCREENS) {
        const label = screen[0].toUpperCase() + screen.slice(1);
        await nav.getByRole('link', { name: label, exact: true }).click();
        await expect(page).toHaveURL(new RegExp(`/${screen}$`));
        await expect(nav.getByRole('link', { name: label, exact: true })).toHaveAttribute('aria-current', 'page');
        await expect(page).toHaveTitle(`${label} · The Adeyemi Family · Family Fun`);
        // Milestone 4 built the Play screen (tests/Browser/library.spec.js), Milestone 5 the Studio (packs.spec.js),
        // Milestone 8 the League (league.spec.js), Milestone 9 the Village (village.spec.js),
        // Milestone 10 Discover (discover.spec.js).
        if (!['home', 'play', 'discover', 'village', 'studio', 'league'].includes(screen)) await expect(page.locator('#view')).toContainText('Coming soon');
    }
    expect(problems).toEqual([]);
});

test('phones get a bottom bar, wide screens a side rail', async ({ page }) => {
    await page.setViewportSize({ width: 360, height: 740 });
    await page.goto('/home');
    const nav = page.locator('nav.nav');
    let box = await nav.boundingBox();
    expect(box.y + box.height).toBeCloseTo(740, -1);
    expect(box.width).toBeCloseTo(360, -1);
    await expect(page.locator('.top .brand')).toBeVisible();

    await page.setViewportSize({ width: 1280, height: 800 });
    box = await nav.boundingBox();
    expect(box.x).toBe(0);
    expect(box.height).toBeCloseTo(800, -1);
    expect(box.width).toBeLessThan(300);
    await expect(page.locator('.rail-brand')).toBeVisible();
    await expect(page.locator('.top .brand')).toBeHidden();
});

test('works by keyboard: skip link, then visible focus through the navigation', async ({ page }) => {
    await page.goto('/home');
    await page.keyboard.press('Tab');
    const skip = page.getByRole('link', { name: 'Skip to content' });
    await expect(skip).toBeFocused();
    expect((await skip.boundingBox()).y).toBeGreaterThanOrEqual(0);
    await page.keyboard.press('Enter');
    await expect(page.locator('#view')).toBeFocused();

    await page.goto('/home');
    await page.keyboard.press('Tab');
    for (let i = 0; i < 8; i++) {
        await page.keyboard.press('Tab');
        const outline = await page.evaluate(() => getComputedStyle(document.activeElement).outlineStyle);
        expect(outline, `focus is visible on tab stop ${i + 2}`).not.toBe('none');
    }
});

test('data saver turns animation off on this device and is remembered', async ({ page }) => {
    await page.goto('/home');
    const lite = page.getByRole('button', { name: 'Data saver' });
    await expect(lite).toHaveAttribute('aria-pressed', 'false');
    await lite.click();
    await expect(page.locator('html')).toHaveClass(/lite/);
    await expect(lite).toHaveAttribute('aria-pressed', 'true');
    await expect(page.locator('#toasts')).toContainText('Data saver on');
    const duration = await page.locator('.btn').first().evaluate(el => getComputedStyle(el).transitionDuration);
    expect(parseFloat(duration)).toBeLessThan(0.001);

    await page.reload();
    await expect(page.locator('html')).toHaveClass(/lite/);
    await page.getByRole('button', { name: 'Data saver' }).click();
    await expect(page.locator('html')).not.toHaveClass(/lite/);
});

test('reduced motion turns animation off', async ({ page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto('/home');
    const duration = await page.locator('.btn').first().evaluate(el => getComputedStyle(el).transitionDuration);
    expect(parseFloat(duration)).toBeLessThan(0.001);
});

test('signed-out visitors are sent to the landing page', async ({ browser, baseURL }) => {
    const context = await browser.newContext({ baseURL, storageState: undefined });
    const page = await context.newPage();
    await page.goto('/home');
    await expect(page).toHaveURL(new URL('/', baseURL).href);
    await page.goto('/steward/settings');
    await expect(page).toHaveURL(new URL('/', baseURL).href);
    await context.close();
});

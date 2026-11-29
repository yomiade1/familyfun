// Self-hosting (Milestone 13): the steward's Backups and Health screens, and
// demo mode's refusal on a site that already has a family. Each test stands
// alone. Last, because it makes backups.
//
// The PHP tests cover the rest: restoring into a fresh install, update
// safety, demo mode on and off on an empty install (tests/Feature/SelfHostTest.php),
// the upgrade from every earlier milestone (UpgradeTest.php) and the
// security review (SecurityTest.php). CI's Docker job restores a backup into
// a fresh container.
import { test, expect } from '@playwright/test';
import { watch } from './watch.js';
import { axe, scrollsSideways, STEWARD } from './helpers.js';

test.use({ storageState: STEWARD });

const shots = process.env.SCREENSHOTS ? 'docs/screenshots/milestone-13' : null;

/** A download opened by navigating shows as an aborted request; that is the download, not a problem. */
const real = problems => problems.filter(p => !/\/backups\/familyfun-[\w-]+\.zip net::ERR_ABORTED$/.test(p));

async function screens(page, name) {
    if (!shots) return;
    for (const scheme of ['light', 'dark']) {
        await page.emulateMedia({ colorScheme: scheme });
        for (const width of [360, 1280]) {
            await page.setViewportSize({ width, height: width === 360 ? 780 : 900 });
            await page.reload();
            await page.waitForLoadState('networkidle');
            await page.waitForTimeout(600);
            await page.screenshot({ path: `${shots}/${name}-${width}-${scheme}.png`, fullPage: true });
        }
    }
    await page.emulateMedia({ colorScheme: 'light' });
    await page.setViewportSize({ width: 1280, height: 720 });
}

test('a steward makes a backup, downloads it and sees it kept', async ({ page, baseURL }) => {
    const problems = watch(page, baseURL);
    await page.goto('/steward/backups');
    await expect(page.getByRole('heading', { name: 'Backups', level: 1 })).toBeVisible();

    const download = page.waitForEvent('download');
    await page.getByRole('button', { name: 'Make a backup and download it' }).click();
    const file = await download;
    expect(file.suggestedFilename()).toMatch(/^familyfun-\d{8}-\d{6}-manual(-\d+)?\.zip$/);
    const path = await file.path();
    const { readFileSync } = await import('node:fs');
    const bytes = readFileSync(path);
    expect(bytes.subarray(0, 2).toString()).toBe('PK');
    expect(bytes.includes(Buffer.from('manifest.json'))).toBe(true);

    await page.reload();
    await expect(page.getByText(/Last backup: /)).toBeVisible();
    const row = page.locator('.ff-backups li').filter({ hasText: 'Made by a steward' }).first();
    await expect(row).toBeVisible();
    await expect(row.getByRole('link', { name: /^Download/ })).toHaveAttribute('href', /\/backups\/familyfun-\d{8}-\d{6}-manual(-\d+)?\.zip$/);
    await expect(page.getByText(/php artisan familyfun:restore familyfun-/)).toBeVisible();
    expect(real(problems)).toEqual([]);
});

test('Backups and Health pass axe, fit a phone and work by keyboard', async ({ page, baseURL }) => {
    const problems = watch(page, baseURL);
    for (const path of ['/steward/backups', '/steward/health']) {
        await page.goto(path);
        await page.waitForLoadState('networkidle');
        expect(await axe(page), path).toEqual([]);
        await page.setViewportSize({ width: 360, height: 780 });
        expect(await scrollsSideways(page), path).toBe(false);
        await page.setViewportSize({ width: 1280, height: 720 });
    }

    // Keyboard: Tab reaches the backup button with a visible focus ring, Enter starts it.
    await page.goto('/steward/backups');
    const make = page.getByRole('button', { name: 'Make a backup and download it' });
    for (let i = 0; i < 40 && !(await make.evaluate(el => el === document.activeElement)); i++) await page.keyboard.press('Tab');
    await expect(make).toBeFocused();
    const ring = await make.evaluate(el => { const s = getComputedStyle(el); return s.outlineStyle !== 'none' || s.boxShadow !== 'none'; });
    expect(ring).toBe(true);
    const download = page.waitForEvent('download');
    await page.keyboard.press('Enter');
    expect((await download).suggestedFilename()).toMatch(/\.zip$/);
    expect(real(problems)).toEqual([]);
});

test('Health shows the version, the last backup, disk space and a working live connection', async ({ page, baseURL, request }) => {
    const problems = watch(page, baseURL);
    await page.goto('/steward/health');
    await expect(page.locator('[data-health="version"]')).toHaveText(/^Family Fun \d+\.\d+\.\d+$/);
    await expect(page.locator('[data-health="disk"]')).toContainText('free of');
    await expect(page.locator('[data-health="database"]')).toContainText('SQLite');
    // The browser tests and the Docker image both run the live socket.
    await expect(page.locator('[data-health="live-server"]')).toHaveAttribute('data-state', 'ok');
    await expect(page.locator('[data-health="live-browser"]')).toHaveAttribute('data-state', 'ok', { timeout: 10000 });
    await expect(page.locator('[data-health="live-browser"]')).toHaveText('This browser connected.');
    expect(real(problems)).toEqual([]);

    // Once a backup exists, Health names it.
    await page.goto('/steward/backups');
    const download = page.waitForEvent('download');
    await page.getByRole('button', { name: 'Make a backup and download it' }).click();
    await download;
    await page.goto('/steward/health');
    await expect(page.locator('[data-health="backup"]')).not.toContainText('None yet');
    await screens(page, 'health');
    await page.goto('/steward/backups');
    await screens(page, 'backups');
});

test('demo mode will not fill a site that already has a family', async ({ page, baseURL }) => {
    const problems = watch(page, baseURL);
    // Make sure the site has a family, whatever ran before.
    await page.goto('/steward/people/create');
    await page.getByRole('textbox', { name: /^Name/ }).fill(`Cousin ${Date.now().toString(36)}`);
    await page.getByLabel('Picture').selectOption({ label: '🦁  Lion' });
    await page.getByLabel('Role').selectOption({ label: 'Adult' });
    await page.getByRole('button', { name: 'Create', exact: true }).click();
    await expect(page).toHaveURL(/\/steward\/people\/\d+\/edit$/);

    await page.goto('/steward/settings');
    const section = page.locator('#demo');
    await expect(section).toContainText('Demo mode is off.');
    await section.getByRole('button', { name: 'Fill with the sample family' }).click();
    await page.getByRole('button', { name: 'Confirm', exact: true }).click();
    await expect(page.getByText('Only an empty site can be filled with the sample family')).toBeVisible();
    await expect(section).toContainText('Demo mode is off.');
    await page.goto('/league');
    await expect(page.locator('body')).not.toContainText('Grandma Ruth');
    if (shots) {
        await page.goto('/steward/settings');
        await page.locator('#demo').scrollIntoViewIfNeeded();
        await page.locator('#demo').screenshot({ path: `${shots}/demo-section-1280-light.png` });
    }
    expect(real(problems)).toEqual([]);
});

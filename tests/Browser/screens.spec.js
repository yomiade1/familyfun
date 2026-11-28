// Screenshots for the pull request: SCREENSHOTS=1 npx playwright test
// Saved to docs/screenshots/milestone-2/. Skipped otherwise.
import { test } from '@playwright/test';
import { STEWARD } from './helpers.js';

test.skip(!process.env.SCREENSHOTS, 'only when SCREENSHOTS is set');
test.use({ storageState: STEWARD, deviceScaleFactor: 2 });

const dir = 'docs/screenshots/milestone-2';
const pages = { landing: '/', home: '/home', play: '/play', steward: '/steward/settings' };

for (const colorScheme of ['light', 'dark']) {
    for (const width of [360, 1280]) {
        test(`screens at ${width}px, ${colorScheme}`, async ({ page }) => {
            await page.emulateMedia({ colorScheme, reducedMotion: 'reduce' });
            await page.setViewportSize({ width, height: width < 400 ? 780 : 860 });
            for (const [name, path] of Object.entries(pages)) {
                await page.goto(path);
                await page.waitForTimeout(300);
                await page.screenshot({ path: `${dir}/${name}-${width}-${colorScheme}.png` });
            }
        });
    }
}

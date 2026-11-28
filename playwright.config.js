// Browser smoke tests.
//
// - "app": the Laravel site. Starts `php artisan serve` unless BASE_URL is set,
//   in which case it tests that running site instead (CI does this for the
//   Docker image).
// - "static": the Cloudflare Pages build from `node scripts/build.mjs`, served
//   from dist/. Skipped when BASE_URL is set.
import { defineConfig, devices } from '@playwright/test';

const appPort = 8123;
const staticPort = 8124;
const baseURL = process.env.BASE_URL || `http://127.0.0.1:${appPort}`;
const staticURL = `http://127.0.0.1:${staticPort}`;
const external = !!process.env.BASE_URL;

export default defineConfig({
    testDir: 'tests/Browser',
    fullyParallel: true,
    forbidOnly: !!process.env.CI,
    retries: process.env.CI ? 1 : 0,
    reporter: process.env.CI ? [['list'], ['html', { open: 'never' }]] : 'list',
    use: { trace: 'off' },
    projects: [
        { name: 'app', testMatch: 'site.spec.js', use: { ...devices['Desktop Chrome'], baseURL } },
        ...(external ? [] : [
            { name: 'static', testMatch: 'static.spec.js', use: { ...devices['Desktop Chrome'], baseURL: staticURL } },
        ]),
    ],
    webServer: external ? undefined : [
        {
            command: `php artisan migrate --force --no-interaction && php artisan serve --host=127.0.0.1 --port=${appPort}`,
            url: `${baseURL}/up`,
            reuseExistingServer: !process.env.CI,
        },
        {
            command: `node scripts/build.mjs && node tests/Browser/serve-dist.mjs ${staticPort}`,
            url: `${staticURL}/index.html`,
            reuseExistingServer: !process.env.CI,
        },
    ],
});

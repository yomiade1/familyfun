// Browser tests.
//
// - "setup": first-run setup on a fresh install; leaves a signed-in steward
//   in playwright/.auth/steward.json for the projects after it.
// - "app": the Laravel site: the games, the landing page, the shell, and the
//   accessibility, phone and budget checks.
// - "steward": the steward screens. After "app", because it changes settings.
// - "people": homes, people, invitation links and signing in (Milestone 3).
//   After the steward screens, because it adds homes and people.
// - "library": the game library, the Play screen and the frame games open in
//   (Milestone 4). Last, because it unpublishes and edits games (and puts
//   them back).
// - "packs": quiz packs, practice, flags, review and the Studio (Milestone 5).
//   Last, because it adds people and quizzes and flips the approval setting
//   (and back).
// - "live": the live quiz (Milestone 6): three players in three browsers,
//   dropping out and coming back, and a whole game with the socket blocked.
//   Last, because it adds people and games.
// - "nights": Home, the globe and game nights (Milestone 7). Last, because it
//   adds homes, people and game nights.
// - "league": scores, the league, houses and badges (Milestone 8). Last,
//   because it adds scores and people and hides the league (and shows it again).
// - "village": the Village (Milestone 9): two people walking and knocking,
//   notes and the inbox, and the layout. Last, because it adds homes, people
//   and notes, and changes the ready-made phrases.
// - "discover": Discover, the family encyclopedia (Milestone 10): an adult
//   writes an article with a quiz, a child reads it and plays; budgets, data
//   saver, read aloud, the timeline and the atlas. Last, because it adds
//   people, a quiz and an article.
// - "games": the Bible and Message games (Milestone 11): each played to the
//   end by touch, by keyboard and offline; flags, scores, the steward's
//   editor and the budgets. Last, because it flags and adds game items (and
//   restores the flag).
// - "offline": offline, data saver, languages and accessibility (Milestone
//   12): a classic game and a practice quiz played offline, slow 3G, the
//   pseudo-locale and axe on every route. Last, because it adds people.
// - "selfhost": the steward's Backups and Health screens and demo mode
//   (Milestone 13). Last, because it makes backups.
// - "static": the Cloudflare Pages build from `node scripts/build.mjs`, served
//   from dist/. Skipped when BASE_URL is set.
//
// The app runs on PHP's built-in server with tests/Browser/router.php, which
// gzips and caches like docker/nginx.conf, on a fresh database each run
// (database/browser.sqlite), with Reverb beside it for the live quiz's socket
// (browsers reach it at LIVE_SOCKET_URL; in the Docker image it is on the
// same domain at /live-socket). With BASE_URL set, the running site at that
// address is tested instead (CI does this for the Docker image); it must be a
// fresh install.
import { defineConfig, devices } from '@playwright/test';

const appPort = 8123;
const staticPort = 8124;
const socketPort = 8125;
const baseURL = process.env.BASE_URL || `http://127.0.0.1:${appPort}`;
const staticURL = `http://127.0.0.1:${staticPort}`;
const external = !!process.env.BASE_URL;
const db = 'database/browser.sqlite';
const socket = `BROADCAST_CONNECTION=reverb REVERB_APP_ID=familyfun REVERB_APP_KEY=familyfun REVERB_APP_SECRET=browser-tests REVERB_HOST=127.0.0.1 REVERB_PORT=${socketPort} REVERB_SCHEME=http LIVE_SOCKET_URL=ws://127.0.0.1:${socketPort}`;
const env = `DB_CONNECTION=sqlite DB_DATABASE="$PWD/${db}" CACHE_STORE=database SESSION_DRIVER=database APP_ENV=local APP_DEBUG=false ${socket}`;

export default defineConfig({
    testDir: 'tests/Browser',
    fullyParallel: true,
    forbidOnly: !!process.env.CI,
    retries: process.env.CI ? 1 : 0,
    reporter: process.env.CI ? [['list'], ['html', { open: 'never' }]] : 'list',
    use: { trace: 'off' },
    projects: [
        { name: 'setup', testMatch: 'setup.spec.js', retries: 0, use: { ...devices['Desktop Chrome'], baseURL } },
        {
            name: 'app',
            testMatch: ['site.spec.js', 'landing.spec.js', 'shell.spec.js', 'quality.spec.js', 'screens.spec.js'],
            dependencies: ['setup'],
            use: { ...devices['Desktop Chrome'], baseURL },
        },
        { name: 'steward', testMatch: 'steward.spec.js', dependencies: ['app'], use: { ...devices['Desktop Chrome'], baseURL } },
        { name: 'people', testMatch: 'people.spec.js', dependencies: ['steward'], use: { ...devices['Desktop Chrome'], baseURL } },
        { name: 'library', testMatch: 'library.spec.js', dependencies: ['people'], use: { ...devices['Desktop Chrome'], baseURL } },
        { name: 'packs', testMatch: 'packs.spec.js', dependencies: ['library'], use: { ...devices['Desktop Chrome'], baseURL } },
        { name: 'live', testMatch: 'live.spec.js', dependencies: ['packs'], fullyParallel: false, use: { ...devices['Desktop Chrome'], baseURL } },
        { name: 'nights', testMatch: 'nights.spec.js', dependencies: ['live'], fullyParallel: false, use: { ...devices['Desktop Chrome'], baseURL } },
        { name: 'league', testMatch: 'league.spec.js', dependencies: ['nights'], fullyParallel: false, use: { ...devices['Desktop Chrome'], baseURL } },
        { name: 'village', testMatch: 'village.spec.js', dependencies: ['league'], fullyParallel: false, use: { ...devices['Desktop Chrome'], baseURL } },
        { name: 'discover', testMatch: 'discover.spec.js', dependencies: ['village'], fullyParallel: false, use: { ...devices['Desktop Chrome'], baseURL } },
        { name: 'games', testMatch: 'games.spec.js', dependencies: ['discover'], fullyParallel: false, use: { ...devices['Desktop Chrome'], baseURL } },
        { name: 'offline', testMatch: 'offline.spec.js', dependencies: ['games'], fullyParallel: false, use: { ...devices['Desktop Chrome'], baseURL } },
        { name: 'selfhost', testMatch: 'selfhost.spec.js', dependencies: ['offline'], use: { ...devices['Desktop Chrome'], baseURL } },
        ...(external ? [] : [
            { name: 'static', testMatch: 'static.spec.js', use: { ...devices['Desktop Chrome'], baseURL: staticURL } },
        ]),
    ],
    webServer: external ? undefined : [
        {
            command: `rm -f ${db} && touch ${db} && ${env} php artisan migrate --force --no-interaction && ${env} php artisan db:seed --force --no-interaction && ${env} PHP_CLI_SERVER_WORKERS=4 php -S 127.0.0.1:${appPort} -t public tests/Browser/router.php`,
            url: `${baseURL}/up`,
            reuseExistingServer: false,
            stderr: 'ignore',
        },
        {
            command: `${socket} php artisan reverb:start --host=127.0.0.1 --port=${socketPort} --no-interaction`,
            url: `http://127.0.0.1:${socketPort}/up`,
            reuseExistingServer: false,
            stderr: 'ignore',
        },
        {
            command: `node scripts/build.mjs && node tests/Browser/serve-dist.mjs ${staticPort}`,
            url: `${staticURL}/index.html`,
            reuseExistingServer: !process.env.CI,
        },
    ],
});

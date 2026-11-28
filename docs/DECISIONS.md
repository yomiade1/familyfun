# Decisions

One line each: date, decision, reason. Settled decisions from the build plan
(section 2) are not repeated here.

## Versions (Milestone 1)

| Component | Version |
|-----------|---------|
| Laravel framework | 13.44.1 (Laravel 13, current stable major on 2026-11-28) |
| PHP | 8.4 in the Docker image and CI (8.4.28 at build time); the code requires PHP 8.3 or newer |
| Pest | 4.7.8, with pest-plugin-laravel 4.1 |
| Playwright | @playwright/test 1.63.0, Chromium |
| Docker base image | `php:8.4-fpm-alpine` (Alpine 3.24), nginx 1.30, supervisord 4.3 |
| PostgreSQL in CI | 17 |
| Node.js (static build, browser tests) | 22 |
| Sermon library commit | Not pinned yet; first used in Milestone 5 |
| Filament (Milestone 2) | 5.12.0, with Livewire 4.4.10 |
| axe-core (browser tests, Milestone 2) | 4.10.3 |

## Log

- 2026-11-28: The web server in the image is nginx with PHP-FPM, and supervisord runs nginx, PHP-FPM, the queue worker and the scheduler. Reason: the most widely understood Laravel setup, no extra runtime to learn.
- 2026-11-28: Reverb is not in the image yet; it is added in Milestone 6, which configures it. Reason: Milestone 1 installs nothing that is not used.
- 2026-11-28: The data volume is mounted at `/data`: `database.sqlite`, uploads (`storage/app` is a link to `/data/app`) and a generated application key. Reason: one folder holds everything a backup needs.
- 2026-11-28: If no `APP_KEY` is given, the container makes one on first start and keeps it on the volume. Reason: "no code" after installation; a family should not have to run a command to make a key.
- 2026-11-28: Laravel's Vite and Tailwind set-up was removed from the skeleton. Reason: the plan rules out a CSS framework on family-facing pages, and there are no assets to build yet. A later milestone can add a build step if it needs one.
- 2026-11-28: `/` and `/platform` serve the prototype pages from `docs/prototype/`, rewriting their `../../public/classic/` links to `/classic/` at request time. Reason: one copy of the prototype, which still opens from its folder; Milestone 2 replaces `/`.
- 2026-11-28: The game pages are byte-for-byte unchanged. Their "All games" link (`index.html`) is answered by a redirect from `/classic/index.html` to `/`. Old flat addresses such as `/ark.html` and `/assets/...` redirect permanently to `/classic/...`. Reason: games keep working opened from a file, on the static site and on the platform, and old bookmarks keep working.
- 2026-11-28: The platform's nginx sends the same security headers as the static site's `_headers` file. `_headers` stays at the repository root for the static build. Reason: nothing changes for visitors.
- 2026-11-28: The browser tests also check the static build (`dist/`) through a tiny Node server in `tests/Browser/serve-dist.mjs`. Reason: the acceptance list asks that the static build still works, so it is tested, not just built.
- 2026-11-28: The `people` table is created in Milestone 2, with only the columns setup needs (name, avatar, role, PIN hash, active, remember token). Milestone 3 adds `home_id`, `guardian_id` and `birth_year`. Reason: first-run setup must store the first steward, and the plan names `people` as the table for people; Laravel's `users` table is left unused.
- 2026-11-28: Settings are stored as JSON values in `settings` and read through `App\Support\Settings`, cached as one array that is forgotten on every write. Reason: one query at most per page, and a steward's change shows at the next load in every process.
- 2026-11-28: The platform uses a Latin subset of Nunito as WOFF2 (`public/app/fonts/`, about 15 KB per weight) made from the bundled TTFs with fonttools; the classic games keep their own TTFs. Reason: the four TTFs are about 500 KB, far over the 150 KB first-visit budget. Yoruba letters with dots below (Ẹ, Ọ, Ṣ) and the combining accents are included.
- 2026-11-28: Files under `/app/` are linked with a content hash (`?v=`) and served with a one-year immutable cache header; links on family pages are root-relative. Reason: later navigation stays far under 60 KB, and pages work behind any proxy.
- 2026-11-28: The app trusts the proxy in front of it (`trustProxies(at: '*')`). Reason: Coolify terminates HTTPS in its proxy; without this, Laravel would think requests are plain HTTP.
- 2026-11-28: Until Milestone 3 there is no sign-in page. Setup signs the steward in with a remembered session, signed-out visitors to the family space go to `/`, and the steward screens have no sign-out. Reason: the plan puts sign-in in Milestone 3; a sign-out now would lock the only steward out.
- 2026-11-28: Data saver in Milestone 2 is a per-device switch in the top bar (kept in the browser), defaulting to the steward's setting. Per-person data saver and the browser's save-data hint are Milestone 12. The prototype's sound button is not in the shell yet: nothing makes sound until Milestone 6.
- 2026-11-28: Chips and small buttons are 44 px tall instead of the prototype's 36 and 40 px. Reason: the 44 px touch-target budget, which is tested.
- 2026-11-28: The landing page's "Play together" cards and "How the platform is being built" still open the prototype at `/platform`, as before; the "Enter" buttons open the real family space at `/home`. The game-code box says live games are coming (Milestone 6). Reason: those screens are not built yet; the prototype shows what they will be.
- 2026-11-28: The steward Settings page holds the same fields as setup (family name, colours, time zone, and the steward's own name, picture and PIN) plus the data-saver default. Filament's avatar and font are local (an inline emoji picture, its bundled Inter). Reason: nothing may load from other hosts; Filament's default avatar comes from ui-avatars.com.
- 2026-11-28: Browser tests run PHP's built-in server with `tests/Browser/router.php` on `database/browser.sqlite`, recreated each run, instead of `php artisan serve`. The Playwright projects run in order: setup, then the app, then the steward screens. Reason: the budgets need gzip and caching like nginx, and setup can only happen once per install.
- 2026-11-28: Before setup, `/up` and static files (the games, `/app/` files) are served as usual; every route, including unknown addresses, leads to `/setup`. Reason: health checks and the games must keep working, and they are not routes.


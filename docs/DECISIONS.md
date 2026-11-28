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

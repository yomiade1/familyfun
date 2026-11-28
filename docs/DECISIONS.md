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
- 2026-11-28 (superseded in Milestone 3): Until Milestone 3 there is no sign-in page. Setup signs the steward in with a remembered session, signed-out visitors to the family space go to `/`, and the steward screens have no sign-out. Reason: the plan puts sign-in in Milestone 3; a sign-out now would lock the only steward out.
- 2026-11-28: Data saver in Milestone 2 is a per-device switch in the top bar (kept in the browser), defaulting to the steward's setting. Per-person data saver and the browser's save-data hint are Milestone 12. The prototype's sound button is not in the shell yet: nothing makes sound until Milestone 6.
- 2026-11-28: Chips and small buttons are 44 px tall instead of the prototype's 36 and 40 px. Reason: the 44 px touch-target budget, which is tested.
- 2026-11-28: The landing page's "Play together" cards and "How the platform is being built" still open the prototype at `/platform`, as before; the "Enter" buttons open the real family space at `/home`. The game-code box says live games are coming (Milestone 6). Reason: those screens are not built yet; the prototype shows what they will be.
- 2026-11-28: The steward Settings page holds the same fields as setup (family name, colours, time zone, and the steward's own name, picture and PIN) plus the data-saver default. Filament's avatar and font are local (an inline emoji picture, its bundled Inter). Reason: nothing may load from other hosts; Filament's default avatar comes from ui-avatars.com.
- 2026-11-28: Browser tests run PHP's built-in server with `tests/Browser/router.php` on `database/browser.sqlite`, recreated each run, instead of `php artisan serve`. The Playwright projects run in order: setup, then the app, then the steward screens. Reason: the budgets need gzip and caching like nginx, and setup can only happen once per install.
- 2026-11-28: Before setup, `/up` and static files (the games, `/app/` files) are served as usual; every route, including unknown addresses, leads to `/setup`. Reason: health checks and the games must keep working, and they are not routes.

- 2026-11-28 (M3): A browser is remembered by one random token in an encrypted, http-only cookie (`ff_device`, 400 days, renewed on sign-in); `devices` holds its SHA-256 hash with one row per adult, so a shared family tablet remembers several adults. Reason: plan says "remembered browser for an adult"; nothing secret is stored in plain form.
- 2026-11-28 (M3): Invitation tokens are 48 random characters; only their SHA-256 hash is stored, and the link is shown once to the steward who made it. Opening a link uses nothing; only sending the PIN form does, so chat-app link previews are harmless. A new link for someone withdraws their unused ones. Issuing a link does not change the PIN; using it does (this is the PIN reset). Reason: plan's single-use, 14-day, reset-by-new-link rules.
- 2026-11-28 (M3): A child can be chosen without a PIN when the person signed in on that browser is the child's guardian, or a child with the same guardian (siblings hand over). Stewards who are not the guardian cannot. Reason: plan says "children under a signed-in guardian just tap"; the guardian stays in charge.
- 2026-11-28 (M3): Lockout is stored on the person (`pin_failures`, `locked_until`), so it applies on every device; on top, PIN tries are limited to 20 a minute and invitation links to 30 a minute per network address. Reason: plan's five-wrong-PINs rule must not be dodged by changing device; the address limit slows guessing across people.
- 2026-11-28 (M3): Signed-out visitors go to "Who's playing?" (`/who`) on a browser that remembers someone, and to `/` otherwise. `/who` and the PIN page answer only on a remembered browser (elsewhere: redirect to `/` or 404). Reason: plan allows only `/`, `/setup`, invitation links and `/up` signed out; sign-in on a remembered device is the plan's own design, and without the cookie those screens give nothing.
- 2026-11-28 (M3): The design prototype at `/platform` now needs sign-in, and the landing page shows its links only to signed-in visitors. Two Milestone 1 assertions in `tests/Feature/SiteTest.php` were changed accordingly (they now check the prototype as a signed-in viewer, and that signed-out visitors are redirected). Reason: the Milestone 3 acceptance rule above.
- 2026-11-28 (M3): Signing out is on "Who's playing?" (reached from the picture in the top bar) and uses `logoutCurrentDevice`, so other devices stay signed in. Filament's own user menu stays off. Reason: one place to change player or sign out.
- 2026-11-28 (M3): People and homes are deactivated, never deleted. A steward cannot change their own role or deactivate themselves, and the family always keeps one active steward. Becoming a child or inactive removes that person's remembered devices and open links (and, for children, their PIN). Reason: plan says "deactivate"; history must stay for later milestones; no install can lock itself out.
- 2026-11-28 (M3): `php artisan familyfun:steward-link` makes a personal link for a steward. Reason: if every steward loses their devices there would otherwise be no way back in; everything else stays on screens.
- 2026-11-28 (M3): The bundled city list is `resources/data/cities.php` (138 cities, weighted to where the family lives). The tap-to-set map is drawn on the server from the globe's own coastlines in `public/app/globe.js`, so there is one copy of the outlines. Those outlines are rough and stop near 75°E; homes further east are set from the list or by typed coordinates. Reason: no geocoding or map service; one source of truth.
- 2026-11-28 (M3): The landing page globe and clocks show each active home's city label, never the home's display name. Reason: the landing page is public; home names are family-only.
- 2026-11-28 (M3): Every family route declares `role:...` middleware (`App\Support\Role`); `tests/Feature/RouteRolesTest.php` fails on any route that does not, and checks what answers signed out. Reason: plan's "every later route declares the role it needs".

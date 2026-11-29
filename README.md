# Family Fun

A private place for one Christian family, spread across countries and time
zones, to play and learn together. This repository is becoming a self-hostable
platform (a Laravel application) built milestone by milestone from
[docs/BUILD-PLAN.md](docs/BUILD-PLAN.md).

## What is where

| Path | What it is |
|------|------------|
| `public/classic/` | The 31 existing games, the three age pages, `family.css`, `family.js`, `404.html` and the bundled Nunito font. Each game is one self-contained page: no packages, server, database or network needed. Open any of them straight from the folder. |
| `docs/prototype/` | The design prototype: `index.html` (landing page) and `platform.html` (the platform: profiles, live quiz nights, the village, the Studio, the league). Both open straight from the folder. The people and scores in it are simulated on the device. |
| `app/`, `routes/`, `config/`, ... | The Laravel application. |
| `resources/views/`, `lang/en/` | The family-facing pages (Blade) and every word on them (translation files). |
| `public/app/` | The platform's one stylesheet (`app.css`), its small scripts and the Latin subset of Nunito as WOFF2. |
| `app/Filament/` | The steward screens at `/steward` (Filament). |
| `docs/` | The build plan, decisions, install guide. |
| `scripts/build.mjs` | Builds the static Cloudflare Pages site in `dist/`. |

The Nunito font is hosted locally under `public/classic/assets/fonts/`,
including its SIL Open Font License.

## Running the platform

With Docker: `docker compose up -d`, then open <http://localhost>. That runs
the published release `docker-compose.yml` pins (1.0.0 from Milestone 13); to
build this copy of the code instead, add the build file:
`docker compose -f docker-compose.yml -f docker-compose.build.yml up -d --build`.
See [docs/INSTALL.md](docs/INSTALL.md) for Coolify, a plain server, backups,
updating and the Health screen, and [docs/SECURITY.md](docs/SECURITY.md) for the
security review. The release number is in `VERSION`; pushing a tag `v` plus that
number publishes the image (`.github/workflows/release.yml`).

A new install leads every page to first-run setup at `/setup` (family name,
colours, time zone and the first steward). After that: `/` is the landing page,
`/home`, `/play`, `/village`, `/studio` and `/league` are the family space
(screens not built yet say "coming soon"; a steward can hide the League), `/steward` the steward screens,
`/platform` the platform prototype. `/play` is the game library; a game opens
inside the platform at `/play/<game>`, and the game pages themselves are still
at `/classic/<game>.html`. On every start the Docker image runs
`php artisan db:seed`, which registers any game missing from the library and
changes nothing a steward has edited. Old addresses such as `/ark.html` forward to their new
place. `/up` is the health check.

## Developing

Needs PHP 8.3 or newer with the SQLite extension, Composer and Node.js 22.

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve          # http://127.0.0.1:8000, then finish setup at /setup
```

Tests:

```sh
vendor/bin/pest                       # PHP tests
npm ci
npx playwright install chromium       # once
npx playwright test --trace off       # browser tests: setup, the app, budgets, accessibility, the static build
BASE_URL=http://localhost npx playwright test --trace off   # against a running container (must be a fresh install)
SCREENSHOTS=1 npx playwright test --trace off --project=setup --project=app   # screenshots to docs/screenshots/
```

The browser tests start their own server on a fresh database
(`database/browser.sqlite`), through `tests/Browser/router.php`, which gzips
and caches files like the Docker image's nginx so the transfer budgets are
measured as a visitor would see them.

To run the PHP tests on PostgreSQL, set `DB_CONNECTION=pgsql` and the `DB_*`
variables for your server. CI (`.github/workflows/ci.yml`) runs the PHP tests on
SQLite and PostgreSQL, the browser tests, and builds the Docker image and tests
it.

## Static site on Cloudflare Pages

The games can still be published as a plain static website. See the
[plain-language deployment guide](DEPLOYMENT.md). Build settings:

- Framework preset: None
- Build command: `node scripts/build.mjs`
- Build output directory: `dist`
- Root directory: repository root

The build uses Node.js built-in modules only. It copies the pages from
`public/classic/` and `docs/prototype/`, the security headers in `_headers` and
the font files into `dist/`, in the same flat layout the site has always had
(`/index.html`, `/ark.html`, `/assets/fonts/...`). For direct uploads, upload
only `dist/` after running the build locally. The generated folder is ignored by
Git.

`404.html` gives unknown routes a real not-found response on Pages. `_headers`
provides MIME sniffing protection, framing protection, a referrer policy and a
conservative Content Security Policy; the platform's web server sends the same
headers. Inline scripts and styles remain supported.

Saved games stay in the browser's local storage and are specific to the browser
and site address. Moving from local files, a preview URL or the static site to
the platform's address does not transfer saves. Games with keepsake exports can
save files locally.

Local preview of the static build: `node scripts/build.mjs`, then
`python -m http.server 8080 --directory dist` and visit <http://localhost:8080>.

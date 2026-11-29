# Follow-up: retiring the Cloudflare Pages static build

Milestone 13 says to retire the Cloudflare Pages static build **once the owner
confirms the new site is live**, and to remove the pieces that only served it.
The owner has not confirmed that yet, so nothing below has been done: the
static build still builds, is still tested, and the Cloudflare Pages site
keeps working exactly as before.

When the owner confirms, do this as one small change of its own:

## 1. On Cloudflare (the owner)

1. Point the old address at the new site, or tell the family the new
   address. (If the static site has its own domain, change that domain's DNS
   record to the new server, or add a redirect rule in Cloudflare from the old
   address to the new one, so old links keep working.)
2. In Cloudflare, **Workers & Pages** → the project → **Settings** →
   **Delete project**. Until this is done, every push to `main` still builds
   the static site.

## 2. In the repository (the agent or anyone)

Remove the pieces that only served the static site:

| Remove | Why it exists today |
|--------|---------------------|
| `scripts/build.mjs` | Builds `dist/` for Cloudflare Pages |
| `_headers` | The static site's security headers (Cloudflare reads it) |
| `DEPLOYMENT.md` | The plain-language Cloudflare Pages guide |
| `tests/Browser/static.spec.js`, `tests/Browser/serve-dist.mjs` | Browser tests of `dist/` |
| the `static` project and the third `webServer` in `playwright.config.js` | Runs those tests |
| `"build:static"` in `package.json` | Runs the build |
| `dist/` in `.gitignore` | The build's output |

And update:

- `README.md`: remove "Static site on Cloudflare Pages" and the
  `scripts/build.mjs` row; say the site is the platform only.
- `.github/workflows/ci.yml`: the browser job's name ("app and static
  build") loses "and static build".
- `docs/DECISIONS.md`: one line, dated, "Cloudflare Pages static build
  retired; the owner confirmed the platform is live at …".
- `CHANGELOG.md`: a line saying the old games-only site is gone and where the
  family plays now.
- `docs/BUILD-PLAN.md` status table: Milestone 13's note.

Keep everything in `public/classic/`: the classic games are part of the
platform. Keep the redirects in `routes/web.php` from the old addresses
(`/ark.html`, `/assets/...`), so links people saved to the static site keep
working on the platform's domain.

Check afterwards: `vendor/bin/pest` and `npx playwright test` pass, and
`git grep -n "build.mjs\|_headers\|serve-dist\|DEPLOYMENT.md"` finds nothing
but history (the build plan and decision log).

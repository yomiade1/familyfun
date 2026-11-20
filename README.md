# Family Fun

Static family games. Open `index.html` directly or serve the website over HTTP.
The games require no packages, server, database, or environment variables.
Nunito is hosted locally under `assets/fonts/`, including its SIL Open Font License.

## Platform prototype

`platform.html` is a design prototype of Family Fun as a private place for one
family to play together across continents: profiles, live quiz nights with join
codes, a shared village, a no-code Studio and a family league. Like the games it
is one self-contained page with no packages or network calls, so it opens
straight from the folder. The relatives, scores and other players in it are
simulated on the device; its Blueprint screen describes how the real platform
would be built (Laravel, Reverb and Filament on a Coolify server). A family name
and colours chosen in its Studio are saved in the browser and also appear on the
home page.

The milestone-by-milestone plan for building the real platform is in
[docs/BUILD-PLAN.md](docs/BUILD-PLAN.md).

## Cloudflare Pages

For step-by-step setup, live checks, and troubleshooting, see the
[plain-language deployment guide](DEPLOYMENT.md).

Connect the repository with these build settings:

- Framework preset: None
- Build command: `node scripts/build.mjs`
- Build output directory: `dist`
- Root directory: repository root
- Environment variables: none

The build uses Node.js built-in modules only. It copies HTML pages, shared CSS/JS,
security headers and font assets to `dist/`. Documentation, scripts, Git metadata
and environment files are excluded. For direct uploads, upload only `dist/` after
running the same build locally. The generated directory is ignored by Git.

`404.html` gives unknown routes a real not-found response on Pages. `_headers`
provides MIME sniffing protection, framing protection, a referrer policy and a
conservative Content Security Policy. Inline scripts and styles remain supported;
there are no sandbox or cross-origin isolation restrictions on the games.

Saved games stay in the browser's local storage and are specific to the browser
and origin. Switching from local files or a preview URL to a custom domain does
not automatically transfer saves. Games with keepsake exports can save files
locally. Hosting does not add online multiplayer or cloud synchronization.

## Local preview

Run `node scripts/build.mjs`, then `python -m http.server 8080 --directory dist`.
Visit `http://localhost:8080`. Python's simple server does not apply Pages headers,
clean-URL redirects, or custom 404 behavior; check these on a Pages preview.

Before publishing, check the home page, a game, print preview, saved progress and
any keepsake import/export used by your family on the intended browsers.

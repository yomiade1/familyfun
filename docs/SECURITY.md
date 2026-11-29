# Security review (Milestone 13, release 1.0)

What was reviewed before release 1.0, what was changed, and how each point is
checked. Tests named here run in CI on every change.

## Headers and content security policy

Every response carries `X-Content-Type-Options: nosniff`,
`Referrer-Policy: strict-origin-when-cross-origin` and a `Permissions-Policy`
that turns off the camera, microphone, location, payments and USB
(`docker/headers-base.conf`).

**Content security policy.** Before 1.0 the policy only limited `<base>`,
plugins and framing. It now names only the site itself for everything a page
can load or send, so a page cannot fetch a script, style, font, picture or
frame from another host, or send data to one, even if a mistake or an
injected tag tried to. This makes content rule 6 something the browser
enforces, not only something the tests look for.

| What | Policy | Set by |
|------|--------|--------|
| Pages Laravel draws (family pages, steward screens, the Bible and Message games) | `default-src 'self'`; scripts from the site, plus each inline script the page itself carries, allowed by its SHA-256 hash; styles from the site and inline `style` attributes; pictures and media from the site, `data:` and `blob:`; connections to the site and its own `ws:`/`wss:` address (the live socket); frames from the site; `object-src 'none'`; `base-uri 'self'`; `form-action 'self'` | `App\Http\Middleware\SecurityHeaders` |
| The steward screens | the same, plus `'unsafe-eval'` for scripts, which Livewire and Alpine (Filament) need | the same |
| The classic games (`/classic/`) | `default-src 'self'`, with inline scripts and handlers allowed (the 31 games are kept as they are, Milestone 1); connections to the site only | `docker/headers-classic.conf` |
| Other static files (styles, scripts, fonts, icons, the service worker) | `default-src 'self'` | `docker/headers.conf` |

**Framing.** Nothing may be framed by another site. Only the classic games and
the Bible and Message games may be framed, and only by the site itself (the
Play screen's frame): `X-Frame-Options: SAMEORIGIN` and
`frame-ancestors 'self'`; everything else `DENY` and `'none'`.

Laravel now sends the policy and framing rules for its own pages; nginx sends
them for the static files it serves itself, and no longer adds a second copy
to Laravel's pages. The browser tests' router (`tests/Browser/router.php`)
does the same, so the browser tests run under the real policies: any script,
style or request a policy blocks shows as a console error and fails them.

Checked by: `tests/Feature/SecurityTest.php` (every page's policy names only
the site, each inline script is hashed, `'unsafe-eval'` only on the steward
screens, framing rules, nginx's and the router's static policies match); CI's
Docker job (exactly one policy and one `X-Frame-Options` per response through
nginx, `default-src 'self'` on pages, games and static files).

Known limits: inline `style` attributes are allowed (`'unsafe-inline'` for
styles), because the pages and Filament use them; the classic games allow
inline scripts. Neither lets anything reach another host.

## Rate limits

| What | Limit |
|------|-------|
| PIN sign-in | 20 a minute per address, and 5 wrong PINs lock that person for 15 minutes whatever address they come from |
| Invitation links | 60 a minute per address |
| First-run setup | 20 a minute |
| Live quiz requests | 240 a minute per person |
| Writing (quizzes, articles, notes, knocks, flags, game nights, scores) | 20 to 120 a minute, each route its own |
| Backup downloads | 20 a minute |

Checked by: `SecurityTest` "limits how often a signed-out visitor can send
anything" (every route that accepts a form from someone not signed in has a
limit), "locks a person after five wrong PINs, whatever address the guesses
come from"; the earlier milestones' sign-in tests.

The site trusts the proxy in front of it for visitors' addresses
(`trustProxies('*')`), as Coolify's proxy and Caddy set them. On a plain
server, close the container's port to the outside so visitors always come
through the proxy (docs/INSTALL.md says so); otherwise someone could choose
the address the per-address limits see. The per-person PIN lock does not
depend on addresses.

## Sessions and cookies

- Session cookies are `HttpOnly` and `SameSite=Lax`, and now `Secure`
  whenever the site's address (`FAMILYFUN_URL`) starts with `https://`
  (`config/session.php`), so they are never sent over plain HTTP. The
  device cookie that remembers a grown-up uses the same settings.
- The cookies a page script may read hold nothing private: `ff_in`
  says only "1", `ff_lang` only a language code.
- Sessions last two hours; on a device it remembers, a grown-up signs back
  in with their PIN.
- No passwords or email addresses exist. PINs are stored as bcrypt hashes;
  invitation and device tokens as SHA-256 hashes.

Checked by: `SecurityTest` "makes session cookies secure on an https site";
the sign-in and invitation tests of Milestone 3.

## Dependencies

`composer audit` and `npm audit` found no known vulnerabilities on
2026-11-29 (Laravel 13, Filament 5, Reverb 1, Playwright and axe-core, which
are only used by tests). CI now runs both on every change (job "Dependency
audit"). The family pages use no JavaScript packages; the Docker image is
built on the official `php:8.4-fpm-alpine` image.

## Content rule 6: nothing leaves the install

No page may make a request to any host other than the install's own.

- The browser enforces it through the content security policies above.
- `SecurityTest` "requests nothing from another host in any page, script or
  game" reads every Blade view, every platform script and stylesheet, the
  service worker and all classic games for anything that would fetch from
  another host (`src`, `url()`, `@import`, `fetch`, sockets, stylesheets and
  preloads). Plain links someone may choose to follow (the credits, The
  Table, WhatsApp sharing) are not requests and are allowed.
- The earlier milestones' browser tests record every request each page makes
  and fail on any to another host; the steward screens are checked the same
  way (`StewardTest`, `quality.spec.js`).
- The only requests the *server* makes to another host are ones a steward
  asks for: downloading the sermon text from `codeload.github.com`. The
  Docker image is downloaded from `ghcr.io` by whoever installs it.

## Other points reviewed

- **Steward-only screens and files.** Backups (`/backups/{name}`) and every
  `/steward` screen are for stewards only (`RouteRolesTest`,
  `SelfHostTest`). A backup name must match the names the site gives backups,
  so no other file can be downloaded. Restoring is a server command, not a
  web action.
- **Restoring an archive** takes out only the paths a backup holds
  (`database/*.jsonl`, `files/private/…`, `files/public/…`) and refuses any
  path with `..`.
- **Errors** are not shown to visitors (`APP_DEBUG=false` in the image);
  nginx hides its version and PHP's.
- **Uploads**: pictures are re-encoded and shrunk (Milestone 10); sermon and
  backup uploads are checked before use and kept outside the public folder.

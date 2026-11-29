# Family Fun: build plan

This is the plan for turning the Family Fun prototype into a real, self-hostable
platform. It is written so that a coding agent can be told **"Complete
Milestone N"** and finish it without further instructions.

- Product owner: the repository owner. Agents do not make product decisions that
  this document leaves to the owner; they use the stated default and note it.
- Design reference: `platform.html` and `index.html` (after Milestone 1:
  `docs/prototype/`). When this plan and the prototype disagree about how
  something looks or behaves, the prototype wins. When they disagree about
  scope, this plan wins.

## Status

Update this table as the last step of every milestone.

| # | Milestone | Status | Completed | Notes |
|---|-----------|--------|-----------|-------|
| 0 | Prototype and plan | Done | 2026-11-20 | `index.html`, `platform.html`, this file |
| 1 | Foundation and deployment | Done | 2026-11-28 | Laravel 13 app; games in `public/classic/`, prototype in `docs/prototype/`; Docker image and compose; Pest, Playwright, CI. Coolify steps written but not yet run on a real Coolify server. |
| 2 | Design system, settings and first-run setup | Done | 2026-11-28 | One stylesheet (`public/app/app.css`) and Blade shell; `settings` service; `/setup`; Filament 5 at `/steward`; landing page rebuilt; budget, axe and translation tests. `people` table started early to hold the first steward. No sign-in page until Milestone 3. Docker image not built locally (sandbox could not reach Alpine mirrors); CI builds it. |
| 3 | People, homes, invitations and sign-in | Done | 2026-11-28 | `homes`, `invitations`, `devices` and the plan's `people` columns; steward screens for people and homes (bundled city list, typed coordinates, tap-to-set map); single-use 14-day links with copy and WhatsApp share; "Who's playing?" with PIN, child tap and 15-minute lockout; adults' children screens; `role:` middleware on every route; landing globe and clocks from `homes`. `/platform` now needs sign-in. Tap-to-set map covers the whole world from bundled outlines. |
| 4 | Game library, shelves and the existing games | Done | 2026-11-28 | `games` table seeded with the 31 games on every start (idempotent); Play screen with shelves, age filter and search; games open in a frame at `/play/{slug}` and their own links return to Play; steward Games screen; children limited by age. `docs/GAME-AUDIT.md` flags Connect Four for the owner. Three games state no age, so theirs is empty ("any age"). Docker image not built locally; CI builds it and runs the browser tests against it. |
| 5 | Quiz packs, references, review and the Studio | Done | 2026-11-29 | `packs`, `questions`, `flags`, `sermons`, `sermon_paragraphs`; catalogue of 1,206 sermons seeded from the library pinned at `ea2da96`; Studio with Scripture and sermon pickers, exact quotes and autosaved drafts; practice mode; flags and the steward review list; approval setting; export and import; Sermon library steward screen (upload or download, remove); Credits page. Starter content: 10 Bible, 7 Learning and 8 Message packs (63 Message questions from 8 sermons, 1948 to 1963), listed in `docs/CONTENT-REVIEW.md`; `scripts/verify-quotes` passes. Not yet reviewed by a steward (by design). Docker image not built locally; CI builds it. |
| 6 | Live quiz | Done | 2026-11-29 | `live_games`, `live_players`, `live_answers`; the server owns the game (`App\Live\LiveGames`), version-guarded, with fair timing, streaks, 30-second host-absent advance and 24-hour pruning. Reverb in the image behind nginx at `/live-socket/`; small Pusher-protocol client, polling every 3 s without it. Host from a quiz's page; join from Home and the landing page. Every question the Studio can save goes in a socket frame under 1 KB (messages sent as base64; the Studio refuses a question too long to fit). Load test: 100 players, 0 errors, on 2 pinned cores in the sandbox; not yet run on a real 2-CPU, 2 GB server. Docker image not built locally; CI builds it and runs the browser tests through it. |
| 7 | Home, globe and game nights | Done | 2026-11-29 | Home rebuilt from the prototype (greeting in your own time, join box, globe from `homes`, next game night with countdown and the time in every home, "around the family", family moments, quizzes to start). `game_nights` (UTC start plus the creator's time zone; weekly repeats keep local time across daylight saving) and `game_night_person` for reminders; planning form for adults and stewards with the time-in-every-home helper and 10 pm to 7 am warning; steward **Game nights** list. "Remind me" gives a calendar file and a banner from an hour before that becomes a join button once the host opens the lobby (`live_games.game_night_id`). Moments: live wins (kept a day, as games are pruned) and new family quizzes; badges and notes join in 8 and 9. No new content. Browser tests here ran on PHP 8.3, where SQLite sometimes reported "database is locked" under parallel requests in earlier milestones' tests; CI uses 8.4. |
| 8 | Scores, league, houses and badges | Done | 2026-11-29 | `scores`, `badges`, `badge_person`. Live quizzes played to the end write scores (20 + quiz score / 40 league points, shown on the podium); the 31 classic games each gained one line, `<script src="scores.js" defer>`, which reports a finished game when signed in on the platform and does nothing otherwise (Family History Timeline has no end and never reports). League screen: players, houses ranked by average, badges; seasons are calendar quarters, past seasons viewable. Eleven badges seeded, each tested. Steward switch **Show the league** (on by default). No new content. PHP tests pass on SQLite and PostgreSQL. Browser tests here ran on PHP 8.3: the League tests pass; one or two live-quiz browser tests fail per full run with SQLite "database is locked", as they do on the unchanged Milestone 7 code here; CI uses 8.4. Docker image not built locally. |
| 9 | The Village | Done | 2026-11-29 | Village screen drawn from `homes` (laid out for 1 to 24 homes and up to 34; lights on from 7 pm to 6 am local); presence in new `people` columns, steps sent by `POST` and passed on over Reverb's `presence-village` channel at most four a second per person (enforced by the server), polling every 3 s without the socket shows who is there standing still; knocks wave to those of the home in the Village and leave a marker for the rest; `notes` table (adults up to 280 characters, children only steward-editable phrases, refused by any request), each home's inbox, unread mark on Home, notes in Family moments without their words; steward **Notes** screen and **Settings → Village phrases**; lists of places and people do everything the picture does. No new teaching content (ten default phrases listed in `docs/CONTENT-REVIEW.md`). PHP tests pass on SQLite and PostgreSQL. Browser tests ran here on PHP 8.3, where SQLite's "database is locked" still sometimes fails a live-quiz test (as in Milestone 8); CI uses 8.4. Docker image not built locally. |
| 10 | Discover: the family encyclopedia | Done | 2026-11-29 | `articles` table with the pack review, flag and approval rules; Discover in the menu (browse by shelf and topic, search, article pages in large type with read aloud and a linked quiz), a timeline and an atlas; the article editor in the Studio for grown-ups (simple formatting, the Scripture and sermon pickers, quiz, year, place, one picture made at most 800 px and about 40 KB, lazy and tap-to-load under data saver); steward **Review articles** screen. Starter content: 20 Learning, 10 Bible and 10 Message articles, each with a quiz (20 new Learning packs, 2 new Message packs from 1951 and 1955), listed in `docs/CONTENT-REVIEW.md`; `scripts/verify-quotes` passes (154 quotes). Starter Bible articles give no year (content rule 4), so the Bible timeline lists them in Bible order. Not yet reviewed by a steward (by design). PHP tests pass on SQLite and PostgreSQL. Browser tests ran here on PHP 8.3: all pass except the two live-quiz tests, which fail with SQLite "database is locked" on this sandbox, and on unchanged Milestone 9 code too; CI uses 8.4. Docker image (now with GD) not built locally. |
| 11 | New Bible and Message games | Done | 2026-11-29 | Six games, each one page at `/games/{slug}` in the classic games' style (their stylesheet), registered in `games` (type `classic`, path `games/{slug}`) and opened in the Play frame; every word from `lang/en/made_games.php` and every item inside the page, so it plays offline once open; reports to `/scores/classic` like the classics. `game_items` table with the plan's reference and review fields, each item flaggable from inside its game; steward **Game items** list and an editor with the Studio's sermon and Scripture pickers. Starter content: 42 Finish the quote, 48 Which sermon?, 46 Where was it preached?, 48 Sermon timeline, 48 Verse builder, 45 Bible journeys stops, listed in `docs/CONTENT-REVIEW.md`; `scripts/verify-quotes` passes (244 quotes). Where was it preached? offers four places (the plan's other option, placing it on a globe, is not built). Not yet reviewed by a steward (by design). One earlier test changed: the full seeder now registers 37 games. Docker image not built locally. |
| 12 | Offline, data saver, translation and accessibility pass | Done | 2026-11-29 | Installable app (manifest, icons, `public/sw.js`) keeping `/app/` files, classic games and opened family pages; friendly `/offline` page and offline note; practice of opened quizzes plays offline on the device; offline scores queued in the browser and sent with the time played. Data saver: device choice, then the person's (`people.data_saver`), then save-data or 2G, then the steward default. Languages: picker only with two or more (`lang/{code}/`), per-browser choice, steward screens follow it; pseudo-locale `en-XA` tested on every route (PHP, and in a browser at 360 px); `docs/TRANSLATING.md`. Slow 3G (worker throttled too): Home usable in about 4.5 s first visit, 1.3 s later. Axe, keyboard focus and 200% zoom on every route; fixes and results in `docs/ACCESSIBILITY.md`. Not done: a real screen-reader pass. One earlier behaviour changed by the plan: a game finished offline is now queued, not dropped (no earlier test changed). Docker image not built locally. |
| 13 | Self-host packaging and release 1.0 | Done, three owner steps waiting | 2026-11-29 | `VERSION` 1.0.0; `.github/workflows/release.yml` publishes `ghcr.io/yomiade1/familyfun:{version}` on a `v{version}` tag after starting it and checking `/up`, the version and a backup and restore (dry run on pull requests); `docker-compose.yml` pins the image, `docker-compose.build.yml` builds from source. `docs/INSTALL.md` completed (Coolify, plain server with Caddy, setup, inviting, backups, restoring, updating, Health, demo mode) with screenshots of the site's own screens. Backups: one zip (rows as JSON lines, uploads, manifest), nightly at 02:30 UTC keeping seven days, **Backups** screen (make and download, list, add from a computer), `php artisan familyfun:restore`; restore into a fresh install tested in PHP and in CI's Docker job. Update safety: backup before migrating, refusal on a newer database (entrypoint, tested in Docker). Demo mode on **Settings**. **Health** screen. Security review in `docs/SECURITY.md`: a content security policy naming only the site on every page (inline scripts by hash), `Secure` cookies on https, rate limits and content rule 6 tested, `composer audit` and `npm audit` in CI. Upgrade test from every earlier milestone's schema (12 fixtures). **Waiting on the owner:** confirming the new site is live, then retiring the Cloudflare Pages build (steps in `docs/RETIRE-STATIC-BUILD.md`); tagging `v1.0.0` (publishes the image; then make the package public on GitHub if it is not); the recorded install run on a clean server at a real domain (template at the end of `docs/INSTALL.md`). Docker image built and checked here for the first time (with the sandbox proxy's certificate added only for the build): one policy and one framing header per response through nginx; backup, fresh volume, restore with every count equal; refusal of a newer database; backup before update; demo on and off; Health's socket check through `/live-socket/`; install screenshots taken from it. Browser tests here ran on PHP 8.3, where SQLite's "database is locked" still fails the live quiz's polling test (as in Milestones 8 to 12); every project was also run in order with one worker and passed. CI uses 8.4. |

---

## 1. What we are building

A private website for one extended Christian family, spread across countries and
time zones, to play and learn together. The intended families are believers of
the Message of the hour brought by William Branham. Everything on the platform
is meant to teach as well as entertain.

**One install per family.** Each family runs its own copy with its own database
and its own domain. Nothing is shared between families. The owner will run
copies for other families on a Coolify server; a capable family can also run its
own. There is no multi-family mode and no code path may assume one.

**Three shelves.** Every game, quiz and article sits on exactly one shelf:

| Shelf | Key | What belongs there |
|-------|-----|--------------------|
| The Bible | `bible` | Scripture: stories, characters, verses, places. King James Version text. |
| The Message | `message` | The Message of the hour, drawn from the sermons with every item quoting its source. |
| Learning | `learning` | General education in the spirit of a family encyclopedia: geography, science, numbers, history, language, logic. |

**Roles.**

| Role | Can do |
|------|--------|
| Steward | Everything: settings, people, invitations, reviewing content and resolving flags. At least one per install. |
| Adult | Play, host, make quizzes, post notes, manage their own children's profiles. |
| Child | Play, join games, send reactions and ready-made phrases. No free-text to others. Always belongs to an adult guardian. |

**What "no code" means.** After installation, nothing about a family (name,
colours, homes, cities, people, game nights, content) requires editing a file or
running a command. All of it is done on screens.

### Content rules (binding on every milestone)

1. Agents write Message content, and it is grounded. Agents choose quotes,
   write Message questions and build games that draw on the Message (owner's
   decision, 2026-11-20). Every such item must:
   - quote the sermon word for word from the approved library in section 2,
     with its sermon code, title and paragraph number;
   - be answerable from the quoted words alone, so a reviewer can check it by
     reading the quote and nothing else;
   - add no interpretation, summary or doctrinal statement of the agent's own.
     Where a point needs explaining, the quote does the explaining.
   If an agent cannot ground an item this way, it leaves the item out.
2. Every `bible` item carries a Scripture reference (book, chapter, verse).
   Every `message` item carries a sermon reference chosen from the sermon
   catalogue, a paragraph number and the exact quote. The interface and the
   seeders must not allow publishing without them.
3. Review comes after publishing and never blocks a launch. Content shipped
   with the platform is live from the first day, marked "not yet reviewed" to
   stewards only. Stewards work through a review list at their own pace,
   marking items reviewed or flagging them. Any adult can flag an item as
   wrong or inappropriate; a flagged item is hidden from everyone but stewards
   at once, until a steward restores, corrects or removes it. Content written
   by family members follows the rules in Milestone 5.
4. Bible starter content written by an agent is limited to plain factual
   questions whose answer is stated directly in the KJV verse cited. No
   interpretation.
5. Scripture quotations use the King James Version. Do not bundle any other
   translation.
6. Children's safety: no public sign-up, no open chat for children, no third
   party trackers, analytics, adverts, fonts or scripts. No page may make a
   request to any host other than the install's own.

---

## 2. Decisions already made

These are settled. Do not revisit them inside a milestone; if one proves wrong,
stop and report instead of working around it.

| Area | Decision |
|------|----------|
| Tenancy | Single family per install. |
| Framework | Laravel, current stable major at the time Milestone 1 runs. Record exact versions in `docs/DECISIONS.md`. No major-version upgrades inside later milestones. |
| Admin screens | Filament (current stable), mounted at `/steward`, steward role only. |
| Realtime | Laravel Reverb (self-hosted WebSockets). Every realtime feature must also work by polling when the socket cannot connect. |
| Pages | Server-rendered Blade plus small vanilla JavaScript modules. No SPA framework, no CSS framework on family-facing pages. Port the prototype's CSS tokens and components. Filament keeps its own styling. |
| Database | SQLite by default (one file, easy to back up). All queries must also run on PostgreSQL; CI runs the tests on both. |
| Queue, cache, sessions | Database drivers. No Redis requirement. |
| Sign-in | Adults: personal invitation link, then a PIN of 4 to 6 digits they choose. Children: tap their picture on a device where their guardian is signed in. No email or password anywhere. |
| Languages | English at launch. Every user-facing string goes through Laravel's translation files from the first line of code, including strings used in JavaScript. |
| Deployment | One Docker image running web, Reverb, queue worker and scheduler under a process supervisor, plus a `docker-compose.yml` that Coolify can deploy. Persistent volume for the database and uploads. |
| Existing games | Kept as the self-contained pages they are, served from `public/classic/`. They are not rewritten. |
| Content review | After publishing, never a launch blocker (owner's decision, 2026-11-20). See content rule 3. |
| Tests | Pest for PHP. Playwright for browser smoke tests. GitHub Actions runs both. |
| Message sources | Approved by the owner on 2026-11-20: The Table (`table.branham.org`) for stewards to look things up, and the JSON sermon library at `github.com/philipatosam/bro-william-branham-sermon-library` as the platform's data source. The library holds 1,206 sermons as one file each (`id` such as `47-0412`, `title`, `meta.date`, `meta.location`, `meta.building`, and numbered `paragraphs`). It is licensed CC BY-NC 4.0 and credits Voice of God Recordings as the origin of the text. Pin the exact commit used in `docs/DECISIONS.md`. |
| Licence | Not yet chosen by the owner (see open questions). Do not add a licence file until told. |

### Budgets (enforced by automated tests from Milestone 2)

| Measure | Limit |
|---------|-------|
| First visit to the home screen, signed in, total transfer (compressed) | 150 KB |
| Any later navigation, total transfer (compressed) | 60 KB |
| Live quiz: bytes sent to a player per question | 1 KB |
| Requests to other hosts | 0 |
| Smallest supported width | 320 px, no sideways scrolling |
| Touch targets | 44 px minimum |
| Text contrast | WCAG AA |

---

## 3. Rules for every milestone

A milestone is finished only when all of these are true.

1. **Read first.** Read this file, `docs/DECISIONS.md`, and the prototype screen
   being built. Open the prototype in a browser and use it.
2. **Stay in scope.** Build what the milestone lists. Anything under "Not in
   this milestone" is left alone even if it looks easy.
3. **Nothing regresses.** The whole test suite from every earlier milestone
   passes, unmodified. A test may be changed only when this plan changed the
   behaviour it checks, and the commit message must say so. Never skip, delete
   or weaken a test to get to green.
4. **New behaviour is tested.** Every acceptance check listed in the milestone
   has an automated test. PHP feature tests for server behaviour; a Playwright
   test for each user journey named in the acceptance list.
5. **Budgets hold.** The budget tests pass.
6. **Accessible.** Each new screen works by keyboard alone, has visible focus,
   labelled controls, and passes an automated axe check with no serious or
   critical findings. It respects reduced-motion and data saver.
7. **Phone first.** Each new screen is checked at 360 px and 1280 px wide, in
   light and dark, and screenshots are attached to the pull request.
8. **Translatable.** No user-facing string is hard-coded in a Blade file,
   controller or script.
9. **Content rules obeyed.** See section 1.
10. **Migrations are forward-only and safe.** Never edit a migration that has
    shipped in an earlier milestone. A fresh install and an upgrade from the
    previous milestone's database must both work; CI tests both.
11. **Documented.** Update the status table above, add any decision made to
    `docs/DECISIONS.md` (one line each: date, decision, reason), and add a
    plain-language entry to `CHANGELOG.md`.
12. **Report honestly.** The final message lists what was built, what was
    checked and how, and anything not done or not verified.

If something in the milestone cannot be done as written, stop and say so. Do not
substitute a different design.

---

## 4. Shared designs

### Data model

Table names are fixed; add columns as milestones need them.

| Table | Purpose | Introduced |
|-------|---------|-----------|
| `settings` | Key/value: family name, accent, default time zone, data-saver default, setup-complete flag | 2 |
| `homes` | A household: display name, city label, latitude, longitude, IANA time zone, roof colour, sort order | 3 |
| `people` | Name, avatar, role (`steward`, `adult`, `child`), `home_id`, `guardian_id`, birth year (optional), PIN hash, active flag | 3 |
| `invitations` | Single-use token hash, `person_id`, expiry, used-at | 3 |
| `devices` | Remembered browser for an adult: token hash, last seen | 3 |
| `games` | Catalogue entry: slug, title, description, shelf, type (`classic`, `quiz`, `article`), minimum age, players text, published flag, path for classics | 4 |
| `packs` | A quiz: title, shelf, cover, seconds per question, author, status (`draft`, `pending`, `approved`, `rejected`), approved-by, starter flag | 5 |
| `questions` | Belongs to a pack: text, up to four answers, correct index, reference fields, order | 5 |
| `sermons` | Catalogue from the sermon library: code, title, date as written, parsed date, location, building | 5 |
| `sermon_paragraphs` | Optional full text: sermon, paragraph number, text. Empty unless the steward installs the library text | 5 |
| `live_games` | Code, pack, host, state, current question, started-at for the current question | 6 |
| `live_players` | Person in a live game: score, streak, connected flag | 6 |
| `live_answers` | Player, question, choice, elapsed milliseconds, points | 6 |
| `game_nights` | Title, start instant (UTC), repeat rule, pack (optional), created-by | 7 |
| `scores` | Person, game, points, played-at, source (`live`, `classic`) | 8 |
| `badges`, `badge_person` | Badge definitions and awards | 8 |
| `notes` | From person, to home, text or phrase key, read-at | 9 |
| `articles` | Discover entry: title, shelf, topic, body, reference fields, status, approved-by | 10 |

Reference fields on `questions` and `articles`: `ref_scripture` (text, for
example "Daniel 6:16"), `sermon_id`, `ref_paragraph` (number), and `quote`
(optional word-for-word text of that paragraph or part of it).

Review fields on `packs`, `questions`, `articles` and `games`: `origin`
(`starter` or `family`), `review_state` (`unreviewed`, `reviewed`, `flagged`),
`reviewed_by`, `reviewed_at`. A `flags` table records who flagged what, why,
and how it was resolved.

### The sermon library

- The catalogue (code, title, date, location, building for every sermon) is
  small and is seeded on every install from a copy of the library's metadata
  kept in this repository under `database/data/`, with the library's licence
  and credits beside it.
- The full text is about 100 MB and is not bundled. A steward installs it from
  the steward screens, either by uploading the library archive or by a
  one-time download of the pinned commit made by the server. It is stored in
  `sermon_paragraphs` with a full-text index. The platform works without it.
- Quotation is always exact. A quote is stored as a copy of the paragraph text
  (or a continuous part of it) at the time of quoting, and is shown with the
  sermon title, code and paragraph number. The interface offers no way to
  alter quoted text other than choosing where it starts and ends.
- Starter Message content carries its own stored quotes, so it works on
  installs that never download the full text. A script,
  `scripts/verify-quotes`, fetches the pinned library commit and fails if any
  stored quote is not found word for word in the paragraph it cites. CI runs
  it whenever content files change, and it must pass before any milestone that
  adds Message content is called done.
- A Credits page, linked from every page footer, names Voice of God
  Recordings, the sermon library and its CC BY-NC 4.0 licence, the
  branham-player golden dataset, and the King James Version.

### Live quiz protocol

- The server owns the game. States: `lobby`, `question`, `reveal`, `board`,
  `finished`.
- Join: `POST /live/join` with the six-digit code. Codes are unique among
  unfinished games and expire two hours after creation.
- One presence channel per game on Reverb carries state changes only. A state
  message for a question holds the question text, the answer texts and the
  duration, and must be under 1 KB.
- Answers go by ordinary `POST`, not over the socket, so a flaky socket never
  loses an answer. The client sends its choice and the milliseconds it measured
  between showing the question and the tap.
- Fair timing: the server accepts the client's elapsed time when it is
  plausible (not negative, not longer than the question duration, and the
  answer arrived within the duration plus an eight-second grace). Otherwise it
  uses its own arrival time. Points: 500 for a correct answer plus up to 500
  for speed, plus 100 per consecutive correct answer after the first, capped
  at 300.
- `GET /live/{code}/state` returns the whole current state for a player. Every
  client calls it on load and on reconnect, and polls it every three seconds
  whenever the socket is down. A player who drops and returns keeps their
  score.
- The host advances the game. If the host is absent for 30 seconds the server
  advances automatically.

### The existing games

The 31 games stay as static pages. They move to `public/classic/` unchanged
except for their link back to the home page. From Milestone 8 a small shared
script reports finished games to the platform when the player is signed in; the
games must keep working with no network and no sign-in exactly as they do now.

---

## 5. Milestones

Each milestone is sized to be completed in one working session and leaves the
product deployable.

### Milestone 1: Foundation and deployment

**Goal.** A Laravel application in this repository that deploys on Coolify and
serves the existing site unchanged, with tests and CI in place.

**Build.**
- Create the Laravel application at the repository root. Record versions in a
  new `docs/DECISIONS.md`.
- Move the 31 game pages, the three age pages, `family.css`, `family.js`,
  `404.html` and `assets/` to `public/classic/`. Move `index.html` and
  `platform.html` to `docs/prototype/` and fix their relative links so they
  still open from the folder.
- Route `/` to a temporary page that serves the prototype landing page content,
  with its links pointing at `/classic/...`.
- Update `scripts/build.mjs` so the Cloudflare Pages build still produces the
  same static site from the new locations. Update `README.md` and
  `DEPLOYMENT.md`.
- `Dockerfile`, `docker-compose.yml`, process supervisor config, health
  endpoint at `/up`, entrypoint that runs migrations. SQLite file and uploads
  on a named volume.
- Pest and Playwright set up with one passing test each. GitHub Actions
  workflow: PHP tests on SQLite and PostgreSQL, Playwright smoke test, and a
  test that the Docker image builds and answers `/up`.
- `CHANGELOG.md`, and `docs/INSTALL.md` started with the Coolify steps.

**Acceptance.**
- `docker compose up` on a clean machine gives a working site at
  `localhost` with every existing game reachable and playable.
- Every one of the 31 games loads with no console errors (Playwright loops over
  them).
- `node scripts/build.mjs` still produces a working static site.
- CI is green.

**Not in this milestone.** Any new feature, any redesign, sign-in, database
tables beyond Laravel's defaults.

### Milestone 2: Design system, settings and first-run setup

**Goal.** The platform's look and shell exist as real pages, and a new install
introduces itself.

**Build.**
- Port the prototype's design tokens, light and dark themes, four accent themes
  and components (buttons, cards, chips, tabs, forms, toasts, night panels,
  woven band) into one stylesheet for family-facing pages.
- App layout: top bar, side rail on wide screens, bottom bar on phones, skip
  link, live region for announcements. Navigation entries: Home, Play, Village,
  Studio, League. Screens not yet built show a short "coming soon" panel.
- `settings` table and a typed settings service with caching.
- First-run setup at `/setup`, available only until setup is complete: family
  name, accent, default time zone, and the first steward's name, avatar and
  PIN. Completing it signs that steward in.
- Filament at `/steward` with a Settings page covering the same fields.
- The public landing page at `/` rebuilt from the prototype's `index.html`,
  reading the family name and accent from settings. The globe shows no cities
  until homes exist (Milestone 3).
- Budget tests, axe tests and the translation check (a test that fails on
  hard-coded strings in Blade files) added to CI.

**Acceptance.**
- A fresh install redirects every route to `/setup`; after setup, `/setup`
  returns 404.
- Changing the family name or accent in the steward screens changes every page
  on the next load, with no deploy.
- Landing page and shell match the prototype at 360 px and 1280 px in light and
  dark.
- Budgets pass.

**Not in this milestone.** Invitations, other people, homes, any game feature.

### Milestone 3: People, homes, invitations and sign-in

**Goal.** A family can be added and can get in.

**Build.**
- `homes`, `people`, `invitations`, `devices` tables.
- Steward screens: add, edit, deactivate people and homes. Adding a home takes
  a display name, a city label, a time zone chosen from a searchable list, and
  a position chosen by typing coordinates or tapping a simple map; a bundled
  list of major cities offers one-tap fill. No external geocoding service.
- Invitations: the steward creates a personal link for an adult and shares it
  themselves (copy button and a WhatsApp share link). Links are single-use and
  expire after 14 days. Opening one lets the adult choose an avatar and a PIN.
- Sign-in on a remembered device: "Who's playing?" grid as in the prototype.
  Adults enter their PIN; children under a signed-in guardian just tap. Five
  wrong PINs locks that person for 15 minutes. PINs are hashed.
- An adult can add and edit their own children's profiles.
- A steward can reset a PIN by issuing a new invitation link.
- Middleware and policies for the three roles. Every later route declares the
  role it needs.
- The landing page globe and clocks now read from `homes`.

**Acceptance.**
- Journey test: steward invites an adult; adult opens the link, sets a PIN,
  lands on Home; adds a child; the child can be chosen on that device without a
  PIN and cannot reach any adult or steward screen.
- An expired or used link shows a friendly page and no access.
- Rate limiting and lockout are tested.
- No route other than `/`, `/setup`, invitation links and `/up` is reachable
  signed out.

**Not in this milestone.** Email, phone numbers, passwords, profile photos
(avatars are chosen from a bundled set).

### Milestone 4: Game library, shelves and the existing games

**Goal.** One place lists every game on its shelf, and the 31 existing games
are part of the platform.

**Build.**
- `games` table and a seeder that registers the 31 existing games with title,
  description, shelf, minimum age and players text taken from the current
  pages.
- Shelf assignment for the seeder: `ark`, `charades`, `who-am-i`, `scramble`,
  `bible`, `pilgrim` go on the Bible shelf. All other games go on the Learning
  shelf. Write the full list to `docs/GAME-AUDIT.md` with one line per game
  saying what it teaches, and flag any game that teaches nothing in particular
  (for example plain Connect Four) for the owner's decision. Flagged games stay
  published on the Learning shelf until the owner decides.
- Play screen as in the prototype, grouped by shelf, with age filter and a
  search box. The Message shelf shows an explanatory empty state.
- Classic games open inside the platform's frame: a slim top bar with the
  family name and a way back, the game page beneath it. The game pages'
  own "All games" links return to the Play screen.
- Steward screens: publish or unpublish a game, change its shelf, description
  and minimum age.
- A child sees only games at or below their age when a birth year is set.

**Acceptance.**
- Every seeded game opens from the Play screen and returns to it.
- Unpublishing a game removes it for everyone but stewards.
- Classic games still work when opened directly and with no network after first
  load.
- `docs/GAME-AUDIT.md` exists and covers all 31 games.

**Not in this milestone.** Changing the content of any existing game, score
saving, quizzes.

### Milestone 5: Quiz packs, references, review and the Studio

**Goal.** Families can write their own quizzes, and Bible and Message quizzes
go through the steward.

**Build.**
- `packs` and `questions` tables with the reference fields.
- Studio screen as in the prototype: quiz name, shelf, cover, seconds per
  question, questions with two to four answers and one correct answer, and
  "where it comes from". Autosaves drafts. Works on a phone.
- `sermons` and `sermon_paragraphs` tables, the catalogue seeder, and the
  steward screen that installs or removes the full text, as described under
  "The sermon library" in section 4. Add the Credits page.
- Reference rules enforced on the server as well as the form: a Bible question
  needs a Scripture reference; a Message question needs a sermon and a
  paragraph number. A structured Scripture picker (book, chapter, verse) is
  provided. A sermon picker searches the catalogue by title, year or code;
  when the full text is installed it shows the chosen paragraph, lets the
  author search the text, and offers "quote this" to attach the exact words.
  Adults and stewards also see a plain link to The Table for looking things
  up; it opens in a new tab and nothing is fetched from it.
- Family-written packs: a pack written by an adult, on any shelf, publishes at
  once and joins the steward's review list as "not yet reviewed". Anything
  written by a child waits for their guardian or a steward. A steward setting,
  off by default, makes family-written Bible and Message packs wait for
  approval instead.
- Review list and flags as in content rule 3: stewards mark items reviewed,
  correct them, or remove them; any adult can flag any item with a short
  reason; flagged items are hidden at once; the steward sees a count on their
  Home.
- A solo "practice" mode to play any visible pack alone, so packs are useful
  before Milestone 6. The reference is shown with every answer.
- Export a pack to a file and import one, so families can pass packs to each
  other.
- Starter packs seeded: at least six Bible packs of six to ten questions each
  following content rule 4, at least six Learning packs, and at least eight
  Message packs of six to ten questions each following content rule 1. Spread
  the Message packs across different sermons and years, keep each question
  answerable by a child of ten from the quote shown, and prefer plain
  narrative passages (what happened, who, where, when) over passages that
  need explaining.
- Write `docs/CONTENT-REVIEW.md`: one line per starter Message question with
  its sermon code, paragraph number and the answer, so the owner can review
  the whole set on paper as well as on screen.
- "Look and feel" and "Back up" tabs of the prototype's Studio are not built
  here; settings live in the steward screens.

**Acceptance.**
- Journey test: an adult writes a Bible pack; others can practise it at once
  and it appears on the steward's review list; with the approval setting on,
  it stays hidden until approved.
- Journey test: an adult flags a starter Message question; it disappears for
  the family; the steward restores it and it returns.
- A Bible or Message question cannot be saved for review without its
  reference, by form or by direct request.
- A child's pack on any shelf needs approval; an adult's does not.
- Export then import reproduces the pack; imported packs arrive "not yet
  reviewed".
- `scripts/verify-quotes` passes: every seeded Message quote matches the
  library word for word at the cited paragraph.
- A test asserts every seeded Message question has a sermon, a paragraph
  number and a quote, and that the catalogue seeder creates sermon records but
  no paragraph text.
- A fresh install shows the Message shelf populated and playable with no
  steward action.
- Installing the library text from a small fixture archive makes paragraphs
  searchable; a quoted paragraph is stored exactly, byte for byte, and shows
  with its title, code and paragraph number in practice mode.
- A Message question cannot be saved with a sermon that is not in the
  catalogue.

**Not in this milestone.** Live multiplayer, images or audio in questions.

### Milestone 6: Live quiz

**Goal.** The family plays a quiz together from different countries.

**Build.**
- `live_games`, `live_players`, `live_answers` and the protocol in section 4.
- Screens as in the prototype: host lobby with the code, join by code from Home
  and from the landing page, countdown, question with timer and four coloured
  shaped answers, locked-in state, reveal with counts and the reference,
  animated scoreboard, reactions, podium.
- Reverb configured in the Docker image and reachable through the same domain.
- Polling fallback and reconnection as specified. A visible but quiet
  "reconnecting" indicator.
- Sounds as in the prototype, off under data saver, with a mute control.
- Only published, unflagged packs can be hosted. Any adult or steward can host; a child can
  host only Learning packs.
- Finished games are pruned after 24 hours by a scheduled task.

**Acceptance.**
- Playwright test with three browser contexts plays a full game to the podium
  and checks scores agree on all three.
- Test: a player goes offline during a question, returns two questions later,
  and has kept their score.
- Test: with WebSockets blocked, a full game still completes by polling.
- Test: the per-question payload is under 1 KB.
- Test: late and implausible answer times are handled as specified.
- A load test script (documented, not run in CI) shows 100 simulated players in
  one game on a 2-CPU, 2 GB machine.

**Not in this milestone.** Team mode, video or voice, question types other than
single choice.

### Milestone 7: Home, globe and game nights

**Goal.** Home becomes the family's front room and game nights are planned
across time zones.

**Build.**
- Home screen as in the prototype: greeting, join box, globe from `homes`,
  next game night with countdown and the start time shown for every home,
  "around the family" with each person's local time and whether it is day,
  evening or night there, and a row of packs to start.
- `game_nights` with steward and adult screens to create one: title, date and
  time entered in the creator's own time zone, optional weekly repeat, optional
  pack. A helper shows the chosen time in every home before saving and warns
  when it falls between 10 pm and 7 am for any home.
- "Remind me": downloads a calendar file, and shows an in-app banner to that
  person from one hour before. At start time the banner becomes a join button
  when the host has opened the lobby.
- A "family moments" feed built from real events: wins, new packs,
  badges (from Milestone 8), notes (from Milestone 9). Children's names appear
  only to signed-in family, as everywhere.

**Acceptance.**
- Times are correct across a daylight-saving change (tests with fixed clocks
  for Lagos, London, New York and Vancouver).
- The globe draws with zero homes, one home and twenty homes without overlap
  errors, and stops animating under data saver and reduced motion.
- Journey test: create a game night, see it on another person's Home in their
  local time, download the calendar file.

**Not in this milestone.** Push notifications, email, SMS.

### Milestone 8: Scores, league, houses and badges

**Goal.** Playing counts for something.

**Build.**
- `scores`, `badges`, `badge_person`.
- Live quiz results write scores. A small shared script, added to the classic
  games with one `<script>` line each, reports a finished game to the platform
  when signed in, and does nothing otherwise. It must not change how any game
  plays or saves.
- League screen as in the prototype: players, houses ranked by average so a
  small home can win, and badges. Seasons of three months, with past seasons
  viewable.
- A starting set of at least eight badges defined in a seeder, each with a
  clear rule and a test.
- Steward setting to hide the league entirely for families who would rather
  not rank children.

**Acceptance.**
- A finished live game updates the league for every player.
- A classic game finished while signed in records a score; the same game
  played from a file with no network behaves exactly as before (Playwright).
- Each badge rule has a test. Hiding the league removes it from navigation and
  from Home.

**Not in this milestone.** Prizes, streak reminders, public sharing.

### Milestone 9: The Village

**Goal.** A small shared world where relatives see each other.

**Build.**
- Village screen as in the prototype, generated from `homes`: one house per
  home laid out automatically for 1 to 24 homes, the Game Hall, lights on where
  it is evening.
- Real presence over Reverb: people on the Village screen appear as their
  avatar and their movement is shared, throttled to at most four small messages
  a second per person. Falls back to showing who is online without movement
  when the socket is down.
- Knock: sends a wave to everyone in that home who is online, and leaves a
  marker for those who are not. Notes: adults write up to 280 characters;
  children choose from a steward-editable list of ready-made phrases.
- `notes` table, unread indicator on Home, and a simple inbox per home.
- A steward can remove any note. Notes are visible only to the family.
- Full keyboard and screen reader path: a list of places and people that does
  everything the picture does.

**Acceptance.**
- Playwright test with two contexts: each sees the other move; a knock from one
  appears for the other.
- A child cannot send free text by form or by direct request.
- The layout test covers 1, 2, 10 and 24 homes with no overlapping houses or
  labels at 360 px and 1280 px.

**Not in this milestone.** Building or decorating houses, mini-games inside the
village, voice.

### Milestone 10: Discover, the family encyclopedia

**Goal.** A browsable library of short articles on all three shelves, each
with a quiz, in the spirit of the encyclopedias families used to own.

**Build.**
- `articles` table, with the same shelves, references and review rules as
  packs.
- Discover screen: browse by shelf and topic, search, an article page with
  large readable type, an optional "read aloud" button using the browser's own
  speech, and a linked quiz pack.
- Article editor in the Studio for adults: title, topic, text with simple
  formatting, references, one optional image uploaded and stored on the
  install (resized on upload to keep pages light).
- A Bible timeline and a world atlas view that place articles in time and on
  the globe when the author gives a date or a place.
- Starter Learning articles seeded: at least twenty across geography, science,
  numbers, history and language, each factual, each with a linked quiz. Bible
  starter articles follow content rule 4.
- Starter Message articles seeded: at least ten, each built from word-for-word
  quotes with their references and the plain facts of the sermon (title, date,
  place), with a linked quiz, following content rule 1. Add them to
  `docs/CONTENT-REVIEW.md`.
- Message articles use the same sermon picker and exact-quotation rules as
  Message questions.

**Acceptance.**
- Journey test: adult writes a Learning article with a quiz; it appears in
  Discover; a child reads it and plays the quiz.
- Message and Bible articles follow the same reference, review and flag tests
  as packs, and `scripts/verify-quotes` covers their quotes.
- Article pages meet the budgets, with images lazy-loaded and absent under
  data saver until tapped.

**Not in this milestone.** Video, comments, importing from outside sources.

### Milestone 11: New Bible and Message games

**Goal.** Games made for this platform that draw directly on Scripture and on
the sermons, beyond quizzes.

**Build.** Each game is a self-contained page in the style of the existing
ones, registered in `games`, playable alone or passed around, reporting scores
like the classics. Each draws its content from data, so stewards can review it
and families can extend it.
- **Finish the quote** (Message): a quoted sentence with one word missing and
  four choices. The full quote and its reference are shown after each turn.
- **Which sermon?** (Message): a short quote and four sermon titles. Shown
  afterwards with date and place.
- **Where was it preached?** (Message): a sermon title and date; place it on
  the globe or choose from four places. Uses catalogue facts only.
- **Sermon timeline** (Message): put five sermons in the order they were
  preached. Uses catalogue facts only.
- **Verse builder** (Bible): rebuild a KJV verse from shuffled words, with
  three difficulty levels.
- **Bible journeys** (Bible): follow a journey on a simple map (for example
  the Exodus or Paul's voyages) answering a factual question at each stop,
  each with its reference.
- At least 40 items seeded for each Message game and each Bible game,
  following content rules 1 and 4. Add the Message items to
  `docs/CONTENT-REVIEW.md`. Each item is reviewable and flaggable one by one.
- A steward screen to add, edit and remove items for each game with the same
  sermon and Scripture pickers as the Studio.

**Acceptance.**
- Each game is playable start to finish by touch and by keyboard, at 360 px
  and 1280 px, and offline after first load.
- `scripts/verify-quotes` passes for every Message item.
- Catalogue-only games are tested against the catalogue: every title, date
  and place shown matches the sermon record.
- A flagged item no longer appears in its game.
- A finished game records a score.

**Not in this milestone.** Multiplayer versions of these games, audio of
sermons, any game that needs the full library text installed.

### Milestone 12: Offline, data saver, translation and accessibility pass

**Goal.** The platform is dependable on poor connections and ready for other
languages.

**Build.**
- Installable web app: manifest, icons, and a service worker that caches the
  shell, styles, scripts, fonts and the classic games after first use. Play of
  classic games and practice of already-opened packs works offline. Scores
  made offline are queued and sent when the connection returns.
- A clear offline indicator, and friendly offline pages for things that need
  the network.
- Data saver, per person and per device: no animation, no sounds, no images
  until asked, globe drawn still. On by default when the browser reports a
  save-data preference or a 2G connection.
- Translation audit: every string in translation files, including JavaScript
  strings, dates, numbers and plurals. A pseudo-locale test proves no string is
  missed and no layout breaks with text 40% longer. A language picker appears
  only when more than one language is installed. `docs/TRANSLATING.md`
  explains how to add a language.
- Accessibility audit of every screen with keyboard, a screen reader and 200%
  zoom; fix what is found and list the results in `docs/ACCESSIBILITY.md`.

**Acceptance.**
- Playwright test: load, go offline, play a classic game and a practice quiz,
  come back online, score arrives.
- Throttled to slow 3G, Home is usable within five seconds on first visit and
  two on later visits.
- Pseudo-locale test passes on every route.
- No serious or critical axe findings on any route.

**Not in this milestone.** Translating into any actual second language.

### Milestone 13: Self-host packaging and release 1.0

**Goal.** Setting up a new family is a short, repeatable job that needs no
programmer afterwards.

**Build.**
- Versioned Docker image published from CI on a tagged release. The compose
  file pins a version and documents how to move to the next.
- `docs/INSTALL.md` completed in plain language with screenshots: creating the
  service in Coolify, pointing a domain at it, first-run setup, inviting the
  family. A second path for a plain server with Docker.
- Backup and restore: a steward button that downloads one archive holding the
  database and uploads; a scheduled nightly backup kept on the volume with
  seven days of history; a documented restore command; a test that restores a
  backup into a fresh install.
- Update safety: on start, the app takes a backup before running migrations
  and refuses to start on a database newer than the code.
- A demo mode switch for presentations that fills an empty install with the
  sample family from the prototype and removes it again cleanly.
- A steward "health" page: version, last backup, disk space, whether the live
  connection is working.
- Security review: headers and content security policy, rate limits, session
  and cookie settings, dependency audit, and the checks in content rule 6
  verified by test.
- Retire the Cloudflare Pages static build once the owner confirms the new
  site is live, and remove the pieces that only served it.
- Tag 1.0.0.

**Acceptance.**
- Following `docs/INSTALL.md` exactly on a clean server produces a working
  family site at a real domain; record the run.
- Upgrade test: a database from each earlier milestone's schema upgrades to
  1.0 without loss.
- Backup then restore into a fresh install reproduces people, homes, packs,
  scores and notes.
- Demo mode on, then off, leaves an empty install.

**Not in this milestone.** Any multi-family hosting console, billing, or
automatic updates.

---

## 6. After 1.0 (not scheduled)

Ideas kept here so they are not lost and not built early: team mode for live
quizzes; a sermon reader and search for the installed library text;
memory-verse of the week with gentle spaced practice; family history
recordings by grandparents; printable activity sheets; a second language;
decorating houses in the Village; a simple game-template builder beyond
quizzes; an optional console for the owner to see the health of every family
install they look after.

## 7. Open questions for the owner

None of these block a milestone. Each has a default that agents use until told
otherwise.

| Question | Default | Affects |
|----------|---------|---------|
| Licence: open source, source-available, or private? | No licence file; private. | 13 |
| Product name for other families: keep "Family Fun"? | Keep it; the family name is shown beside it. | 2, 13 |
| Should plain games with no teaching purpose (for example Connect Four) stay? | Stay on the Learning shelf until decided. | 4 |
| The sermon library is licensed for non-commercial use (CC BY-NC 4.0). Will families ever be charged for Family Fun or for setting it up? | Assume no charge. If that changes, stop and ask before shipping anything that includes the library. | 5, 13 |
| Is the league wanted for young children? | On, with a steward switch to hide it. | 8 |
| Should family-written Bible and Message quizzes wait for a steward before showing? | No: they publish at once and are reviewed after, with a steward switch to require approval. | 5 |

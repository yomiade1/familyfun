# Accessibility audit (Milestone 12)

Every screen of the platform was checked on 2026-11-29: the family pages,
the game frame and the Bible and Message games, the sign-in pages, the
offline page, and every steward screen. This file lists how, what was found
and what was done about it.

## How each screen was checked

| Check | How | Where it runs |
|-------|-----|---------------|
| Automated rules | axe-core 4.10 on every route, light at 1280 px and dark at 360 px; no serious or critical findings allowed | `tests/Browser/offline.spec.js` "no serious or critical axe findings on any route" |
| Keyboard | On every route, the first twelve stops of the Tab key must each show where focus is (an outline or a ring); the journeys of earlier milestones are also played by keyboard alone | `offline.spec.js` "every route works by keyboard…", and each milestone's own keyboard tests |
| 200% zoom | Every route at 640 by 450 px (a 1280 px screen zoomed to 200%): nothing may scroll sideways, and no button, label, tag or heading may cut its words off | same test |
| Longer words | Every route in the pseudo-locale (text 40% longer) at 360 px: nothing scrolls sideways or is cut off | `offline.spec.js` "in the pseudo-locale…" |
| Phone fit and targets | 320 px with no sideways scrolling, and 44 px touch targets, on every family screen | `quality.spec.js` and each milestone's own tests |
| Screen reader | Read through the accessibility tree (names, roles, headings, landmarks and live regions) that axe and Playwright's role locators use; every journey test finds its controls by their accessible names | all browser tests |

**Not done:** no one has yet listened to the platform with a real screen
reader (NVDA, JAWS, VoiceOver or TalkBack). This sandbox has none. The
accessibility tree checks above catch missing names and roles, but not
everything a person hears, such as wording that is confusing when read out of
order. A pass with VoiceOver on an iPhone and TalkBack on an Android phone
is recommended before 1.0.

## Routes covered

Family pages: `/`, `/home`, `/play`, a classic game in its frame
(`/play/ark`), a Bible and Message game in its frame and on its own
(`/play/verse-builder`, `/games/verse-builder`), a quiz page, its practice,
`/studio`, the quiz editor, a live game's lobby, `/nights`, `/nights/new`,
a game night's edit page, `/credits`, `/league`, `/village`, the Village
inbox and note form, `/discover`, its timeline and atlas, an article, the
article editor, the game-item editor (new and edit), `/children`,
`/children/new`, `/offline` and `/who`.

Steward screens: Settings, People (list, add, edit, personal link), Homes
(list, add, edit), Games (list, edit), Review (list, a quiz), Review articles
(list, an article), Game items, Game nights, Notes and the Sermon library.

Setup, invitation links and the PIN page are checked by their own
milestones' tests (`setup.spec.js`, `people.spec.js`).

## What was found and fixed

| Where | Found | Fixed |
|-------|-------|-------|
| Quiz editor (Studio) | At 200% zoom the four answer boxes pushed the page wider than the screen, so it scrolled sideways. | The answer grid's columns may now shrink below the boxes' natural width (`public/app/app.css`, `.ans`). |
| Steward screens: tables and details | Filament's grey "nothing here" text ("Any age", "Nobody has flagged this quiz.") was 2.6:1 on white and 3.7:1 on dark, below WCAG AA. | Darker grey in light mode, lighter in dark (`public/app/steward.css`). |
| Steward screens: buttons in dark mode | Buttons in the family's accent colour used a light shade with white words (4.4:1 for the Berry accent). | Dark mode now uses a deeper shade of the accent; checked with all four accents. |
| Steward screens: side menu | Focus on a menu item showed only as a faint background change. | A clear 3 px ring in the accent colour on every side-menu item, top-bar control, table row link and tab. |
| Steward screens: Settings | The Village phrases list had a hidden label taken from its field name, not the translation files. | Labelled from the translation files. |
| Steward screens: language | The steward screens ignored the language chosen on the browser. | They now follow it like every other page. |
| Data saver on slow phones | The heading font was fetched before the stylesheet even under data saver, slowing the first paint on 2G and 3G. | Under data saver the font now waits behind the stylesheet. |

## Found and left as it is

- **Dates written by the date library.** Month and day names and "4
  minutes ago" come from Carbon and the browser's `Intl`, which speak most
  languages already; they are not in our translation files on purpose
  (`docs/TRANSLATING.md`).
- **The classic games** (`public/classic/`) are kept as the self-contained
  pages they are (build plan, section 4). Earlier milestones checked that
  they load without errors and work offline; their own accessibility was
  not changed here.
- **The design prototype** at `/platform` is kept unchanged as a reference
  and is not part of the audit.

## Keeping it this way

The tests above run in CI on every change. A new screen is covered by
adding its address to `everyRoute()` in `tests/Browser/offline.spec.js`;
`tests/Feature/PseudoLocaleTest.php` fails if a page exists that no test
opens.

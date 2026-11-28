# Changelog

Plain-language notes on what changed for the family, newest first.

## Milestone 4: Game library, shelves and the existing games (2026-11-28)

- **Play** now lists every game on its shelf: the Bible, the Message and
  Learning. Search by name or subject, or choose the youngest player's age to
  see only games that suit them. The Message shelf explains that its quizzes
  and games are on their way.
- Games open inside Family Fun, under a slim bar with the family's name and
  an **All games** button. The games themselves have not changed, and their
  own "All games" links now lead back to Play.
- Children whose birth year is set see only the games for their age.
- Stewards have a new **Games** screen: publish or hide a game, move it to
  another shelf, and change its description and minimum age.
- [docs/GAME-AUDIT.md](docs/GAME-AUDIT.md) lists every game with what it
  teaches. Plain Connect Four is flagged for the owner to decide whether it
  stays; until then it stays on Learning.

## Milestone 3: People, homes, invitations and sign-in (2026-11-28)

- Stewards can now add the family's homes. Pick a nearby city to fill in the
  details, type the position, or tap a small map of the whole world. Each home's city appears on
  the globe and clocks on the home page.
- Stewards add people and make each adult a personal link to share by copying
  it or through WhatsApp. The link works once and lasts 14 days. Opening it,
  the adult picks a picture and a PIN and is in.
- "Who's playing?": on a device that knows you, tap your picture and type
  your PIN. Children just tap their picture while the grown-up who looks after
  them is signed in, and they cannot open grown-up or steward screens.
- Five wrong PINs pause that person for 15 minutes. A forgotten PIN is fixed
  with a new personal link.
- Grown-ups add and change their own children from **Your children** on Home.
- Tap your picture at the top of any page to change who is playing or to sign
  out.
- The design preview at `/platform` is now for signed-in family only. Nothing
  but the home page and personal links can be opened without signing in.

## Milestone 2: Design system, settings and first-run setup (2026-11-28)

- A new site now introduces itself: the first visit leads to a short setup
  form for the family name, its colours, its main time zone, and the first
  steward's name, picture and PIN. Finishing it signs the steward in.
- The family space has its frame: a bar at the top, a menu down the side on
  computers and along the bottom on phones, with Home, Play, Village, Studio
  and League. Parts not built yet say "coming soon".
- The home page is rebuilt on the platform and shows the family's own name
  and colours. The globe is there, with no cities until homes are added.
- Stewards have their own screens at `/steward`, where the family name,
  colours, time zone and data-saver default can be changed at any time, with
  no programmer needed.
- A data saver switch at the top turns animation off on that device.
- Behind the scenes: automatic checks that pages stay small enough for slow
  connections, that every screen works by keyboard and passes an
  accessibility check in light and dark, and that every word on screen comes
  from the translation files.

## Milestone 1: Foundation and deployment (2026-11-28)

- Family Fun can now run as its own website on a server, from one Docker
  image, as well as on Cloudflare Pages. Nothing looks different yet: the same
  home page and all 31 games are there.
- The games now live at addresses starting with `/classic/` on the new server,
  for example `/classic/ark.html`. Old links such as `/ark.html` still work and
  forward to the new address.
- The games themselves are unchanged and still work opened straight from a
  file, with no internet connection.
- Behind the scenes: automatic tests check that every game opens without
  errors, on the new server, inside the Docker image and on the static site.
- New guide: [docs/INSTALL.md](docs/INSTALL.md) explains how to set the site up
  on Coolify.

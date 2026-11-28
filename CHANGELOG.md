# Changelog

Plain-language notes on what changed for the family, newest first.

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

# Changelog

Plain-language notes on what changed for the family, newest first.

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

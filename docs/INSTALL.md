# Installing Family Fun

This guide sets up one family's Family Fun site. Each family gets its own copy
with its own database and its own web address. Nothing is shared between
families. After this guide, everything about the family (its name, colours,
homes, people, game nights and content) is done on the site's own screens;
nobody needs to edit a file or run a command again, except to restore a
backup.

There are two ways to run it:

- **[On Coolify](#on-coolify)**, a free control panel for your own server.
  This is how the owner runs sites for families.
- **[On a plain server with Docker](#on-a-plain-server-with-docker)**, for
  someone comfortable typing a few commands.

Then, either way: [first-run setup](#first-run-setup), [inviting the
family](#inviting-the-family), and [looking after the site](#looking-after-the-site)
(backups, updates, the Health page).

> **Status (Milestone 13, release 1.0.0).** Every step on the site itself
> (setup, inviting, backups, Health, demo mode) is tested automatically and
> shown in the screenshots below, which were taken from a real install.
> The image the compose file pins (`ghcr.io/yomiade1/familyfun:1.0.0`) is
> published when the owner tags release 1.0.0; until then use the
> [build-it-yourself](#building-the-image-yourself) step. **The recorded run of
> this guide on a clean server at a real domain is still to be done**; its
> record is at the [end of this guide](#recorded-install-run), waiting to be
> filled in. Coolify's own screens are described in words, not pictures,
> until that run.

## What you need

- A server: a small cloud server (a "VPS") with 1 CPU and 1 GB of memory is
  enough for one family (2 CPU and 2 GB for live games with 100 players).
  It must be able to reach `ghcr.io` to download Family Fun.
- A domain or subdomain for the family, such as `games.example.com`, and
  access to its DNS settings at the company you bought the domain from.
- About 20 minutes.

Nothing else: no separate database server, no email service, no API keys.
The site keeps everything in one folder (a Docker volume) on the server.

## Point the domain at the server

Do this first: it can take a while to take effect.

1. Find your server's public IP address (your server company shows it, for
   example `203.0.113.10`).
2. At your domain company, open the DNS settings for your domain.
3. Add a record: type **A**, name the part before your domain (for
   `games.example.com` that is `games`), value the server's IP address.
   Leave the rest as it is.
4. Wait until `games.example.com` reaches the server. On a computer you can
   check with `ping games.example.com`: it should show the server's address.
   This usually takes minutes, sometimes an hour.

## On Coolify

These steps assume Coolify is installed on the server (see
[coolify.io](https://coolify.io); it installs with one command) and that you
can sign in to it.

1. **Create the service.** In Coolify, open a project (or make one, for
   example "Families"), choose **+ New**, then **Docker Compose Empty**.
2. **Paste the compose file.** Paste the whole of this repository's
   [`docker-compose.yml`](../docker-compose.yml) into the box and choose
   **Save**. Coolify shows one service, `app`.
   (Instead, you can choose **Public Repository** with
   `https://github.com/yomiade1/familyfun`, branch `main`, build pack
   **Docker Compose**: Coolify then reads the same file from the repository.)
3. **Give it its address.** Open the `app` service's settings. In
   **Domains**, type the family's address with `https://`, for example
   `https://games.example.com`, and save. Coolify gets the HTTPS certificate
   itself once the domain points at the server.
4. **Set two variables.** Under **Environment Variables**, add:
   - `FAMILYFUN_URL` = the same address, for example `https://games.example.com`.
   - `FAMILYFUN_PORT` = a free port on the server, for example `8081`.
     Coolify's own proxy already uses port 80, so the container must not
     claim it. Visitors still use the normal address.

   Save. You do not need an application key: the site makes one the first
   time it starts and keeps it in its volume.
5. **Deploy.** Choose **Deploy**. Coolify downloads Family Fun and starts it;
   the first time takes a minute or two. The service turns green ("healthy")
   when it is ready.
6. **Check it.** Open `https://games.example.com/up`. A page saying the
   application is up means it worked. Now go straight on to
   [first-run setup](#first-run-setup).

Using Coolify's terminal: a few rare jobs (restoring a backup, making a link
for a steward who lost every device) need one command typed "in the
container". In Coolify, open the service, then **Terminal**, choose the `app`
container and type the command there.

## On a plain server with Docker

On a server with [Docker](https://docs.docker.com/engine/install/) installed
(Docker Compose comes with it):

1. Make a folder and put the compose file in it:

   ```sh
   mkdir familyfun && cd familyfun
   curl -fsSLO https://raw.githubusercontent.com/yomiade1/familyfun/main/docker-compose.yml
   ```

2. Start it, giving its address:

   ```sh
   FAMILYFUN_URL=https://games.example.com FAMILYFUN_PORT=8081 docker compose up -d
   ```

   To avoid typing these each time, put them in a file named `.env` beside
   `docker-compose.yml`:

   ```sh
   FAMILYFUN_URL=https://games.example.com
   FAMILYFUN_PORT=8081
   ```

   and then just run `docker compose up -d`.

3. **HTTPS.** Family Fun answers plain HTTP on that port. Put a web server
   that handles HTTPS in front of it. The simplest is
   [Caddy](https://caddyserver.com/docs/install), which gets certificates by
   itself; its whole configuration (`/etc/caddy/Caddyfile`) is:

   ```
   games.example.com {
       reverse_proxy 127.0.0.1:8081
   }
   ```

   Then `sudo systemctl reload caddy`. Caddy passes the live game connection
   (WebSockets) through without any more settings. Close port 8081 to the
   outside in the server's firewall, so visitors always come through Caddy.

4. Check `https://games.example.com/up`, then do
   [first-run setup](#first-run-setup).

On your own computer, for trying it out: `docker compose up -d` and open
<http://localhost>.

To stop it: `docker compose down`. The data stays in the `familyfun-data`
volume. `docker compose down -v` **deletes the data**.

### Building the image yourself

Until a release is published (or to run code that is not released yet), build
the image from a copy of this repository instead of downloading it:

```sh
git clone https://github.com/yomiade1/familyfun.git && cd familyfun
docker compose -f docker-compose.yml -f docker-compose.build.yml up -d --build
```

On Coolify, the simplest is to wait for the published release. To build
there anyway, use **Docker Compose Empty** and paste `docker-compose.yml` with
its `image:` line replaced by `build: https://github.com/yomiade1/familyfun.git#main`.

## First-run setup

A new site sends every page to `/setup` until setup is finished. **Do it
straight after deploying, before sharing the address**: until it is done,
whoever opens the site first becomes its steward.

![First-run setup](screenshots/milestone-13/install-setup-1280-light.png)

There you give:

- the family name, shown on every page;
- the colours (Sunrise, Savanna, Ocean or Berry);
- the family's main time zone;
- your own name, picture and a PIN of 4 to 6 digits. You become the first
  **steward**, the person who looks after the site.

Choose **Finish setup**. You are signed in and taken to Home, and `/setup` no
longer exists. Everything you chose can be changed later on the steward
screens at `/steward` (the **Steward** button at the top of every page).

## Inviting the family

On the steward screens (`/steward`):

1. **Homes**: add each household. Choose a city from the list to fill in the
   city label, position and time zone, or type the coordinates, or tap the
   map. The homes appear on the globe, the clocks and in the Village.
2. **People**: add each adult and choose **Personal link**.

   ![A personal link for an adult](screenshots/milestone-13/install-invite-1280-light.png)

   Copy the link, or share it by WhatsApp. It works once and lasts 14 days.
   Opening it lets the adult choose a picture and a PIN, and that phone or
   computer remembers them.
3. Adults add their own children from **Your children** on Home. A child plays
   by tapping their picture on "Who's playing?" on a device where that adult
   is signed in.

A forgotten PIN, or a new phone, needs a new personal link: making one stops
any earlier link working. Five wrong PINs lock a person for 15 minutes.

**If every steward has lost their devices**, the person who runs the server
can make a link for a steward, in the container (Coolify: Terminal; Docker:
`docker compose exec app` before it):

```
php artisan familyfun:steward-link
```

The link uses `FAMILYFUN_URL`, so set that to the site's real address.

## Looking after the site

### Backups

![Backups](screenshots/milestone-13/backups-1280-light.png)

A backup is one `.zip` file holding everything the family has made: people,
homes, quizzes, articles, game items, scores, notes, settings and uploaded
pictures. (The optional sermon text is left out; install it again from
**Sermon library** after a restore.)

- **Every night** at 02:30 UTC the site makes a backup and keeps the last
  seven days of them on its own volume, in `/data/app/backups`.
- **Before every update** it makes one too (see [Updating](#updating)).
- **Any time**, a steward opens **Backups** on the steward screens and
  chooses **Make a backup and download it**. Keep a copy somewhere other than
  the server (a computer or a cloud drive) now and then: a backup on the
  server does not help if the server is lost.
- **Add a backup from this computer** puts a downloaded backup back on the
  server, for example when moving to a new server. It replaces nothing until
  someone restores it.

### Restoring a backup

Restoring replaces everything on the site with what the backup holds. It is
one command, typed in the container, then a restart. The current data is
backed up first, so a restore can itself be undone.

- **Coolify:** open the service, **Terminal**, the `app` container, and type
  (with the name of the backup, as the Backups screen lists it):

  ```
  php artisan familyfun:restore familyfun-20261129-023000-nightly.zip
  ```

  Answer `yes`, then choose **Restart** on the service.

- **Docker:** in the folder with `docker-compose.yml`:

  ```sh
  docker compose exec app php artisan familyfun:restore familyfun-20261129-023000-nightly.zip
  docker compose restart
  ```

  A backup file on your computer can be copied in first:
  `docker compose cp familyfun-20261129-023000-nightly.zip app:/data/app/backups/`.

**Moving to a new server:** install Family Fun on the new server as above,
*skip* first-run setup, put the backup on it (**Add a backup from this
computer** cannot be used before setup, so copy it in with the Docker command
above, or on Coolify do setup with a throwaway name and then use the Backups
screen), restore it and restart. The family, their homes and everything else
come back; everyone signs in again with their PIN on devices the site
remembers.

A backup made by a newer release than the site cannot be restored (update the
site first); one made by an older release is brought up to date as it is
restored.

### Updating

Each release of Family Fun has a version number, such as `1.0.0`
([list of releases](https://github.com/yomiade1/familyfun/releases)). The
compose file names the version the site runs, in the line
`image: "ghcr.io/yomiade1/familyfun:${FAMILYFUN_VERSION:-1.0.0}"`.

To move to a newer release, for example `1.1.0`:

- **Coolify:** add an environment variable `FAMILYFUN_VERSION` = `1.1.0`
  (or change the number in the compose file), then **Redeploy**.
- **Docker:** set `FAMILYFUN_VERSION=1.1.0` in the `.env` file, then

  ```sh
  docker compose pull && docker compose up -d
  ```

On starting, the new release backs up the data (a backup named
`…-before-update.zip`) before it changes the database, then updates it. Read
the release notes first; move one release at a time if they say so.

**Going back.** If something is wrong after an update, set the version back
to the one before and redeploy, then restore the `before-update` backup. A
release refuses to start on a database a newer release has already changed
(it says so in the logs and changes nothing), so going back always means
restoring that backup.

### The Health page

![Health](screenshots/milestone-13/health-1280-light.png)

**Health** on the steward screens shows the version, the last backup, the
free disk space on the data volume, the database, and whether the live game
connection works, checked both from the server and from the browser you are
using. If the browser check fails while the server one works, the proxy in
front of the site is not passing WebSocket connections; live games still
work, more slowly.

### Demo mode

For showing Family Fun to others: on a site with no homes and nobody but its
stewards, **Settings → Demo mode → Fill with the sample family** adds the
sample family from the design (ten people in ten homes around the world, with
scores, notes and a game night). **Remove the sample family** takes all of
it away again and leaves the site as it was. Use it on a site set up for
presenting, not on the family's real one.

![The Village with the sample family](screenshots/milestone-13/demo-village-1280-light.png)

## Settings you may set

| Variable | What it does | Default |
|----------|--------------|---------|
| `FAMILYFUN_URL` | The site's public address | `http://localhost` |
| `FAMILYFUN_PORT` | The port on the server the site is published on | `80` |
| `FAMILYFUN_VERSION` | The release to run | the one in `docker-compose.yml` |
| `FAMILYFUN_APP_KEY` | A fixed application key, if you want to set one yourself | made on first start and kept in the volume |

Everything about the family itself is set on the site's own screens.

## What runs inside

One container runs the web server (nginx and PHP), a background worker for
queued jobs, the scheduler (nightly backups, tidying finished live games) and
the live quiz's connection server (Laravel Reverb), kept running by
supervisord. The live connection is reached through the same address as the
site, at `/live-socket/`, so nothing else needs opening. If a network blocks
it, live games still work; phones simply ask the site every three seconds
instead. On every start it checks the database is not newer than itself,
backs up if there is anything to update, updates the database, then serves
pages. A health check at `/up` tells Coolify or Docker whether the site is
working.

All of the family's data lives in the Docker volume `familyfun-data`: the
database, uploads, backups and the site's keys. Redeploying or updating keeps
the volume. Deleting the service in Coolify together with its volumes, or
`docker compose down -v`, deletes the data.

## The sermon text (optional)

Family Fun works without it, and its starter Message quizzes carry their own
quotes. To let the Studio show sermon paragraphs and attach exact quotes, a
steward opens **Sermon library** in the steward screens and either:

- presses **Download the text**: the server downloads the sermon library
  once, at the exact version Family Fun uses, from `codeload.github.com`
  (about 35 MB), or
- uploads the library archive (.zip or .tar.gz, up to 300 MB), for a server
  that cannot reach GitHub.

Installing runs in the background and takes a few minutes. It adds about
160 MB to the database on the data volume.

## Recorded install run

Acceptance for release 1.0 asks for this guide to be followed exactly, on a
clean server, giving a working family site at a real domain, and for that run
to be recorded here. **That run has not been done yet**: it needs a real
server and domain, which the automated build could not use. What has been
checked automatically, on every change, is listed under "Checked
automatically" below. Whoever does the run fills in this record, adds the
Coolify screenshots to `docs/screenshots/milestone-13/`, and fixes this guide
wherever it was wrong.

```
Date:
Who:
Path followed:            Coolify / plain server with Docker
Server:                   (provider, size, operating system)
Coolify version:          (if used)
Family Fun version:       1.0.0
Domain:                   (for example games.example.com)

Step                                   Result (ok / problem)   Notes
Point the domain at the server
Create the service / start it
Address and variables
Deploy; /up answers
HTTPS certificate issued
First-run setup
Add a home
Invite an adult; link opened on a phone
Adult adds a child; child plays a game
Live quiz on two phones (socket, not polling: Health shows "This browser connected")
Make and download a backup
Restore that backup; restart
Update (change FAMILYFUN_VERSION; redeploy) when a second release exists

Time taken:
Anything in this guide that was wrong or unclear:
```

### Checked automatically

On every change, CI builds the image, starts it with `docker compose`, and
then: completes first-run setup and every family journey in a browser
against it; makes a backup, deletes the volume, starts a fresh install,
restores the backup and checks every table's rows came back; refuses to start
on a database from a newer release; backs up before migrating; and keeps the
data across a restart. The release workflow builds the image the compose file
pins, starts it, checks `/up`, the version and a backup and restore, before
it publishes anything.

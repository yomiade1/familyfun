# Installing Family Fun

This guide sets up one family's Family Fun site. Each family gets its own copy
with its own database and its own web address.

> **Status:** started in Milestone 1. At this stage the site shows the existing
> home page and games; sign-in, people and quizzes arrive in later milestones.
> The Coolify steps below follow Coolify's usual Docker Compose flow but have
> not yet been run on a real Coolify server; Milestone 13 completes this guide
> with a recorded run and screenshots.

## What you need

- A server with [Coolify](https://coolify.io) installed, or any computer with
  Docker and Docker Compose.
- 1 CPU and 1 GB of memory is enough for one family.
- A domain or subdomain for the family, such as `games.example.com`, if the
  site will be on the internet.

Nothing else: no separate database server, no Redis, no email service, no API
keys. The site keeps everything in one folder (a Docker volume) on the server.

## On Coolify

1. In Coolify, open your project and choose **+ New** then **Resource**.
2. Choose the Git source that holds this repository (a public repository, or
   the GitHub App for a private one) and select the repository and branch
   `main`.
3. For **Build Pack**, choose **Docker Compose**. Leave the compose file as
   `/docker-compose.yml`.
4. Coolify reads the file and shows one service, `app`. In its settings, set
   **Domains** to the family's address with `https://`, for example
   `https://games.example.com`. The app listens on port 80 inside the
   container.
5. Under **Environment Variables**, add:
   - `FAMILYFUN_URL` = the same address, for example `https://games.example.com`.
   - `FAMILYFUN_PORT` = a free port on the server, for example `8081`. Coolify's
     own proxy already uses port 80 on the server, so the container must not
     claim it. Visitors still use the normal address; Coolify forwards to the
     container.
   You do not need to set an application key. The site makes one the first
   time it starts and keeps it in its volume.
6. Point the domain at the server: at your domain provider, add an `A` record
   for the address pointing to the server's IP address.
7. Choose **Deploy**. The first build takes a few minutes.
8. When it finishes, open `https://<your address>/up`. A page saying the
   application is up means it worked. Then open the home page: it leads to
   first-run setup (see below).

## First-run setup

A new install sends every page to `/setup` until it is finished. There you
give:

- the family name, shown on every page;
- the colours (Sunrise, Savanna, Ocean or Berry);
- the family's main time zone;
- your own name, picture and a PIN of 4 to 6 digits. You become the first
  **steward**, the person who looks after the site.

Choose **Finish setup** and you are signed in and taken to Home. `/setup` then
no longer exists. Everything you chose can be changed later on the steward
screens at `/steward` (the **Steward** button at the top of every page).

Do setup straight after deploying, before sharing the address: until it is
done, whoever opens the site first becomes the steward.

## Inviting the family

On the steward screens (`/steward`):

1. **Homes**: add each household. Choose a city from the list to fill in the
   city label, position and time zone, or type the coordinates, or tap the
   map. The city labels appear on the globe and clocks of the public home page.
2. **People**: add each adult and choose **Personal link**. Copy the link or
   share it by WhatsApp yourself. It works once and lasts 14 days. Opening it
   lets the adult choose a picture and a PIN, and that device remembers them.
3. Adults add their own children from **Your children** on Home. A child plays
   by tapping their picture on "Who's playing?" on a device where that adult
   is signed in.

A forgotten PIN, or a new phone, needs a new personal link: making one stops
any earlier link working. Five wrong PINs lock a person for 15 minutes.

**If every steward has lost their devices**, the person who runs the server
can make a link for a steward (in Coolify, from the app's terminal):

```
php artisan familyfun:steward-link
```

The link uses `FAMILYFUN_URL`, so set that to the site's real address.

### Keeping the family's data

All of the family's data lives in the Docker volume `familyfun-data`
(the database file, uploads and the site's key). Redeploying or updating the
app keeps the volume. Deleting the resource in Coolify with its volumes deletes
the data. Backups from the steward screens arrive in Milestone 13; until then,
Coolify's volume backup or a copy of the volume is the backup.

## On a plain server or your own computer

With Docker installed, in a copy of this repository:

```sh
docker compose up -d
```

Then open <http://localhost>. To use another port, start it with
`FAMILYFUN_PORT=8080 docker compose up -d` and open <http://localhost:8080>.

To stop it: `docker compose down`. The data stays in the `familyfun-data`
volume. `docker compose down -v` also deletes the data.

## What runs inside

One container runs the web server (nginx and PHP), a background worker for
queued jobs, the scheduler, and the live quiz's connection server (Laravel
Reverb), kept running by supervisord. The live connection is reached through
the same address as the site, at `/live-socket/`, so nothing else needs
opening: Coolify's proxy passes it through as it is. If a network blocks it,
live games still work; players' phones simply ask the site every three
seconds instead. On every start
it updates the database to the current version before serving pages. A health
check at `/up` tells Coolify or Docker whether the site is working.

## Settings you may set

| Variable | What it does | Default |
|----------|--------------|---------|
| `FAMILYFUN_URL` | The site's public address | `http://localhost` |
| `FAMILYFUN_PORT` | The port on the server the site is published on | `80` |
| `FAMILYFUN_APP_KEY` | A fixed application key, if you want to set one yourself | made on first start and kept in the volume |

Everything about the family itself (name, colours, people, homes) is set on
the site's own screens, not here.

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

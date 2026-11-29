# Live quiz load test

The plan asks that one live game hold 100 players on a 2-CPU, 2 GB machine.
This test is run by hand against a test install. It is never run in CI and
never against a family's real site: it adds 100 people (deactivated again
afterwards).

## What it does

`scripts/live-load-test.mjs` (Node.js 22 or newer, nothing to install):

1. Signs in each simulated player through their own personal link, as a
   relative would. Sign-ins are spread out (28 a minute by default) to stay
   inside the site's limit on personal links from one address, so 100 players
   take about four minutes to sign in.
2. The first player hosts the chosen quiz; the rest join with the code.
3. Every player opens the live connection (Reverb, through `/live-socket/`),
   signs in to the game's channel and listens, exactly as a phone does.
4. The host starts the game. Each player answers each question by POST at a
   random moment within the time. The host moves on from each answer and
   scoreboard after 2.5 seconds.
5. It prints how long answers took, how long each state change took to reach
   the last player after the first, and every error. It exits with an error
   if anything went wrong.

## Running it

On the test server (or any machine that can reach it):

```sh
# 1. Make 100 people with personal links (inside the container on Docker).
docker compose exec -T app php artisan live:load-test-people 100 | tail -n +2 > links.txt

# 2. Find a quiz's number: open it on the site; it is the number in /packs/N.

# 3. Run the test from a machine with Node.js 22.
node scripts/live-load-test.mjs --links=links.txt --pack=N --url=https://test.example

# 4. Deactivate the test people again.
docker compose exec -T app php artisan live:load-test-people --remove
```

Options: `--url` (the site, default: taken from the links), `--socket` (the
live connection, default: the site's `/live-socket`), `--rate` (sign-ins a
minute, default 28).

To match the plan, run it against a server with 2 CPUs and 2 GB of memory
(for example a small cloud server, or the container started with
`docker compose` and `cpus: 2`, `mem_limit: 2g` added to the `app` service).

## Results

### 2026-11-29, during Milestone 6 (development sandbox, not the target machine)

Not yet run on a real 2-CPU, 2 GB server with the Docker image. This run was
the closest available: the app (PHP's built-in server with 8 workers, as in
the browser tests, not nginx and PHP-FPM) and Reverb were pinned to 2 CPU
cores with `taskset`, with SQLite, and the test script ran on the other two
cores of the same machine (so no real network between them).

```
players: 100, questions: 8, finished with 100 players
answers: 800, took p50 33 ms, p95 47 ms, max 106 ms
state changes reached every player within: p50 2 ms, p95 3 ms (first to last player)
errors: 0
```

All 100 players stayed connected and in the game to the podium, every answer
was accepted, and each state change reached all 100 sockets within a few
milliseconds of the first. Memory was not limited in this run. The run on a
real 2-CPU, 2 GB server, with the Docker image and over a real network, is
still to be done and recorded here.

#!/bin/sh
# Prepares the data volume, runs migrations, then starts the given command.
set -eu
cd /var/www/html

mkdir -p /data/app/public /data/app/private /data/app/backups
[ "${DB_CONNECTION:-sqlite}" = "sqlite" ] && [ ! -f "${DB_DATABASE:-/data/database.sqlite}" ] \
  && touch "${DB_DATABASE:-/data/database.sqlite}"

# The live quiz's socket server and the app share a secret. It is made once
# and kept on the volume unless one is given. This comes first: starting the
# app needs it.
if [ -z "${REVERB_APP_SECRET:-}" ]; then
  if [ ! -s /data/reverb-secret ]; then
    php -r 'echo bin2hex(random_bytes(24));' > /data/reverb-secret.new
    mv /data/reverb-secret.new /data/reverb-secret
    chmod 600 /data/reverb-secret
  fi
  REVERB_APP_SECRET="$(cat /data/reverb-secret)"
  export REVERB_APP_SECRET
fi

# A family should not have to make a key by hand. If none is given, make one
# once and keep it on the volume so sessions survive restarts. It is made
# with plain PHP, without starting the app, and checked before it is used: a
# file that holds anything but a key (an earlier image could leave an error
# message there) is replaced.
valid_key() { grep -Eq '^base64:[A-Za-z0-9+/]{43}=$' "$1" 2>/dev/null; }
if [ -z "${APP_KEY:-}" ]; then
  if ! valid_key /data/app-key; then
    php -r 'echo "base64:".base64_encode(random_bytes(32));' > /data/app-key.new
    valid_key /data/app-key.new
    mv /data/app-key.new /data/app-key
    chmod 600 /data/app-key
  fi
  APP_KEY="$(cat /data/app-key)"
  export APP_KEY
fi

# Update safety (Milestone 13): a database made by a newer release stops the
# start here, before anything touches it; an install with data is backed up
# (to /data/app/backups) before any migration runs.
if ! php artisan familyfun:before-migrate --no-interaction; then
  echo "Family Fun did not start: see the message above. The data has not been changed." >&2
  exit 1
fi
php artisan migrate --force --no-interaction
# Adds what every install needs (the game library) and changes nothing a
# steward has edited, so it is safe on every start.
php artisan db:seed --force --no-interaction
php artisan storage:link --force --no-interaction >/dev/null 2>&1 || true
php artisan optimize --no-interaction

# The web server, queue worker and scheduler run as www-data.
chown -R www-data:www-data /data storage bootstrap/cache

exec "$@"

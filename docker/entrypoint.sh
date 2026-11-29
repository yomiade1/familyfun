#!/bin/sh
# Prepares the data volume, runs migrations, then starts the given command.
set -eu
cd /var/www/html

mkdir -p /data/app/public /data/app/private
[ "${DB_CONNECTION:-sqlite}" = "sqlite" ] && [ ! -f "${DB_DATABASE:-/data/database.sqlite}" ] \
  && touch "${DB_DATABASE:-/data/database.sqlite}"

# A family should not have to make a key by hand. If none is given, make one
# once and keep it on the volume so sessions survive restarts.
if [ -z "${APP_KEY:-}" ]; then
  if [ ! -s /data/app-key ]; then
    php artisan key:generate --show --no-interaction > /data/app-key
    chmod 600 /data/app-key
  fi
  APP_KEY="$(cat /data/app-key)"
  export APP_KEY
fi

# The live quiz's socket server and the app share a secret. Like the key,
# it is made once and kept on the volume unless one is given.
if [ -z "${REVERB_APP_SECRET:-}" ]; then
  if [ ! -s /data/reverb-secret ]; then
    php -r 'echo bin2hex(random_bytes(24));' > /data/reverb-secret
    chmod 600 /data/reverb-secret
  fi
  REVERB_APP_SECRET="$(cat /data/reverb-secret)"
  export REVERB_APP_SECRET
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

#!/bin/sh
# Prepare the application inside the container, then hand the process over to
# Apache. Every step is safe to repeat, so a restart does not duplicate data.
set -eu

cd /var/www/html

# APP_KEY encrypts sessions and signed links. The image carries .env from
# .env.example with the key empty, so the first start writes one and later
# starts keep using it. Set APP_KEY in the environment to pin a key instead.
if ! grep -qE '^APP_KEY=base64:.+' .env; then
    echo "entrypoint: no APP_KEY yet, generating one"
    gosu www-data php artisan key:generate --force --no-interaction
fi

# The database container starts at the same time as this one.
gosu www-data php docker/wait-for-database.php

gosu www-data php artisan migrate --force --no-interaction

if [ "${SEED_DEMO:-true}" = "true" ]; then
    gosu www-data php docker/seed-if-empty.php
fi

# The public disk links through public/storage. Course and trainer photos are
# written to public/uploads directly and do not need the link, but the link is
# part of a normal Laravel install and costs nothing here.
gosu www-data php artisan storage:link --no-interaction >/dev/null 2>&1 || true

exec "$@"

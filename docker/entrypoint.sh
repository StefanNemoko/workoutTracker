#!/bin/sh
# Prepares the database, then starts the server. Stops at the first error.
set -eu

mkdir -p /data/backups

if [ -s /data/database.sqlite ]; then
    # Snapshot before migrating, so an update can be rolled back.
    php artisan backup:run
else
    touch /data/database.sqlite
fi

php artisan migrate --force
php artisan db:seed --class=ExerciseSeeder --force
php artisan optimize

exec "$@"

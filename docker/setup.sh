#!/bin/sh
# Runs before the other containers of compose.yaml: installs what is missing, then stops.
set -e

# Left behind when Vite is stopped abruptly: pages would look for a server that is gone.
rm -f public/hot

composer install --no-interaction --prefer-dist
npm install --no-fund --no-audit

if [ ! -f .env ]; then
    cp .env.example .env
    php artisan key:generate --no-interaction
fi

if [ ! -f database/database.sqlite ]; then
    touch database/database.sqlite
    php artisan migrate --seed --force --no-interaction
else
    php artisan migrate --force --no-interaction
fi

npm run build

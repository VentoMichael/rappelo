# Two images in one file:
#   dev         PHP, Composer, Node and cloudflared, used by compose.yaml. The code stays on your machine.
#   production  only what the app needs to run, with the code inside, used by compose.prod.yaml.

FROM dunglas/frankenphp:1-php8.3-bookworm AS base
WORKDIR /app
RUN install-php-extensions bcmath exif gd gmp intl opcache pcntl zip
COPY docker/php.ini $PHP_INI_DIR/conf.d/rappelo.ini

FROM node:22-bookworm-slim AS node

FROM base AS dev
RUN apt-get update && apt-get install -y --no-install-recommends git unzip && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY --from=cloudflare/cloudflared:latest /usr/local/bin/cloudflared /usr/local/bin/cloudflared
COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s ../lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx \
    && mkdir -p /home/dev && chmod -R 777 /home/dev /data /config
ENV HOME=/home/dev

FROM base AS vendor
RUN apt-get update && apt-get install -y --no-install-recommends unzip && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts \
    && php artisan package:discover \
    && php artisan filament:upgrade

FROM node AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci
COPY --from=vendor /app ./
RUN npm run build

FROM base AS production
RUN mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY --from=vendor --chown=www-data:www-data /app ./
COPY --from=assets --chown=www-data:www-data /app/public/build ./public/build
RUN mkdir -p storage/database && chown -R www-data:www-data storage /data /config
USER www-data
ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr DB_DATABASE=/app/storage/database/database.sqlite
EXPOSE 80 443 443/udp

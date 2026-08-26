# syntax=docker/dockerfile:1

FROM php:8.2-cli-bookworm@sha256:6ca4b01d84082465358c5d541a2bef0edd9d0be494802aeb40f2d7c7a8d73adb AS php-base

ENV COMPOSER_ALLOW_SUPERUSER=1

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git \
        libicu-dev \
        libonig-dev \
        libpq-dev \
        libzip-dev \
        unzip \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        intl \
        mbstring \
        pdo_pgsql \
        pgsql \
        zip \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html


# Development dependencies (Pest, Pint, and other dev tooling) are installed
# here so the default image built by "docker compose up --build" can run
# tests and formatting via "docker compose exec app ..." without extra steps.
FROM php-base AS backend-deps

COPY composer.json composer.lock ./

RUN composer install \
    --no-interaction \
    --prefer-dist \
    --no-scripts \
    --no-autoloader

COPY . .

RUN composer install \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader


# Production dependencies exclude dev tooling. Build a deployable image with
# "docker build --target production".
FROM php-base AS production-deps

COPY composer.json composer.lock ./

RUN composer install \
    --no-interaction \
    --prefer-dist \
    --no-dev \
    --no-scripts \
    --no-autoloader

COPY . .

RUN composer install \
    --no-interaction \
    --prefer-dist \
    --no-dev \
    --optimize-autoloader


FROM node:22-alpine@sha256:c610fcdfb1d5b4740dd70c284ed3cb16bb857e0f7166196e36a5501df7a3aa32 AS frontend

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY --from=production-deps /var/www/html /app

RUN npm run build


FROM php-base AS app

WORKDIR /var/www/html

COPY --from=backend-deps /var/www/html /var/www/html
COPY --from=frontend /app/public/build /var/www/html/public/build

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

RUN chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 8000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]

# --no-reload: artisan serve otherwise strips almost every environment
# variable from the spawned PHP built-in server process whenever a .env
# file exists, keeping only a small hardcoded allowlist (APP_ENV, PATH, ...).
# That would silently wipe out APP_KEY/DB_*/etc. supplied via Docker Compose
# on every request. There is no interactive session here to hot-reload for.
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000", "--no-reload"]


FROM php-base AS production

WORKDIR /var/www/html

COPY --from=production-deps /var/www/html /var/www/html
COPY --from=frontend /app/public/build /var/www/html/public/build

COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

RUN chmod +x /usr/local/bin/entrypoint.sh \
    && mkdir -p \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 8000

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]

# See the comment on the `app` stage's CMD above: --no-reload prevents
# artisan serve from stripping Docker-supplied environment variables from
# the spawned server process.
CMD ["php", "artisan", "serve", "--host=0.0.0.0", "--port=8000", "--no-reload"]

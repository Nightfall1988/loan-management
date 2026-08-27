#!/bin/sh
set -eu

# The project directory is bind-mounted during development. Cached Laravel
# package/provider manifests may therefore have been generated under a different
# PHP/vendor environment. Remove them before bootstrapping Artisan.
rm -f bootstrap/cache/*.php

# Guarantee the container is driven solely by the environment variables
# supplied through Docker Compose. A host-side Laravel .env file (used for
# non-Docker development) or a leftover Vite "hot" file from a previous
# "npm run dev" on the host must never leak into the container and override
# this configuration. An empty .env (rather than a missing one) is left in
# place so Dotenv has a real, readable file to no-op against instead of
# emitting a "failed to open stream" warning on every artisan/test bootstrap.
: > .env
rm -f public/hot

echo "Waiting for PostgreSQL..."

until php -r '
try {
    new PDO(
        sprintf(
            "pgsql:host=%s;port=%s;dbname=%s",
            getenv("DB_HOST"),
            getenv("DB_PORT"),
            getenv("DB_DATABASE")
        ),
        getenv("DB_USERNAME"),
        getenv("DB_PASSWORD"),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    exit(0);
} catch (Throwable $e) {
    exit(1);
}
'; do
    sleep 2
done

echo "PostgreSQL is ready."

echo "Discovering Laravel packages..."
php artisan package:discover --ansi

echo "Running migrations..."
php artisan migrate --force

echo "Seeding database..."
php artisan db:seed --force

echo "Ensuring admin user exists..."
php artisan user:create admin@test.com 'Password123!' --name="Admin User"

# Caching config freezes every env()-backed value (including DB_*) for the
# life of the container. Only do this for production: doing it in dev/test
# would permanently override phpunit.xml's test environment overrides with
# whatever real database this container was started with.
if [ "${APP_ENV:-}" = "production" ]; then
    echo "Caching Laravel configuration..."
    php artisan config:cache
else
    php artisan config:clear
fi

echo "Starting application..."
exec "$@"
#!/bin/sh
set -eu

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

echo "Running migrations..."
php artisan migrate --force

echo "Starting application..."
exec "$@"

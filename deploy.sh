#!/bin/bash
# MELK Real Estate - safe deploy script for cPanel (Vefrix). Run from the project root.
set -e
cd "$(dirname "$0")"

PHP_BIN="${PHP_BIN:-php}"

echo ">>> Pulling latest code..."
git pull origin main

echo ">>> Installing PHP dependencies (no dev)..."
if [ -f "./composer.phar" ]; then
    $PHP_BIN -d memory_limit=-1 ./composer.phar install --no-dev --optimize-autoloader --no-interaction
elif [ -x "/opt/cpanel/composer/bin/composer" ]; then
    $PHP_BIN -d memory_limit=-1 /opt/cpanel/composer/bin/composer install --no-dev --optimize-autoloader --no-interaction
else
    composer install --no-dev --optimize-autoloader --no-interaction
fi

echo ">>> Running additive migrations..."
$PHP_BIN artisan migrate --force

echo ">>> Seeding roles & permissions (idempotent)..."
$PHP_BIN artisan db:seed --class=RolesAndPermissionsSeeder --force

echo ">>> Refreshing caches..."
$PHP_BIN artisan storage:link 2>/dev/null || true
$PHP_BIN artisan optimize:clear
$PHP_BIN artisan config:cache
$PHP_BIN artisan route:cache
$PHP_BIN artisan view:cache

echo ">>> Deploy finished."

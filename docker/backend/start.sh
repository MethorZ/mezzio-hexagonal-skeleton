#!/bin/bash
set -e

echo "🚀 Starting Backend..."

# Create necessary directories
mkdir -p /var/www/html/data/cache
mkdir -p /var/log/php

# Set permissions. Only the development image runs as root; the production image runs as
# www-data and ships these directories with the right owner.
if [ "$(id -u)" -eq 0 ]; then
    chown -R www-data:www-data /var/www/html/data/cache
    chmod -R 775 /var/www/html/data/cache
fi

# Regenerate autoloader to ensure paths are correct for Docker environment
# The autoloader may have been generated from the project root with different paths.
# Production images already contain an optimized autoloader without dev classes.
if [ "${APP_ENV:-development}" != "production" ] && [ -f "/var/www/html/composer.json" ]; then
    echo "🔄 Regenerating autoloader for Docker environment..."
    cd /var/www/html
    if command -v composer >/dev/null 2>&1; then
        composer dump-autoload --optimize --no-interaction || echo "⚠️  Autoloader regeneration failed"
    else
        echo "⚠️  Composer not available, skipping autoloader regeneration"
    fi
fi

# Clear config cache if in development mode
if [ -f "/var/www/html/data/cache/config-cache.php" ]; then
    echo "🗑️  Clearing config cache..."
    rm -f /var/www/html/data/cache/config-cache.php
fi

# Wait for database to be ready
echo "⏳ Waiting for database..."
if [ -z "${DB_PASSWORD:-}" ]; then
    echo "❌ DB_PASSWORD is not set (run ./setup.sh, or set it in .env.prod for production)"
    exit 1
fi
timeout=60
counter=0
# The password goes through the environment, not the command line (visible in ps)
while ! MYSQL_PWD="$DB_PASSWORD" mysql -h"${DB_HOST:-database}" -P"${DB_PORT:-3306}" -u"${DB_USER:-app_user}" --skip-ssl -e "SELECT 1" >/dev/null 2>&1; do
    sleep 2
    counter=$((counter + 2))
    if [ $counter -ge $timeout ]; then
        echo "❌ Database connection timeout"
        exit 1
    fi
done
echo "✅ Database is ready"

# Run database migrations (Doctrine Migrations, when installed). A failed migration stops the
# container: the application must not run against a schema it does not expect.
cd /var/www/html
if [ -x vendor/bin/doctrine-migrations ] && [ -f migrations.php ] && [ -f migrations-db.php ]; then
    echo "🗄️  Running database migrations..."
    if ! vendor/bin/doctrine-migrations migrate --no-interaction --allow-no-migration; then
        echo "❌ Database migrations failed"
        exit 1
    fi
    echo "✅ Migrations completed"
else
    echo "ℹ️  Doctrine Migrations not installed, skipping migrations"
fi

echo "✅ Backend ready!"

# Start supervisord (manages PHP-FPM and Nginx)
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf


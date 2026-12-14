<?php

/**
 * Doctrine Migrations Database Connection Configuration
 *
 * Loaded automatically by vendor/bin/doctrine-migrations from the backend directory.
 * The connection comes from config/autoload/migrations.global.php
 * (doctrine.migrations.connection), which reads DB_HOST, DB_PORT, DB_NAME, DB_USER and DB_PASSWORD.
 */

declare(strict_types=1);

use Doctrine\DBAL\DriverManager;

$config     = require __DIR__ . '/config/config.php';
$connection = $config['doctrine']['migrations']['connection'] ?? null;

if (! is_array($connection)) {
    throw new RuntimeException(
        'doctrine.migrations.connection is missing: restore config/autoload/migrations.global.php',
    );
}

return DriverManager::getConnection($connection);

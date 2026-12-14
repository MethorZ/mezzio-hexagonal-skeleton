<?php

/**
 * CORS Configuration
 *
 * Cross-Origin Resource Sharing (CORS) settings for API endpoints.
 * Configure allowed origins, methods, headers, and credentials.
 *
 * Override in cors.local.php for environment-specific settings.
 */

declare(strict_types=1);

use Mezzio\Cors\Configuration\ConfigurationInterface;

// Allowed origins - explicit list from the CORS_ALLOWED_ORIGINS env var (comma-separated).
// Unset or empty: no cross-origin access. Examples:
//   - Single origin: 'https://example.com'
//   - Multiple origins: 'https://example.com,https://app.example.com'
//   - All origins (development only): '*' - credentials are then never allowed
// mezzio-cors matches origins with fnmatch(): any entry with a pattern character (* ? [ \\)
// can match foreign origins (e.g. 'https://*'), so credentials are then disabled as well.
$corsAllowedOrigins = array_values(array_filter(
    array_map(trim(...), explode(',', (string) ($_ENV['CORS_ALLOWED_ORIGINS'] ?? getenv('CORS_ALLOWED_ORIGINS')))),
    static fn (string $origin): bool => $origin !== '',
));
$corsOriginPatterns = array_filter(
    $corsAllowedOrigins,
    static fn (string $origin): bool => strpbrk($origin, '*?[\\') !== false,
);

return [
    ConfigurationInterface::CONFIGURATION_IDENTIFIER => [
        'allowed_origins' => $corsAllowedOrigins,

        // Allowed methods are not configurable here: mezzio-cors derives them
        // from each route's 'allowed_methods'.

        // Allowed request headers
        'allowed_headers' => [
            'Accept',
            'Authorization',
            'Content-Type',
            'X-Requested-With',
        ],

        // Max age for preflight cache (in seconds) - 1 hour
        'allowed_max_age' => '3600',

        // Allow credentials (cookies, auth headers) only for exact origins: a wildcard or pattern
        // origin with credentials would let any matching website send authenticated requests
        'credentials_allowed' => $corsAllowedOrigins !== [] && $corsOriginPatterns === [],

        // Expose headers to the client
        'exposed_headers' => [
            'X-Total-Count',
            'X-Page-Count',
        ],
    ],
];

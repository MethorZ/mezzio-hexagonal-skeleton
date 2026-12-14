<?php

declare(strict_types=1);

return [
    // Set JWT_SECRET (HS256) or JWT_PUBLIC_KEY_PATH (RS256). Without them every token is rejected,
    // so routes with 'auth' => ['required' => true] cannot be reached.
    'jwt_auth' => [
        'algorithm' => $_ENV['JWT_ALGORITHM'] ?? 'HS256',
        'secret' => $_ENV['JWT_SECRET'] ?? null,
        'public_key_path' => $_ENV['JWT_PUBLIC_KEY_PATH'] ?? null,
        'issuer' => $_ENV['JWT_ISSUER'] ?? null,
        'audience' => $_ENV['JWT_AUDIENCE'] ?? null,
        'header_name' => $_ENV['JWT_HEADER_NAME'] ?? 'Authorization',
        'header_prefix' => $_ENV['JWT_HEADER_PREFIX'] ?? 'Bearer',
    ],

    // Authentication failures answer 401 / 403. Without methorz/http-problem-details the application's
    // JsonErrorResponseGenerator uses this map; it matches subclasses and the first matching entry wins.
    'error_handler' => [
        'status_map' => [
            'MethorZ\JwtAuthMiddleware\Exception\InsufficientScopeException' => 403,
            'MethorZ\JwtAuthMiddleware\Exception\JwtAuthenticationException' => 401,
        ],
    ],

    // The same statuses for methorz/http-problem-details (ignored without it).
    // Its map matches exact classes, so every exception is listed.
    'problem_details' => [
        'exception_map' => [
            'MethorZ\JwtAuthMiddleware\Exception\JwtAuthenticationException' => 401,
            'MethorZ\JwtAuthMiddleware\Exception\MissingTokenException' => 401,
            'MethorZ\JwtAuthMiddleware\Exception\InvalidTokenException' => 401,
            'MethorZ\JwtAuthMiddleware\Exception\ExpiredTokenException' => 401,
            'MethorZ\JwtAuthMiddleware\Exception\InvalidSignatureException' => 401,
            'MethorZ\JwtAuthMiddleware\Exception\InsufficientScopeException' => 403,
        ],
    ],
];

<?php

declare(strict_types=1);

return [

    'paths' => ['api/*'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('CORS_ALLOWED_ORIGINS', 'https://login.beresinser.my.id,https://beresinser.my.id,http://localhost:5173,http://localhost:3000')),
    ))),

    'allowed_origins_patterns' => [],

    'allowed_headers' => [
        'Accept',
        'Authorization',
        'Content-Type',
        'Idempotency-Key',
        'X-Request-Id',
        'X-Requested-With',
    ],

    'exposed_headers' => [
        'X-Request-Id',
        'Idempotent-Replayed',
        'Retry-After',
    ],

    'max_age' => 600,

    'supports_credentials' => false,

];

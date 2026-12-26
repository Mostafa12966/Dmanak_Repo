<?php

$allowedOrigins = array_values(array_filter(array_map(
    'trim',
    explode(',', (string) env('CORS_ALLOWED_ORIGINS', '')),
)));

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],
    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
    'allowed_origins' => $allowedOrigins,
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    // The SPA authenticates with a bearer token, not a cookie, so the browser
    // never needs to send credentials cross-origin. Keep this off unless cookie
    // sessions are introduced on purpose.
    'supports_credentials' => (bool) env('CORS_SUPPORTS_CREDENTIALS', false),
];

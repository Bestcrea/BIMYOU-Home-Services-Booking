<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| CORS
|--------------------------------------------------------------------------
|
| The Flutter apps are native clients and are not subject to CORS. Browsers
| only need access if you ever host a web client against this API, so the
| default allows no browser origin. Set BIMYOU_CORS_ORIGINS to a comma
| separated list of exact origins (e.g. https://app.example.com) to open it.
|
*/

return [
    'paths' => ['api/*'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('BIMYOU_CORS_ORIGINS', '')),
    ))),

    // Local development only: lets a Flutter web build running on
    // http://localhost:<any port> (flutter run -d chrome) call the API.
    // Never active outside APP_ENV=local.
    'allowed_origins_patterns' => env('APP_ENV') === 'local'
        ? ['#^http://(localhost|127\\.0\\.0\\.1)(:\\d+)?$#']
        : [],

    'allowed_headers' => ['Accept', 'Accept-Language', 'Authorization', 'Content-Type', 'X-Requested-With'],

    'exposed_headers' => [],

    'max_age' => 600,

    'supports_credentials' => false,
];

<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Configured for Laravel Sanctum SPA + Bearer Token API requests from Vite
    | and local development hosts.
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_values(array_unique(array_filter([
        ...array_map('trim', explode(',', (string) env('CORS_ALLOWED_ORIGINS', ''))),
        env('FRONTEND_URL', 'http://localhost:5173'),
        'https://portfolio-a-b1b5.vercel.app',
        'https://portfolio-ten-beta-bxw8czmujq.vercel.app',
        'http://localhost:5173',
        'http://127.0.0.1:5173',
        'http://localhost:3000',
        'http://127.0.0.1:3000',
    ]))),

    'allowed_origins_patterns' => [
        '#^https://portfolio(-[a-z0-9-]+)*\.vercel\.app$#',
    ],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => true,

];

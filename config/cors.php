<?php

$frontendOrigins = env('FRONTEND_URLS') ?: env('FRONTEND_URL', 'http://localhost:5172');

return [

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => array_values(array_filter(array_map(
        trim(...),
        preg_split('/\s*,\s*/', (string) $frontendOrigins) ?: [],
    ))),

    'allowed_origins_patterns' => array_values(array_filter([
        env('FRONTEND_ORIGIN_PATTERN') ?: null,
    ])),

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];

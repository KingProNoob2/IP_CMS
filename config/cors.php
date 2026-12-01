<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Allows external websites outside the CMS to fetch public read-only API
    | endpoints (animal list, news, and attachment files). Admin/auth/write
    | routes remain restricted to the same origin.
    |
    */

    'paths' => [
        'api/zvirata',
        'api/zvirata/*',
        'api/novinky',
        'api/novinky/*',
        'api/attachments/*',
    ],

    'allowed_methods' => ['GET', 'HEAD', 'OPTIONS'],

    'allowed_origins' => ['*'],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Accept', 'Content-Type', 'Origin'],

    'exposed_headers' => [],

    'max_age' => 3600,

    'supports_credentials' => false,

];

<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Allows external websites and frontends outside the CMS to fetch public
    | API endpoints such as GET /api/zvirata, GET /api/novinky, and
    | GET /api/attachments/{filename}.
    |
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => ['*'],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => ['Location'],

    'max_age' => 3600,

    'supports_credentials' => false,

];

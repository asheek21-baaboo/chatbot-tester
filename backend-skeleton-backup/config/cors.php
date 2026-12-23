<?php

declare(strict_types=1);

use App\Http\Cors\StorefrontOrigins;

return [

    'paths' => ['api/public/*'],

    'allowed_methods' => ['POST', 'OPTIONS'],

    /*
    | Exact https://host values from PUBLIC_CHAT_ALLOWED_ORIGINS.
    | Wildcards are discarded. ForceSafeCorsConfig applies the same filter
    | again on each request.
    */
    'allowed_origins' => StorefrontOrigins::normalize((string) env('PUBLIC_CHAT_ALLOWED_ORIGINS', '')),

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Content-Type', 'Accept'],

    'exposed_headers' => [],

    'max_age' => 600,

    'supports_credentials' => false,

];

<?php

/*
|--------------------------------------------------------------------------
| cPanel & WHM connection settings
|--------------------------------------------------------------------------
|
| Used by `new Cpanel()`, `new Whm()`, the Cpanel / Whm facades and
| app(Cpanel::class) / app(Whm::class) when you do not pass options yourself.
|
| Publish with:  php artisan vendor:publish --tag=cpanel-config
|
*/

return [

    // ---------------------------------------------------------------- cPanel account (UAPI)

    'domain' => env('CPANEL_DOMAIN', env('CPANEL_HOST')),   // e.g. example.com or https://example.com:2083
    'port' => env('CPANEL_PORT', 2083),
    'protocol' => env('CPANEL_PROTOCOL', 'https'),
    'username' => env('CPANEL_USERNAME'),
    'api_token' => env('CPANEL_API_TOKEN'),

    // Keep this on. Only turn it off for a server with a self-signed certificate you trust.
    'verify_ssl' => env('CPANEL_VERIFY_SSL', true),
    'timeout' => env('CPANEL_TIMEOUT', 30),

    // ---------------------------------------------------------------- WHM (root or reseller)

    'whm' => [
        'host' => env('WHM_HOST'),                       // e.g. server.example.com
        'port' => env('WHM_PORT', 2087),
        'protocol' => env('WHM_PROTOCOL', 'https'),
        'username' => env('WHM_USERNAME', 'root'),
        'api_token' => env('WHM_API_TOKEN'),
        'verify_ssl' => env('WHM_VERIFY_SSL', true),
        'timeout' => env('WHM_TIMEOUT', 60),
    ],

];

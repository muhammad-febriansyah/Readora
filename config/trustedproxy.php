<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trusted Proxies
    |--------------------------------------------------------------------------
    |
    | Proxies in front of the app, as a comma-separated list of IP addresses
    | or ranges. Behind them the app reads the real HTTPS scheme and client IP
    | from the X-Forwarded headers, which signed links and rate limits need.
    | Leave empty when the app is not behind a proxy.
    |
    */

    'proxies' => env('TRUSTED_PROXIES'),

];

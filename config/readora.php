<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Reader Timezone
    |--------------------------------------------------------------------------
    |
    | Used for daily reading streaks when the app does not send a timezone.
    |
    */

    'default_timezone' => env('READORA_DEFAULT_TIMEZONE', 'Asia/Jakarta'),

    /*
    |--------------------------------------------------------------------------
    | Preview Catalog
    |--------------------------------------------------------------------------
    |
    | Lets the API list every book, also drafts and books without a summary, so
    | the app can be designed with real data. Only works in the local and
    | testing environments and must stay off everywhere else.
    |
    */

    'preview_catalog' => (bool) env('READORA_PREVIEW_CATALOG', false),

    /*
    |--------------------------------------------------------------------------
    | Mobile App Versions
    |--------------------------------------------------------------------------
    |
    | Sent to the app on startup. A build older than the minimum version must
    | ask the reader to update from the store before it continues.
    |
    */

    'app' => [
        'android' => [
            'minimum_version' => env('READORA_ANDROID_MINIMUM_VERSION', '1.0.0'),
            'latest_version' => env('READORA_ANDROID_LATEST_VERSION', '1.0.0'),
            'store_url' => env('READORA_ANDROID_STORE_URL'),
        ],
        'ios' => [
            'minimum_version' => env('READORA_IOS_MINIMUM_VERSION', '1.0.0'),
            'latest_version' => env('READORA_IOS_LATEST_VERSION', '1.0.0'),
            'store_url' => env('READORA_IOS_STORE_URL'),
        ],
    ],

];

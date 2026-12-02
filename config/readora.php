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

    /*
    |--------------------------------------------------------------------------
    | Price Comparison
    |--------------------------------------------------------------------------
    |
    | Other reading services shown next to Readora on the landing page. The
    | Readora column comes from the active plans. Check every price on the
    | other service's own site before publishing and update "checked_at",
    | which the page shows under the table. An empty list hides the table.
    |
    | Each feature is true, false, or null when it is not known (shown as "-").
    |
    */

    'price_comparison' => [
        'checked_at' => '2026-12-02',
        'competitors' => [
            [
                'name' => 'Blinkist',
                'price' => 1500000,
                'period' => 'tahun',
                'features' => ['indonesian' => false, 'local_content' => false, 'audio' => true, 'one_time' => false],
                'note' => null,
            ],
            [
                'name' => 'Headway',
                'price' => 1200000,
                'period' => 'tahun',
                'features' => ['indonesian' => false, 'local_content' => false, 'audio' => true, 'one_time' => false],
                'note' => null,
            ],
            [
                'name' => 'Audible',
                'price' => 1800000,
                'period' => 'tahun',
                'features' => ['indonesian' => false, 'local_content' => false, 'audio' => true, 'one_time' => false],
                'note' => 'Buku utuh, bukan ringkasan',
            ],
            [
                'name' => 'Gramedia Digital',
                'price' => 1200000,
                'period' => 'tahun',
                'features' => ['indonesian' => true, 'local_content' => true, 'audio' => false, 'one_time' => false],
                'note' => 'Buku utuh, bukan ringkasan',
            ],
        ],
    ],

];

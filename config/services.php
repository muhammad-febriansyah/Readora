<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'ringkaspaham' => [
        'enabled' => (bool) env('RINGKASPAHAM_ENABLED', in_array(env('APP_ENV'), ['local', 'testing'], true)),
        'url' => env('RINGKASPAHAM_URL', 'https://xnxbsiypnhudunrdhzpk.supabase.co/rest/v1'),
        'anon_key' => env('RINGKASPAHAM_ANON_KEY'),
    ],

    'google' => [
        // OAuth client IDs whose Google Sign-In tokens the API accepts, comma separated (the web client ID the app asks tokens for).
        'client_ids' => explode(',', (string) env('GOOGLE_CLIENT_IDS', '')),
    ],

    'fcm' => [
        // Absolute path to the Firebase service account JSON, kept outside the public folder and the repository.
        'credentials' => env('FIREBASE_CREDENTIALS'),
    ],

    'singapay' => [
        // An empty value falls back to the sandbox too, so a blank line in .env never breaks payments.
        'base_url' => env('SINGAPAY_BASE_URL') ?: 'https://sandbox-payment-b2b.singapay.id',
        // The merchant API key from the SingaPay dashboard, sent as the X-PARTNER-ID header.
        'partner_id' => env('SINGAPAY_API_KEY') ?: env('SINGAPAY_PARTNER_ID'),
        'client_id' => env('SINGAPAY_CLIENT_ID'),
        'client_secret' => env('SINGAPAY_CLIENT_SECRET'),
        'account_id' => env('SINGAPAY_ACCOUNT_ID'),
    ],

    'openai' => [
        // OPEN_AI is accepted as a fallback for environments that already use that name.
        'key' => env('OPENAI_API_KEY', env('OPEN_AI')),
        'realtime_url' => env('OPENAI_REALTIME_URL', 'wss://api.openai.com/v1/realtime'),
        'responses_url' => env('OPENAI_RESPONSES_URL', 'https://api.openai.com/v1/responses'),
    ],

    'ffmpeg' => [
        'path' => env('FFMPEG_PATH', 'ffmpeg'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];

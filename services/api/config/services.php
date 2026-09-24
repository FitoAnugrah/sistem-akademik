<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'payment' => [
        'base_url' => env('PAYMENT_BASE_URL', 'http://127.0.0.1:3001'),
        'api_key' => env('PAYMENT_API_KEY', 'vm1-siakad-secret-key-2026'),
        'webhook_secret' => env('PAYMENT_WEBHOOK_SECRET', 'vm3-webhook-secret-key-2026'),
        'merchant_id' => env('PAYMENT_MERCHANT_ID', 'SIAKAD_CAMPUS_VM1'),
        'checkout_base_url' => env('PAYMENT_CHECKOUT_URL', 'http://127.0.0.1:3000'),
    ],

];

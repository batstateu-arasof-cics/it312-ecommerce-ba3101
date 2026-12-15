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

    // Payments team - mock by default; set driver=paymongo for PayMongo test mode.
    'payment_gateway' => [
        'driver' => env('PAYMENT_GATEWAY_DRIVER', 'mock'),
        'url' => env('PAYMENT_GATEWAY_URL', 'http://localhost:9000'),
        'secret' => env('PAYMENT_GATEWAY_SECRET', 'sk_test_mock'),
        'webhook_secret' => env('PAYMENT_GATEWAY_WEBHOOK_SECRET', 'whsec_mock'),
        'paymongo_url' => env('PAYMONGO_API_URL', 'https://api.paymongo.com'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];

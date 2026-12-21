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

    /*
    | Payment gateways. Read through config() so they keep working after
    | `php artisan config:cache` (env() returns null once config is cached).
    */

    'frontend_url' => env('FRONTEND_URL', 'http://localhost:5173'),

    /*
    | ISO 4217 code sent to payment gateways. Must match the currency the
    | store prices are entered in (the display symbol lives in store settings).
    */
    'currency_code' => env('STORE_CURRENCY_CODE', 'AED'),

    'payments' => [
        'test_mode' => (bool) env('PAYMENT_TEST_MODE', false),
    ],

    'stripe' => [
        'publishable_key' => env('STRIPE_PUBLISHABLE_KEY'),
        'secret_key' => env('STRIPE_SECRET_KEY'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

    'moyasar' => [
        'secret_key' => env('MOYASAR_SECRET_KEY'),
        'webhook_secret' => env('MOYASAR_WEBHOOK_SECRET'),
    ],

    'tabby' => [
        'secret_key' => env('TABBY_SECRET_KEY'),
        'merchant_code' => env('TABBY_MERCHANT_CODE'),
    ],

    'tamara' => [
        'api_token' => env('TAMARA_API_TOKEN'),
        'api_url' => env('TAMARA_API_URL', 'https://api-sandbox.tamara.co'),
        'notification_token' => env('TAMARA_NOTIFICATION_TOKEN'),
        'public_key' => env('TAMARA_PUBLIC_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];

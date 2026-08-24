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
    'keycloak' => [
        'client_id' => env('KEYCLOAK_CLIENT_ID'),
        'client_secret' => env('KEYCLOAK_CLIENT_SECRET'), // kosongkan untuk Public Client
        'redirect' => env('KEYCLOAK_REDIRECT_URI'),
        'base_url' => env('KEYCLOAK_BASE_URL'),
        'realms' => env('KEYCLOAK_REALM'),
    ],

    'slack' => [
        'notifications' => [
            // 'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            // 'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],



    'loan' => [
        'base_url' => env('LOAN_API_BASE_URL'),
        'token'    => env('LOAN_API_TOKEN' ), // Default fallback
    ],

    // 'edlink' => [
    //     'base_url' => env('EDLINK_BASE_URL', 'http://localhost:4000'),
    //     'secret'   => env('EDLINK_SECRET'),
    //     'webhook_secret' => env('EDLINK_WEBHOOK_SECRET'),
    // ],
    
    'sevima' => [
        'base_url' => env('SEVIMA_API_URL'),
        'app_key'  => env('SEVIMA_APP_KEY'),
        'secret'   => env('SEVIMA_SECRET_KEY'),
        'verify_ssl' => env('SEVIMA_VERIFY_SSL', true),
        // Must match the account type used in the exported Sevima invoice.
        'invoice_account_id' => env('SEVIMA_INVOICE_ACCOUNT_ID'),
        'sync_interval_seconds' => (int) env('SEVIMA_SYNC_INTERVAL_SECONDS', 3),
    ],

];

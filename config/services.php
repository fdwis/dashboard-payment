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

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'payment_gateway' => [
        'root_user_ids' => env('DASHBOARD_ROOT_USER_IDS', ''),
        'base_url' => env('PAYMENT_GATEWAY_BASE_URL'),
        'connect_timeout' => (int) env('PAYMENT_GATEWAY_CONNECT_TIMEOUT', 3),
        'timeout' => (int) env('PAYMENT_GATEWAY_TIMEOUT', 15),
        'assertion' => [
            'issuer' => env('DASHBOARD_ASSERTION_ISSUER'),
            'audience' => env('DASHBOARD_ASSERTION_AUDIENCE'),
            'active_kid' => env('DASHBOARD_ASSERTION_ACTIVE_KID'),
            'private_keys' => json_decode(
                env('DASHBOARD_ASSERTION_PRIVATE_KEYS', '{}'),
                true,
                512,
                JSON_THROW_ON_ERROR,
            ),
        ],
    ],

];

<?php

return [
    'basic_auth' => [
        'user'     => env('BASIC_AUTH_USER'),
        'password' => env('BASIC_AUTH_PASSWORD'),
    ],
    'brevo' => [
        'key'          => env('BREVO_API_KEY'),
        'from_address' => env('MAIL_FROM_ADDRESS'),
        'from_name'    => env('MAIL_FROM_NAME', 'Cayan Events Ke.'),
    ],
    'invoices' => [
        'due_days' => env('INVOICE_DUE_DAYS', 14),
    ],


'cayan' => [
        'base_url'             => env('CAYAN_API_URL', 'https://cayan-api.onrender.com'),
'token'                => env('CAYAN_API_TOKEN'),       
 'email'                => env('CAYAN_API_EMAIL'),
        'password'             => env('CAYAN_API_PASSWORD'),
        'invoiceable_statuses' => explode(',', env('CAYAN_INVOICEABLE_STATUSES', 'accepted,approved,paid')),
    ],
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

];

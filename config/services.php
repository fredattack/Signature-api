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

    /*
    | Sign in with Apple and Google stays closed until an app is declared:
    | the comma-separated ids that the identity tokens must be meant for.
    */

    'apple' => [
        'audiences' => array_filter(explode(',', (string) env('APPLE_CLIENT_IDS', ''))),
        'issuers' => ['https://appleid.apple.com'],
        'keys_url' => 'https://appleid.apple.com/auth/keys',
    ],

    'google' => [
        'audiences' => array_filter(explode(',', (string) env('GOOGLE_CLIENT_IDS', ''))),
        'issuers' => ['https://accounts.google.com', 'accounts.google.com'],
        'keys_url' => 'https://www.googleapis.com/oauth2/v3/certs',
    ],

    // Closed as well until the key and the secret of the app are set
    'tiktok' => [
        'key' => env('TIKTOK_CLIENT_KEY'),
        'secret' => env('TIKTOK_CLIENT_SECRET'),
        'authorize_url' => 'https://www.tiktok.com/v2/auth/authorize/',
        'token_url' => 'https://open.tiktokapis.com/v2/oauth/token/',
        'app_url' => 'signidol://tiktok',
    ],

    'facebook' => [
        'key' => env('FACEBOOK_CLIENT_ID'),
        'secret' => env('FACEBOOK_CLIENT_SECRET'),
        'authorize_url' => 'https://www.facebook.com/v26.0/dialog/oauth',
        'token_url' => 'https://graph.facebook.com/v26.0/oauth/access_token',
        'person_url' => 'https://graph.facebook.com/v26.0/me',
        'app_url' => 'signidol://facebook',
    ],

];

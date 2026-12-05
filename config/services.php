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

    // Local RWKV scheduler sidecar (rwkv-sidecar/server.py). It only listens on localhost.
    'rwkv' => [
        'url' => env('RWKV_URL', 'http://127.0.0.1:8765'),
    ],

    // Cloud sync. Origin sets SYNC_ROLE=origin and SYNC_API_KEY; a client sets SYNC_ORIGIN_URL and SYNC_API_KEY
    // (or saves them in Settings, Sync).
    'sync' => [
        'role' => env('SYNC_ROLE'),
        'origin_url' => env('SYNC_ORIGIN_URL'),
        'api_key' => env('SYNC_API_KEY'),
    ],

    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-sonnet-5-5'),
    ],

];

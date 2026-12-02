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

    'adsense' => [
        'enabled' => filter_var(env('ADSENSE_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
        'client_id' => env('ADSENSE_CLIENT_ID', ''),
    ],

    'admin' => [
        'name' => env('ADMIN_NAME', 'PriceScout Admin'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    'scraper' => [
        'proxy_url' => env('SCRAPER_PROXY_URL'),
        'timeout' => (int) env('SCRAPER_TIMEOUT_SECONDS', 20),
        'connect_timeout' => (int) env('SCRAPER_CONNECT_TIMEOUT_SECONDS', 10),
    ],

    'github' => [
        'token' => env('GITHUB_ACTIONS_TOKEN'),
        'repo' => env('GITHUB_REPO'),
        'ref' => env('GITHUB_WORKFLOW_REF', 'master'),
        'workflow' => env('GITHUB_SCRAPE_WORKFLOW', 'daily-scrape.yml'),
    ],

];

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

    'resend' => [
        'key' => env('RESEND_KEY'),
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

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    // Claude API（AIレビュー分析に使う）
    // API キーは .env / Render の環境変数にだけ置き、コードには書かない
    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-sonnet-5-6'),
        // 返事を待つ最大の秒数
        'timeout' => (float) env('ANTHROPIC_TIMEOUT', 50),
        // 1日に使える回数（料金が増えすぎないようにするため）
        'daily_limit_per_portfolio' => (int) env('REVIEW_SUMMARY_DAILY_LIMIT_PER_PORTFOLIO', 1),
        'daily_limit_per_user' => (int) env('REVIEW_SUMMARY_DAILY_LIMIT_PER_USER', 3),
        'daily_limit_total' => (int) env('REVIEW_SUMMARY_DAILY_LIMIT_TOTAL', 30),
    ],
];

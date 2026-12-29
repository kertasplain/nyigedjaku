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

    'whatsapp' => [
        'enabled' => filter_var(env('WA_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
        'driver' => env('WA_DRIVER', 'gowa'),
        'api_url' => env('WA_API_URL'),
        'basic_auth_user' => env('WA_BASIC_AUTH_USER'),
        'basic_auth_pass' => env('WA_BASIC_AUTH_PASS'),
        'device_id' => env('WA_DEVICE_ID'),
        'api_token' => env('WA_API_TOKEN'),
        'admin_phone' => env('WA_ADMIN_PHONE'),
        'field_officer_phones' => env('WA_FIELD_OFFICER_PHONES'),
        'min_delay_seconds' => (int) env('WA_MIN_DELAY_SECONDS', 8),
        'max_delay_seconds' => (int) env('WA_MAX_DELAY_SECONDS', 15),
        'rate_limit_per_minute' => (int) env('WA_RATE_LIMIT_PER_MINUTE', 5),
        'timeout' => (int) env('WA_TIMEOUT', 15),
        'webhook_secret' => env('WA_WEBHOOK_SECRET'),
        'webhook_keywords' => env('WA_WEBHOOK_KEYWORDS', 'ajukan,pengajuan,pinjam,peminjaman,kunjungan,formulir,form,daftar'),
        'webhook_cooldown_seconds' => (int) env('WA_WEBHOOK_COOLDOWN_SECONDS', 120),
    ],

    'holidays' => [
        'remote_enabled' => filter_var(env('HOLIDAYS_REMOTE_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'timeout' => (int) env('HOLIDAYS_TIMEOUT', 5),
    ],

];

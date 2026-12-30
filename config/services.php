<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services
    | such as Mailgun, Postmark, AWS, Paystack and more.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Postmark
    |--------------------------------------------------------------------------
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],


    /*
    |--------------------------------------------------------------------------
    | Amazon SES
    |--------------------------------------------------------------------------
    */

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),

        'secret' => env('AWS_SECRET_ACCESS_KEY'),

        'region' => env(
            'AWS_DEFAULT_REGION',
            'us-east-1'
        ),
    ],


    /*
    |--------------------------------------------------------------------------
    | Slack
    |--------------------------------------------------------------------------
    */

    'slack' => [

        'notifications' => [

            'bot_user_oauth_token' =>
                env('SLACK_BOT_USER_OAUTH_TOKEN'),

            'channel' =>
                env('SLACK_BOT_USER_DEFAULT_CHANNEL'),

        ],

    ],


    /*
    |--------------------------------------------------------------------------
    | Paystack
    |--------------------------------------------------------------------------
    |
    | Paystack credentials are stored in .env.
    |
    */

  'paystack' => [
    'public_key' => env('PAYSTACK_PUBLIC_KEY'),
    'secret_key' => env('PAYSTACK_SECRET_KEY'),
    'payment_url' => env(
        'PAYSTACK_PAYMENT_URL',
        'https://api.paystack.co'
    ),
    'dva_preferred_bank' => env('PAYSTACK_DVA_PREFERRED_BANK'),
],

/*
    |--------------------------------------------------------------------------
    | Google OAuth
    |--------------------------------------------------------------------------
    */

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    'resend' => [
    'key' => env('RESEND_API_KEY'),
],



'smeapi' => [
    'url' => env('SME_API_URL', 'https://smeapi.com.ng/api'),
    'key' => env('SME_API_KEY'),
],


    'vtpass' => [
    'base_url' => env(
        'VTPASS_BASE_URL',
        'https://sandbox.vtpass.com/api'
    ),
    'timeout' => (int) env('VTPASS_TIMEOUT', 45),

    'api_key' => env('VTPASS_API_KEY'),

    'public_key' => env('VTPASS_PUBLIC_KEY'),

    'secret_key' => env('VTPASS_SECRET_KEY'),
],

'vtung' => [
    'base_url' => env(
        'VTUNG_BASE_URL',
        'https://vtu.ng/wp-json/api'
    ),

    'api_key' => env('VTUNG_API_KEY'),
],


'accessvtu' => [
    'url' => env(
        'ACCESSVTU_BASE_URL',
        'https://accessvtu.com.ng/api'
    ),

    'key' => env('ACCESSVTU_API_KEY'),
],
    ];
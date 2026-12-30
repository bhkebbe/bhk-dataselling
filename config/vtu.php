<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default VTU Provider
    |--------------------------------------------------------------------------
    */

    'default' => env('VTU_DEFAULT_PROVIDER', 'vtpass'),
    'default_data_provider' => env('VTU_DEFAULT_DATA_PROVIDER', 'smeapi'),

    /*
    |--------------------------------------------------------------------------
    | Providers
    |--------------------------------------------------------------------------
    */

    'providers' => [

        'vtpass' => [
            'name' => 'VTpass',

            'base_url' => env(
                'VTPASS_BASE_URL',
                'https://sandbox.vtpass.com/api/'
            ),

            'api_key' => env('VTPASS_API_KEY'),
            'public_key' => env('VTPASS_PUBLIC_KEY'),
            'secret_key' => env('VTPASS_SECRET_KEY'),

            'timeout' => (int) env(
                'VTPASS_TIMEOUT',
                30
            ),
        ],

        'but' => [
            'name' => 'BUT.ng',

            'base_url' => env('BUT_BASE_URL'),

            'api_key' => env('BUT_API_KEY'),
            'public_key' => env('BUT_PUBLIC_KEY'),
            'secret_key' => env('BUT_SECRET_KEY'),

            'timeout' => (int) env(
                'BUT_TIMEOUT',
                30
            ),
        ],

    ],

];
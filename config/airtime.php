<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Airtime provider allowlist
    |--------------------------------------------------------------------------
    |
    | AccessVTU is the sole provider authorised to receive NEW airtime
    | purchases. Other adapters remain in the application only so that
    | existing transactions can still be queried against their original
    | provider during reconciliation.
    |
    */
    'enabled_providers' => ['accessvtu'],

    'providers' => [
        'accessvtu' => 1,
        'smeapi' => 10,
        'vtpass' => 20,
        'vtung' => 30,
    ],
];

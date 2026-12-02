<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Base Currency
    |--------------------------------------------------------------------------
    |
    | All store listing prices are normalized to this base currency for
    | consistent low-to-high and high-to-low sorting across stores.
    |
    */
    'base_currency' => 'PKR',

    /*
    |--------------------------------------------------------------------------
    | Manually Configured Exchange Rates
    |--------------------------------------------------------------------------
    |
    | Conversion multipliers to convert 1 unit of each currency into PKR.
    | Live exchange-rate APIs are intentionally out of scope; update these
    | rates periodically as needed.
    |
    */
    'rates' => [
        'PKR' => 1.0,
        'GBP' => 350.0,
        'USD' => 278.5,
        'AED' => 75.8,
        'EUR' => 302.0,
    ],
];

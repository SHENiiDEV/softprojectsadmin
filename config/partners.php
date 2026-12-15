<?php

/*
|--------------------------------------------------------------------------
| Partner programme: standard terms
|--------------------------------------------------------------------------
|
| Amounts are bookkeeping only: nothing is paid out from the app and no wallets are stored.
| Individual terms per person live in the `payout_terms` table and win over these defaults.
|
*/

return [
    // Standard terms of the "Fixed" partner model (per website)
    'website_one_time' => 300.00,   // after the website is delivered to the client
    'website_monthly' => 50.00,     // every month while the website is Live
    'currency' => 'EUR',

    // Website status that counts as "in use"
    'live_status' => 'Live',

    // Sales agents (stage 2): one-time payout by client country, plus a monthly amount
    // paid for a month only after an admin confirms that month by hand.
    'agent_one_time' => [
        'GB' => ['amount' => 1500, 'currency' => 'GBP'],
        'EE' => ['amount' => 750, 'currency' => 'EUR'],
        'LV' => ['amount' => 500, 'currency' => 'EUR'],
        'PL' => ['amount' => 1000, 'currency' => 'EUR'],
        'RO' => ['amount' => 1000, 'currency' => 'EUR'],
        'IN' => ['amount' => 1000, 'currency' => 'EUR'],
        'PK' => ['amount' => 1000, 'currency' => 'EUR'],
    ],
    'agent_monthly' => ['amount' => 150, 'GB_currency' => 'GBP', 'currency' => 'EUR'],

    // Client price list (Commercial Offer v5), per month. Used to show what a company costs the client.
    'client_prices' => [
        'website' => ['amount' => 300, 'currency' => 'EUR'],
        'director' => [
            'LV' => ['amount' => 500, 'currency' => 'EUR'],
            'EE' => ['amount' => 750, 'currency' => 'EUR'],
            'PT' => ['amount' => 1000, 'currency' => 'EUR'],
            'PL' => ['amount' => 1000, 'currency' => 'EUR'],
            'RO' => ['amount' => 1000, 'currency' => 'EUR'],
            'GB' => ['amount' => 1500, 'currency' => 'GBP'],
            'IN' => ['amount' => 1000, 'currency' => 'EUR'],
            'PK' => ['amount' => 1000, 'currency' => 'EUR'],
        ],
        'company' => [
            'GB' => ['amount' => 200, 'currency' => 'GBP'],
            'LT' => ['amount' => 300, 'currency' => 'EUR'],
            'EE' => ['amount' => 300, 'currency' => 'EUR'],
        ],
    ],
];

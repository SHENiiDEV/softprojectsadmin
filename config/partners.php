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
];

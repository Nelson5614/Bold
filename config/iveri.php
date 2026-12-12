<?php

// iVeri Lite hosted payment page (Nedbank gateway for Lesotho merchants).
// The customer pays on iVeri's page; card details never reach this site.
return [
    // Allocated by the bank: use the test Application ID until the bank switches the store to live
    'application_id' => env('IVERI_APPLICATION_ID'),

    'gateway_url' => env('IVERI_GATEWAY_URL', 'https://portal.nedsecure.co.za/Lite/Authorise.aspx'),

    // "Query Transaction Status": the server asks the gateway for a payment's real result,
    // because the result the customer's browser brings back is not signed
    'query_url' => env('IVERI_QUERY_URL', 'https://portal.nedsecure.co.za/Lite/AuthoriseInfo.aspx'),

    // Sent as Lite_Currency_AlphaCode when set (e.g. LSL or ZAR); confirm with the bank which applies
    'currency' => env('IVERI_CURRENCY'),
];

<?php

return [
    /*
    | "sandbox" or "production". Controls which Daraja base URL is used.
    */
    'env' => env('MPESA_ENV', 'sandbox'),

    /*
    | When true, no requests go to Safaricom. STK pushes are faked and the
    | checkout demo shows buttons to simulate the customer's response.
    */
    'simulate' => (bool) env('MPESA_SIMULATE', false),

    'base_urls' => [
        'sandbox' => 'https://sandbox.safaricom.co.ke',
        'production' => 'https://api.safaricom.co.ke',
    ],

    'consumer_key' => env('MPESA_CONSUMER_KEY'),
    'consumer_secret' => env('MPESA_CONSUMER_SECRET'),

    // Business shortcode (Paybill / Till) and Lipa Na M-Pesa Online passkey.
    // Sandbox defaults are Safaricom's public test values.
    'shortcode' => env('MPESA_SHORTCODE', '174379'),
    'passkey' => env('MPESA_PASSKEY'),

    // CustomerPayBillOnline (Paybill) or CustomerBuyGoodsOnline (Till).
    'transaction_type' => env('MPESA_TRANSACTION_TYPE', 'CustomerPayBillOnline'),

    // Public HTTPS URL Safaricom will POST results to (e.g. an ngrok URL in dev).
    'callback_url' => env('MPESA_CALLBACK_URL'),

    // Shared secret embedded in the callback path. Daraja does not sign
    // callbacks, so an unguessable path is the first line of defence.
    'callback_token' => env('MPESA_CALLBACK_TOKEN'),

    // Optional comma-separated IP allowlist for callbacks (empty = allow all).
    'callback_allowed_ips' => array_filter(array_map('trim', explode(',', (string) env('MPESA_CALLBACK_ALLOWED_IPS', '')))),

    'timeout' => (int) env('MPESA_HTTP_TIMEOUT', 30),
];

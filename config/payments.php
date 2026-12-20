<?php

return [
    'currency' => 'BDT',

    'default' => env('PAYMENT_DEFAULT_GATEWAY', 'manual'),

    'gateways' => [
        'manual' => [
            'enabled' => true,
            'label' => 'Manual / Bank Transfer',
            'fee_percent' => 0,
            'fee_fixed' => 0,
            'instructions' => 'Transfer the amount and submit the transaction reference to support. An admin will confirm it.',
        ],
        'fake' => [
            'enabled' => env('APP_ENV') !== 'production',
            'label' => 'Test Gateway',
            'fee_percent' => 0,
            'fee_fixed' => 0,
        ],
        'sslcommerz' => [
            'enabled' => (bool) env('SSLCOMMERZ_STORE_ID'),
            'label' => 'SSLCommerz',
            'store_id' => env('SSLCOMMERZ_STORE_ID'),
            'store_password' => env('SSLCOMMERZ_STORE_PASSWORD'),
            'sandbox' => (bool) env('SSLCOMMERZ_SANDBOX', true),
            'verified' => (bool) env('SSLCOMMERZ_VERIFIED', false),
            'fee_percent' => (float) env('SSLCOMMERZ_FEE_PERCENT', 2.5),
            'fee_fixed' => (float) env('SSLCOMMERZ_FEE_FIXED', 0),
        ],
    ],
];

<?php

use App\Models\PhoneOtp;

return [

    'default' => env('SMS_DRIVER', 'log'),

    'drivers' => [

        'log' => [

            'model' => PhoneOtp::class,

        ],

        'fake' => [

            'model' => PhoneOtp::class,

        ],

    ],

];

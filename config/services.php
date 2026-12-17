<?php

return [

    'razorpay' => [
        'key_id' => env('RAZORPAY_KEY_ID'),
        'key_secret' => env('RAZORPAY_KEY_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'shiprocket' => [
        'email' => env('SHIPROCKET_EMAIL'),
        'password' => env('SHIPROCKET_PASSWORD'),
    ],

    // SMS (India). Each message needs a DLT-approved template on MSG91.
    'msg91' => [
        'auth_key' => env('MSG91_AUTH_KEY'),
        'birthday_template_id' => env('MSG91_BIRTHDAY_TEMPLATE_ID'),
    ],

];

<?php

return [

    // First super admin, used by the seeder (change the password after the first login).
    'admin' => [
        'name' => env('ADMIN_NAME', 'Store Owner'),
        'email' => env('ADMIN_EMAIL', 'admin@giftsofloves.in'),
        'password' => env('ADMIN_PASSWORD', 'ChangeMe@123'),
    ],

    // Public storefront URL shown in the admin ("View store").
    'storefront_url' => env('STOREFRONT_URL', env('APP_URL', 'http://localhost')),

];

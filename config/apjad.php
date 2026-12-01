<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Bootstrap Akun Sistem APJAD
    |--------------------------------------------------------------------------
    |
    | Mengatur kredensial awal akun Super Admin (pembuat akun operasional)
    | dan akun tunggal Admin (Global Administrator APJAD) melalui variabel
    | environment agar tidak hardcoded di kode sumber.
    |
    */

    'super_admin' => [
        'name' => env('SUPER_ADMIN_NAME', 'Pak Suharto'),
        'email' => env('SUPER_ADMIN_EMAIL', 'adminS@apjad.com'),
        'password' => env('SUPER_ADMIN_PASSWORD', 'admin123'),
    ],

    'admin' => [
        'name' => env('ADMIN_NAME', 'Pak Sukarno'),
        'email' => env('ADMIN_EMAIL', 'adminA@apjad.com'),
        'password' => env('ADMIN_PASSWORD', 'admin123'),
    ],
];

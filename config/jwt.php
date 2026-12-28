<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | JWT Configuration
    |--------------------------------------------------------------------------
    |
    | Konfigurasi validasi JWT token dari SSO — padanan app.jwt.* di
    | proyek Yii3.
    |
    */

    'secret' => env('JWT_SECRET', 'secret-key-harus-panjang-256-bit'),

    'algorithm' => env('JWT_ALGORITHM', 'HS256'),

    'issuer' => env('JWT_ISSUER'),

    'audience' => env('JWT_AUDIENCE'),
];

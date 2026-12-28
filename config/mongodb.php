<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | MongoDB Configuration
    |--------------------------------------------------------------------------
    |
    | Koneksi MongoDB untuk read/replica sync — padanan db.mongodb.*
    | di proyek Yii3. Bila disabled, repository menandai sync_mdb
    | not-synced tanpa gagal.
    |
    */

    'enabled' => env('MONGODB_ENABLED', true),

    'dsn' => env('MONGODB_DSN', 'localhost:27017'),

    'database' => env('MONGODB_DATABASE', 'db_example'),

    'connect_timeout_ms' => (int) env('MONGODB_CONNECT_TIMEOUT_MS', 500),

    'socket_timeout_ms' => (int) env('MONGODB_SOCKET_TIMEOUT_MS', 500),

    'read_preference' => env('MONGODB_READ_PREFERENCE', 'nearest'),
];

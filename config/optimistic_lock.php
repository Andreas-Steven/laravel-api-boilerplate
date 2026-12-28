<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Optimistic Locking
    |--------------------------------------------------------------------------
    |
    | Kontrol global optimistic locking per-resource. Bila global_enabled
    | false, semua resource menonaktifkan lock. disabled_validators berisi
    | nama resource yang dikecualikan — padanan LockVersionConfig wiring
    | di proyek Yii3.
    |
    */

    'global_enabled' => env('OPTIMISTIC_LOCK_ENABLED', true),

    'disabled_validators' => array_filter(
        explode(',', env('OPTIMISTIC_LOCK_DISABLED', ''))
    ),
];

<?php

declare(strict_types=1);

use App\Infrastructure\Security\Actor;

/**
 * Access Map (RBAC)
 *
 * Pemetaan permission → closure pengecekan role. Struktur mengikuti
 * config/common/access.php di proyek Yii3. Modul yang belum di-port
 * dapat ditambahkan mengikuti pola yang sama.
 *
 * Role helper: hasRole/isAdmin/isSuperAdmin membaca roles dari JWT claims
 * SSO. $appCode mengacu pada kode aplikasi di payload roles.
 */
$appCode = env('APP_CODE', 'hr');

$isKasir = static fn (Actor $actor): bool => $actor->hasRole($appCode, 'kasir');
$isSpv = static fn (Actor $actor): bool => $actor->hasRole($appCode, 'spv');
$isAdmin = static fn (Actor $actor): bool => $actor->isAdmin($appCode);
$isSuperAdmin = static fn (Actor $actor): bool => $actor->isSuperAdmin($appCode);

return [

    // Example Access Rules
    'example.index' => static fn (Actor $actor): bool => true,
    'example.data' => [
        $isSuperAdmin,
        $isKasir,
    ],
    'example.view' => $isKasir,
    'example.create' => $isKasir,
    'example.update' => $isKasir,
    'example.delete' => $isKasir,
    'example.restore' => $isSuperAdmin,

    // TestModule Access Rules
    'test-module.index' => static fn (Actor $actor): bool => true,
    'test-module.data' => [
        $isSuperAdmin,
        $isKasir,
    ],
    'test-module.view' => $isKasir,
    'test-module.create' => $isKasir,
    'test-module.update' => $isKasir,
    'test-module.delete' => $isKasir,
    'test-module.restore' => $isSuperAdmin,
    // [module-generator:permissions]
];

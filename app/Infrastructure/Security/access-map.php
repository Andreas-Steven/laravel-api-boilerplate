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
    // Employee Access Rules
    'employee.index' => static fn (Actor $actor): bool => true,
    'employee.data' => [
        $isSuperAdmin,
        $isKasir,
    ],
    'employee.view' => $isKasir,
    'employee.create' => $isKasir,
    'employee.update' => $isKasir,
    'employee.delete' => $isKasir,
    'employee.restore' => $isSuperAdmin,

    // Branch Access Rules
    'branch.index' => static fn (Actor $actor): bool => true,
    'branch.data' => [
        $isSuperAdmin,
        $isKasir,
    ],
    'branch.view' => $isKasir,
    'branch.create' => $isKasir,
    'branch.update' => $isKasir,
    'branch.delete' => $isKasir,
    'branch.restore' => $isSuperAdmin,

    // EmployeeDivision Access Rules
    'employee-division.index' => static fn (Actor $actor): bool => true,
    'employee-division.data' => [
        $isSuperAdmin,
        $isKasir,
    ],
    'employee-division.view' => $isKasir,
    'employee-division.create' => $isKasir,
    'employee-division.update' => $isKasir,
    'employee-division.delete' => $isKasir,
    'employee-division.restore' => $isSuperAdmin,

    // EmployeePosition Access Rules
    'employee-position.index' => static fn (Actor $actor): bool => true,
    'employee-position.data' => [
        $isSuperAdmin,
        $isKasir,
    ],
    'employee-position.view' => $isKasir,
    'employee-position.create' => $isKasir,
    'employee-position.update' => $isKasir,
    'employee-position.delete' => $isKasir,
    'employee-position.restore' => $isSuperAdmin,

    // EmployeeType Access Rules
    'employee-type.index' => static fn (Actor $actor): bool => true,
    'employee-type.data' => [
        $isSuperAdmin,
        $isKasir,
    ],
    'employee-type.view' => $isKasir,
    'employee-type.create' => $isKasir,
    'employee-type.update' => $isKasir,
    'employee-type.delete' => $isKasir,
    'employee-type.restore' => $isSuperAdmin,

    // EmployeeGrade Access Rules
    'employee-grade.index' => static fn (Actor $actor): bool => true,
    'employee-grade.data' => [
        $isSuperAdmin,
        $isKasir,
    ],
    'employee-grade.view' => $isKasir,
    'employee-grade.create' => $isKasir,
    'employee-grade.update' => $isKasir,
    'employee-grade.delete' => $isKasir,
    'employee-grade.restore' => $isSuperAdmin,

    // Customer Access Rules
    'customer.index' => static fn (Actor $actor): bool => true,
    'customer.data' => [
        $isSuperAdmin,
        $isKasir,
    ],
    'customer.view' => $isKasir,
    'customer.create' => $isKasir,
    'customer.update' => $isKasir,
    'customer.delete' => $isKasir,
    'customer.restore' => $isSuperAdmin,
    // [module-generator:permissions]
];

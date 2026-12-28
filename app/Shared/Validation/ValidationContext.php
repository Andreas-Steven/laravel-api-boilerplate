<?php

declare(strict_types=1);

namespace App\Shared\Validation;

/**
 * Validation Context — konstanta konteks operasi validasi.
 *
 * Dipakai InputValidator per-modul untuk memilih rule set yang tepat:
 * satu modul bisa punya aturan berbeda per operasi (create vs update vs
 * operasi bisnis custom).
 *
 * Konteks custom per project ditambahkan di sini mengikuti pola Yii3,
 * misalnya untuk workflow approval:
 *
 * ```php
 * public const PERMISSION_APPROVE = 'permission_approve';
 * public const PERMISSION_REJECT = 'permission_reject';
 * public const DEBT_PAYMENT = 'debt_payment';
 * ```
 */
final class ValidationContext
{
    public const SEARCH = 'search';

    public const CREATE = 'create';

    public const UPDATE = 'update';

    public const DELETE = 'delete';

    public const RESTORE = 'restore';

    public const APPROVE = 'approve';

    public const REJECT = 'reject';
}

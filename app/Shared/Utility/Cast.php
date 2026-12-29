<?php

declare(strict_types=1);

namespace App\Shared\Utility;

/**
 * Cast — null-safe scalar casting untuk input tervalidasi.
 *
 * Masalah yang dipecahkan: field opsional pada operasi update bernilai
 * null bila tidak dikirim, dan cast langsung `(int) null` menghasilkan 0
 * — silently mengubah "tidak dikirim" menjadi nilai nyata. Pola manual
 * `$v !== null ? (int) $v : null` verbose dan tersebar di mana-mana.
 *
 * Dipakai pada input yang SUDAH tervalidasi (form request / input
 * validator) — bukan sanitasi, hanya konversi tipe null-safe:
 *
 * ```php
 * status: Cast::intOrNull($request->validated('status')),
 * lockVersion: Cast::intOrNull($validated['lock_version'] ?? null),
 * ```
 */
final class Cast
{
    public static function intOrNull(mixed $value): ?int
    {
        return $value !== null ? (int) $value : null;
    }

    public static function stringOrNull(mixed $value): ?string
    {
        return $value !== null ? (string) $value : null;
    }

    public static function floatOrNull(mixed $value): ?float
    {
        return $value !== null ? (float) $value : null;
    }

    public static function boolOrNull(mixed $value): ?bool
    {
        return $value !== null ? (bool) $value : null;
    }
}

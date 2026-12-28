<?php

declare(strict_types=1);

namespace App\Shared\Validation\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * Mencegah penghapusan data yang masih direferensikan tabel lain.
 *
 * ```php
 * 'id' => ['required', 'integer', new HasNoDependencies([
 *     'attendance' => ['employee_id'],
 * ])],
 * ```
 */
final class HasNoDependencies implements ValidationRule
{
    /**
     * @param  array<string, array<int, string>>  $map  table => [columns]
     */
    public function __construct(
        private readonly array $map,
        private readonly string $message = 'Data tidak bisa dihapus karena masih digunakan di tabel lain.',
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        foreach ($this->map as $table => $columns) {
            foreach ($columns as $column) {
                if (DB::table($table)->where($column, $value)->exists()) {
                    $fail($this->message);

                    return;
                }
            }
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Validation\V1\Example;

use App\Shared\Enums\RecordStatus;
use App\Shared\Validation\AbstractInputValidator;
use App\Shared\Validation\ValidationContext;
use Illuminate\Validation\Rule;

/**
 * Example Input Validator — SELURUH aturan validasi modul Example
 * dalam satu file, dipilih per konteks operasi.
 *
 * Pemetaan dari rule Yii3:
 *   Required/StringValue/Length/In  → rule bawaan Laravel
 *   UniqueValue(table, column)      → Rule::unique()
 *   Required(when: ...)             → kondisi PHP biasa (lihat lock_version)
 *   HasNoDependencies               → App\Shared\Validation\Rules\HasNoDependencies
 *     (sudah ter-port — contoh pemakaian di docblock konteks DELETE)
 *
 * Konteks custom non-CRUD (approve/reject/payment/dst) tinggal menambah
 * arm match baru di sini — lalu panggil eksplisit dari controller/service:
 *
 * ```php
 * $this->inputValidator->validate(ValidationContext::APPROVE, $data);
 * ```
 */
final class ExampleInputValidator extends AbstractInputValidator
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, array<int, mixed>>
     */
    protected function rules(string $context, array $data): array
    {
        return match ($context) {
            ValidationContext::CREATE => [
                'name' => [
                    'required',
                    'string',
                    'min:3',
                    'max:255',
                    Rule::unique('example', 'name'),
                ],
                'contact' => [
                    'sometimes',
                    'array',
                ],
                'contact.*' => [
                    'string',
                    'max:20',
                ],
                'status' => [
                    'required',
                    'integer',
                    Rule::in(RecordStatus::draftOnlyStates()),
                ],
            ],
            ValidationContext::UPDATE => [
                'id' => [
                    'required',
                    'integer',
                    'min:1',
                ],
                'name' => [
                    'sometimes',
                    'string',
                    'min:3',
                    'max:255',
                    Rule::unique('example', 'name')->ignore($data['id'] ?? null),
                ],
                'contact' => [
                    'sometimes',
                    'array',
                ],
                'contact.*' => [
                    'string',
                    'max:20',
                ],
                'status' => [
                    'sometimes',
                    'integer',
                    Rule::in(RecordStatus::searchableStates()),
                ],
                'lock_version' => [
                    $this->shouldValidateOptimisticLock() ? 'required' : 'sometimes',
                    'integer',
                    'min:1',
                ],
            ],
            // DELETE: umumnya cukup id + lock_version. Bila record tidak boleh
            // dihapus selagi masih direferensikan, tambahkan HasNoDependencies:
            //
            // 'id' => [
            //     'required',
            //     'integer',
            //     'min:1',
            //     new HasNoDependencies([
            //         'attendance' => ['example_id'],
            //     ]),
            // ],
            ValidationContext::DELETE => [
                'id' => [
                    'required',
                    'integer',
                    'min:1',
                ],
                'lock_version' => [
                    'sometimes',
                    'integer',
                    'min:1',
                ],
            ],
            ValidationContext::SEARCH => [
                'filter.id' => [
                    'sometimes',
                    'integer',
                ],
                'filter.name' => [
                    'sometimes',
                    'string',
                    'min:1',
                    'max:100',
                ],
                'filter.status' => [
                    'sometimes',
                    'integer',
                ],
                'filter.sync_mdb' => [
                    'sometimes',
                    'integer',
                ],
                'page' => [
                    'sometimes',
                    'integer',
                    'min:1',
                ],
                'page_size' => [
                    'sometimes',
                    'integer',
                    'min:1',
                    'max:200',
                ],
                'pagination.page' => [
                    'sometimes',
                    'integer',
                    'min:1',
                ],
                'pagination.page_size' => [
                    'sometimes',
                    'integer',
                    'min:1',
                    'max:200',
                ],
                'sort.by' => [
                    'sometimes',
                    'string',
                ],
                'sort.dir' => [
                    'sometimes',
                    Rule::in(['asc', 'desc']),
                ],
                'sort_by' => [
                    'sometimes',
                    'string',
                ],
                'sort_dir' => [
                    'sometimes',
                    Rule::in(['asc', 'desc']),
                ],
            ],
            default => [],
        };
    }
}

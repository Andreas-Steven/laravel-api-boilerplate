<?php

declare(strict_types=1);

namespace App\Http\Validation\V1\TestModule;

use App\Shared\Enums\RecordStatus;
use App\Shared\Validation\AbstractInputValidator;
use App\Shared\Validation\ValidationContext;
use Illuminate\Validation\Rule;

/**
 * TestModule Input Validator — seluruh aturan validasi modul dalam
 * satu file, dipilih per konteks operasi. Lihat ExampleInputValidator
 * untuk referensi lengkap (kolom JSON, HasNoDependencies, konteks custom).
 */
final class TestModuleInputValidator extends AbstractInputValidator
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
                    Rule::unique('test_module', 'name'),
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
                    Rule::unique('test_module', 'name')->ignore($data['id'] ?? null),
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

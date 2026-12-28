<?php

declare(strict_types=1);

namespace App\Http\Requests\V1\Employee;

use App\Shared\Exception\BadRequestException;
use App\Shared\ValueObject\Message;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Search Employee Request
 *
 * Padanan EmployeeInputValidator context SEARCH di proyek Yii3.
 * Filter berada di bawah key `filter` (query string ?filter[name]=x
 * atau JSON body {"filter": {...}}), pagination/sort di top-level.
 */
final class SearchEmployeeRequest extends FormRequest
{
    private const ALLOWED_FILTER_KEYS = [
        'id',
        'name',
        'sso_id',
        'nik',
        'division_id',
        'position_id',
        'employee_type_id',
        'branch_id',
        'grade_id',
        'birth_date',
        'date_start',
        'contract_end_date',
        'date_resign',
        'status',
        'sync_mdb',
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $filter = $this->input('filter', []);

        if (! is_array($filter)) {
            return;
        }

        $unknown = array_diff(array_keys($filter), self::ALLOWED_FILTER_KEYS);

        if ($unknown !== []) {
            throw new BadRequestException(
                translate: Message::create(
                    key: 'request.unknown_parameters',
                    domain: 'validation',
                    params: [
                        'unknown_keys' => implode(', ', $unknown),
                        'allowed_keys' => implode(', ', self::ALLOWED_FILTER_KEYS),
                    ]
                )
            );
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'filter.id' => ['sometimes', 'integer'],
            'filter.name' => ['sometimes', 'string', 'min:1', 'max:100'],
            'filter.sso_id' => ['sometimes', 'integer'],
            'filter.nik' => ['sometimes', 'string', 'max:50'],
            'filter.division_id' => ['sometimes', 'integer'],
            'filter.position_id' => ['sometimes', 'integer'],
            'filter.employee_type_id' => ['sometimes', 'integer'],
            'filter.branch_id' => ['sometimes', 'integer'],
            'filter.grade_id' => ['sometimes', 'integer'],
            'filter.birth_date' => ['sometimes', 'string'],
            'filter.date_start' => ['sometimes', 'string'],
            'filter.contract_end_date' => ['sometimes', 'string'],
            'filter.date_resign' => ['sometimes', 'string'],
            'filter.status' => ['sometimes', 'integer'],
            'filter.sync_mdb' => ['sometimes', 'integer'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'page_size' => ['sometimes', 'integer', 'min:1', 'max:200'],
            'pagination.page' => ['sometimes', 'integer', 'min:1'],
            'pagination.page_size' => ['sometimes', 'integer', 'min:1', 'max:200'],
            'sort.by' => ['sometimes', 'string'],
            'sort.dir' => ['sometimes', Rule::in(['asc', 'desc'])],
            'sort_by' => ['sometimes', 'string'],
            'sort_dir' => ['sometimes', Rule::in(['asc', 'desc'])],
        ];
    }
}

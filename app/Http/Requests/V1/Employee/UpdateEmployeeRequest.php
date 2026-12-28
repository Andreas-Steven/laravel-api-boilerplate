<?php

declare(strict_types=1);

namespace App\Http\Requests\V1\Employee;

use App\Shared\Enums\RecordStatus;
use App\Shared\Exception\BadRequestException;
use App\Shared\Security\InputSanitizer;
use App\Shared\ValueObject\LockVersionConfig;
use App\Shared\ValueObject\Message;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Update Employee Request
 *
 * Padanan EmployeeInputValidator context UPDATE di proyek Yii3.
 * lock_version wajib hanya bila optimistic lock aktif untuk resource ini
 * — padanan `Required(when: shouldValidateOptimisticLock)`.
 */
final class UpdateEmployeeRequest extends FormRequest
{
    private const ALLOWED_KEYS = [
        'name',
        'username',
        'division_id',
        'position_id',
        'employee_type_id',
        'branch_id',
        'grade_id',
        'nik',
        'email',
        'birth_date',
        'date_start',
        'contract_end_date',
        'date_resign',
        'contact',
        'image',
        'status',
        'lock_version',
    ];

    public function __construct(
        private readonly LockVersionConfig $lockVersionConfig,
    ) {
        parent::__construct();
    }

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $input = $this->all();

        $unknown = array_diff(array_keys($input), self::ALLOWED_KEYS);

        if ($unknown !== []) {
            throw new BadRequestException(
                translate: Message::create(
                    key: 'request.unknown_parameters',
                    domain: 'validation',
                    params: [
                        'unknown_keys' => implode(', ', $unknown),
                        'allowed_keys' => implode(', ', self::ALLOWED_KEYS),
                    ]
                )
            );
        }

        $sanitized = InputSanitizer::process($input);

        // id dari route dimasukkan agar bisa dipakai Rule::unique()->ignore()
        $sanitized['id'] = (int) $this->route('id');

        $this->replace($sanitized);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $id = (int) $this->route('id');

        return [
            'id' => ['required', 'integer', 'min:1'],
            'name' => [
                'sometimes',
                'string',
                'min:3',
                'max:255',
                Rule::unique('employee', 'name')->ignore($id),
            ],
            'username' => [
                'sometimes',
                'string',
                'min:3',
                'max:255',
                Rule::unique('employee', 'username')->ignore($id),
            ],
            'division_id' => ['sometimes', 'integer', 'min:1'],
            'position_id' => ['sometimes', 'integer', 'min:1'],
            'employee_type_id' => ['sometimes', 'integer', 'min:1'],
            'branch_id' => ['sometimes', 'integer', 'min:1'],
            'grade_id' => ['sometimes', 'integer', 'min:1'],
            'email' => ['sometimes', 'string', 'max:255'],
            'nik' => ['sometimes', 'string', 'max:50'],
            'birth_date' => ['sometimes', 'string'],
            'date_start' => ['sometimes', 'string'],
            'contact' => ['sometimes', 'array'],
            'image' => ['sometimes', 'array'],
            'contract_end_date' => ['sometimes', 'string'],
            'date_resign' => ['sometimes', 'string'],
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
        ];
    }

    private function shouldValidateOptimisticLock(): bool
    {
        return $this->lockVersionConfig->isEnabledFor('Employee');
    }
}

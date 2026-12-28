<?php

declare(strict_types=1);

namespace App\Http\Requests\V1\Example;

use App\Shared\Enums\RecordStatus;
use App\Shared\Exception\BadRequestException;
use App\Shared\Security\InputSanitizer;
use App\Shared\ValueObject\LockVersionConfig;
use App\Shared\ValueObject\Message;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Update Example Request — whitelist + sanitasi + validasi input update.
 * lock_version wajib hanya bila optimistic lock aktif untuk resource ini.
 */
final class UpdateExampleRequest extends FormRequest
{
    private const ALLOWED_KEYS = ['name', 'status', 'contact', 'lock_version'];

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

        // id dari route untuk Rule::unique()->ignore()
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
                Rule::unique('example', 'name')->ignore($id),
            ],
            'status' => [
                'sometimes',
                'integer',
                Rule::in(RecordStatus::searchableStates()),
            ],
            'contact' => [
                'sometimes',
                'array',
            ],
            'contact.*' => [
                'string',
                'max:20',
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
        return $this->lockVersionConfig->isEnabledFor('Example');
    }
}

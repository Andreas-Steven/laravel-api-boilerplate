<?php

declare(strict_types=1);

namespace App\Http\Requests\V1\Example;

use App\Shared\Enums\RecordStatus;
use App\Shared\Exception\BadRequestException;
use App\Shared\Security\InputSanitizer;
use App\Shared\ValueObject\Message;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create Example Request — whitelist + sanitasi + validasi input create.
 */
final class CreateExampleRequest extends FormRequest
{
    private const ALLOWED_KEYS = ['name', 'status', 'contact', 'sync_mdb'];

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

        // Record baru selalu berstatus draft
        $sanitized['status'] = RecordStatus::DRAFT->value;

        $this->replace($sanitized);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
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
        ];
    }
}

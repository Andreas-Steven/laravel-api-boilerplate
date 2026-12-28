<?php

declare(strict_types=1);

namespace App\Http\Requests\V1\Customer;

use App\Shared\Enums\RecordStatus;
use App\Shared\Exception\BadRequestException;
use App\Shared\Security\InputSanitizer;
use App\Shared\ValueObject\Message;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create Customer Request — whitelist + sanitasi + validasi input create.
 */
final class CreateCustomerRequest extends FormRequest
{
    private const ALLOWED_KEYS = ['name', 'status', 'sync_mdb'];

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
                Rule::unique('customer', 'name'),
            ],
            'status' => [
                'required',
                'integer',
                Rule::in(RecordStatus::draftOnlyStates()),
            ],
        ];
    }
}

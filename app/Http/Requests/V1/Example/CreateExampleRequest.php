<?php

declare(strict_types=1);

namespace App\Http\Requests\V1\Example;

use App\Http\Validation\V1\Example\ExampleInputValidator;
use App\Shared\Enums\RecordStatus;
use App\Shared\Exception\BadRequestException;
use App\Shared\Security\InputSanitizer;
use App\Shared\Validation\ValidationContext;
use App\Shared\ValueObject\Message;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Create Example Request — whitelist + sanitasi input create.
 * Aturan validasi didelegasikan ke ExampleInputValidator (single source
 * of truth per modul) — file ini hanya urusan HTTP boundary.
 */
final class CreateExampleRequest extends FormRequest
{
    private const ALLOWED_KEYS = ['name', 'status', 'contact', 'sync_mdb'];

    public function __construct(
        private readonly ExampleInputValidator $inputValidator,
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

        // Record baru selalu berstatus draft
        $sanitized['status'] = RecordStatus::DRAFT->value;

        $this->replace($sanitized);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return $this->inputValidator->rulesFor(
            ValidationContext::CREATE,
            $this->all()
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests\V1\TestModule;

use App\Http\Validation\V1\TestModule\TestModuleInputValidator;
use App\Shared\Exception\BadRequestException;
use App\Shared\Security\InputSanitizer;
use App\Shared\Validation\ValidationContext;
use App\Shared\ValueObject\Message;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Update TestModule Request — whitelist + sanitasi input update.
 * Aturan validasi didelegasikan ke TestModuleInputValidator.
 */
final class UpdateTestModuleRequest extends FormRequest
{
    private const ALLOWED_KEYS = ['name', 'status', 'lock_version'];

    public function __construct(
        private readonly TestModuleInputValidator $inputValidator,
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

        // id dari route untuk Rule::unique()->ignore() di validator
        $sanitized['id'] = (int) $this->route('id');

        $this->replace($sanitized);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return $this->inputValidator->rulesFor(
            ValidationContext::UPDATE,
            $this->all()
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests\V1\Example;

use App\Http\Validation\V1\Example\ExampleInputValidator;
use App\Shared\Exception\BadRequestException;
use App\Shared\Validation\ValidationContext;
use App\Shared\ValueObject\Message;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Search Example Request — whitelist filter input search.
 * Aturan validasi didelegasikan ke ExampleInputValidator (single source
 * of truth per modul) — file ini hanya urusan HTTP boundary.
 */
final class SearchExampleRequest extends FormRequest
{
    private const ALLOWED_FILTER_KEYS = ['id', 'name', 'status', 'sync_mdb'];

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
        return $this->inputValidator->rulesFor(
            ValidationContext::SEARCH,
            $this->all()
        );
    }
}

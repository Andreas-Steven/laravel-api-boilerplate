<?php

declare(strict_types=1);

namespace App\Http\Requests\V1\Customer;

use App\Shared\Exception\BadRequestException;
use App\Shared\ValueObject\Message;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Search Customer Request — validasi filter, pagination, sort.
 */
final class SearchCustomerRequest extends FormRequest
{
    private const ALLOWED_FILTER_KEYS = ['id', 'name', 'status', 'sync_mdb'];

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

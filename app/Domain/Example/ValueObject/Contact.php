<?php

declare(strict_types=1);

namespace App\Domain\Example\ValueObject;

use App\Shared\Exception\BadRequestException;
use App\Shared\ValueObject\Message;

/**
 * Contact Value Object — contoh kolom JSON ber-value-object.
 *
 * Menyimpan daftar nomor telepon. Validasi format (E.164-ish) dan
 * normalisasi input kotor ('[]', 'null', string kosong) hidup di sini,
 * bukan di controller/form request — inilah alasan kolom JSON memakai
 * ValueObject alih-alih array mentah.
 *
 * Ikuti pola ini untuk kolom JSON baru: constructor private, named
 * constructor fromArray() yang memvalidasi, toArray() untuk persistensi.
 */
final readonly class Contact
{
    /**
     * @var array<int, string>
     */
    private array $values;

    private const PHONE_REGEX = '/^\+?[1-9]\d{1,14}$/';

    private function __construct(array $values)
    {
        $this->values = $values;
    }

    /**
     * @param  mixed  $input  array of phone numbers (atau single value)
     *
     * @throws BadRequestException bila ada nomor yang tidak valid
     */
    public static function fromArray(mixed $input): self
    {
        $validatedContacts = [];
        $items = is_array($input) ? $input : [$input];

        foreach ($items as $item) {
            $normalized = self::normalize($item);
            if ($normalized === null) {
                continue;
            }

            if (! preg_match(self::PHONE_REGEX, $normalized)) {
                throw new BadRequestException(
                    translate: Message::create(
                        key: 'example.invalid_phone',
                        domain: 'app'
                    )
                );
            }

            $validatedContacts[] = $normalized;
        }

        return new self($validatedContacts);
    }

    private static function normalize(mixed $value): ?string
    {
        if (in_array($value, ['[]', '', null, 'null'], true)) {
            return null;
        }

        return trim((string) $value);
    }

    /**
     * @return array<int, string>
     */
    public function toArray(): array
    {
        return $this->values;
    }

    public function isEmpty(): bool
    {
        return $this->values === [];
    }
}

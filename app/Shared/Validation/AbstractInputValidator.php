<?php

declare(strict_types=1);

namespace App\Shared\Validation;

use App\Shared\ValueObject\LockVersionConfig;
use Illuminate\Support\Facades\Validator as ValidatorFactory;
use Illuminate\Validation\ValidationException;

/**
 * Abstract Input Validator — padanan AbstractValidator Yii3.
 *
 * Satu InputValidator per modul memuat SELURUH aturan validasi modul itu
 * dalam `rules(string $context, array $data)` berbasis match — tidak
 * tersebar di banyak form request. Dua pintu pemakaian:
 *
 * 1. Delegasi dari form request (CRUD) — form request menipis menjadi
 *    whitelist + sanitasi, rules() mendelegasikan ke sini:
 *
 *    ```php
 *    public function rules(): array
 *    {
 *        return $this->inputValidator->rulesFor(
 *            ValidationContext::CREATE,
 *            $this->all()
 *        );
 *    }
 *    ```
 *
 * 2. Pemanggilan eksplisit dari mana saja (konteks custom non-CRUD —
 *    approve/reject/payment, application service, console command):
 *
 *    ```php
 *    $this->inputValidator->validate(ValidationContext::APPROVE, $data);
 *    ```
 *
 * Kegagalan validasi melempar Illuminate ValidationException — envelope
 * 422-nya identik dengan form request validation (lihat bootstrap/app.php).
 */
abstract class AbstractInputValidator
{
    public function __construct(
        protected readonly LockVersionConfig $lockVersionConfig,
    ) {}

    /**
     * Validasi data untuk konteks operasi tertentu.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException bila ada rule yang gagal
     */
    final public function validate(string $context, array $data): void
    {
        ValidatorFactory::make($data, $this->rules($context, $data))->validate();
    }

    /**
     * Rule set untuk konteks — pintu delegasi form request.
     * $data dibutuhkan rule yang bergantung input (mis. unique ignore id).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, array<int, mixed>>
     */
    final public function rulesFor(string $context, array $data = []): array
    {
        return $this->rules($context, $data);
    }

    /**
     * Seluruh aturan validasi modul, dipilih per konteks operasi.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, array<int, mixed>>
     */
    abstract protected function rules(string $context, array $data): array;

    /**
     * Optimistic lock aktif untuk resource modul ini? Nama resource
     * diturunkan dari nama class: ExampleInputValidator → Example.
     */
    protected function shouldValidateOptimisticLock(): bool
    {
        $shortName = (new \ReflectionClass($this))->getShortName();
        $resource = str_replace('InputValidator', '', $shortName);

        return $this->lockVersionConfig->isEnabledFor($resource);
    }
}

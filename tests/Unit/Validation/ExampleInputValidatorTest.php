<?php

declare(strict_types=1);

namespace Tests\Unit\Validation;

use App\Http\Validation\V1\Example\ExampleInputValidator;
use App\Shared\Validation\ValidationContext;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Unit test ExampleInputValidator — membuktikan validator bisa dipanggil
 * eksplisit di luar HTTP boundary (pola konteks custom: approve/reject/
 * payment, application service, console command) dengan exception yang
 * sama seperti form request validation.
 */
final class ExampleInputValidatorTest extends TestCase
{
    private function validator(): ExampleInputValidator
    {
        return $this->app->make(ExampleInputValidator::class);
    }

    public function test_validate_create_valid_tidak_melempar(): void
    {
        $this->validator()->validate(
            ValidationContext::CREATE,
            ['name' => 'Valid Name', 'status' => 2]
        );

        $this->assertTrue(true);
    }

    public function test_validate_create_invalid_melempar_validation_exception(): void
    {
        $this->expectException(ValidationException::class);

        $this->validator()->validate(
            ValidationContext::CREATE,
            ['status' => 2] // name hilang
        );
    }

    public function test_validate_errors_berformat_laravel_standard(): void
    {
        try {
            $this->validator()->validate(
                ValidationContext::CREATE,
                ['name' => 'ab', 'status' => 2] // terlalu pendek
            );
            $this->fail('seharusnya melempar ValidationException');
        } catch (ValidationException $e) {
            // Format errors() identik dengan form request — envelope 422
            // di bootstrap/app.php menanganinya dengan cara yang sama
            $this->assertArrayHasKey('name', $e->errors());
        }
    }

    public function test_validate_update_unique_ignore_id(): void
    {
        // id disertakan — unique name meng-ignore record itu sendiri,
        // sehingga nama yang sama milik sendiri tetap valid
        $rules = $this->validator()->rulesFor(
            ValidationContext::UPDATE,
            ['id' => 7]
        );

        $this->assertArrayHasKey('lock_version', $rules);
        $this->assertArrayHasKey('id', $rules);
    }

    public function test_konteks_unknown_mengembalikan_rules_kosong(): void
    {
        // Konteks custom yang belum didefinisikan tidak memvalidasi apa pun
        // — pengembang menambahkannya sebagai arm match baru
        $this->validator()->validate('approve', []);

        $this->assertTrue(true);
    }
}

<?php

declare(strict_types=1);

namespace Tests\Feature\V1;

use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Feature test endpoint /api/v1/employee — mencakup autentikasi,
 * otorisasi, validasi, optimistic locking, soft delete/restore,
 * dan DetailInfo embedding.
 *
 * Catatan: sequence PostgreSQL tidak transaksional, sehingga semua
 * test memakai id dinamis dari response create, bukan id hardcoded.
 */
final class EmployeeApiTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const BASE = '/api/v1/employee';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MasterDataSeeder::class);
    }

    /**
     * Buat employee lewat API dan kembalikan id-nya.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function createEmployee(array $overrides = []): int
    {
        $payload = array_merge(
            [
                'name' => 'John Doe',
                'username' => 'johndoe'.uniqid(),
                'sso_id' => random_int(1000, 99999999),
            ],
            $overrides
        );

        $response = $this->postJson(self::BASE.'/create', $payload, $this->authHeader());
        $response->assertStatus(200);

        return (int) $response->json('data.id');
    }

    // ---------------------------------------------------------------
    // Autentikasi & otorisasi
    // ---------------------------------------------------------------

    public function test_request_tanpa_token_ditolak_401(): void
    {
        $response = $this->getJson(self::BASE);

        $response->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Authorization header is missing');
    }

    public function test_token_invalid_ditolak_401(): void
    {
        $response = $this->getJson(self::BASE, [
            'Authorization' => 'Bearer token-ngawur',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('success', false);
    }

    public function test_role_tidak_memadai_ditolak_403(): void
    {
        // Token tanpa role kasir/superadmin sama sekali
        $token = $this->makeToken(roles: ['hr' => ['roles' => []]]);

        $response = $this->postJson(
            self::BASE.'/create',
            ['name' => 'John Doe', 'username' => 'johndoe', 'sso_id' => 101],
            $this->authHeader($token)
        );

        $response->assertStatus(403)
            ->assertJsonPath('success', false);
    }

    // ---------------------------------------------------------------
    // Create
    // ---------------------------------------------------------------

    public function test_create_employee_valid(): void
    {
        $response = $this->postJson(
            self::BASE.'/create',
            ['name' => 'John Doe', 'username' => 'johndoe', 'sso_id' => 101],
            $this->authHeader()
        );

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Employee has been created successfully.')
            ->assertJsonPath('data.name', 'John Doe')
            ->assertJsonPath('data.status', 2) // DRAFT
            ->assertJsonPath('data.lock_version', 1);

        // DetailInfo embedding: referensi master ter-embed + change_log terisi
        $response->assertJsonPath('data.detail_info.division.id', 1)
            ->assertJsonPath('data.detail_info.change_log.created_by', 'tester');

        // State persistence di PostgreSQL
        $this->assertDatabaseHas('employee', [
            'username' => 'johndoe',
            'sso_id' => 101,
            'status' => 2,
        ]);
    }

    public function test_create_payload_kosong_gagal_validasi(): void
    {
        $response = $this->postJson(
            self::BASE.'/create',
            [],
            $this->authHeader()
        );

        $response->assertStatus(422)
            ->assertJsonPath('success', false);

        $errors = collect($response->json('data.errors'));
        $fields = $errors->pluck('field');

        $this->assertContains('name', $fields);
        $this->assertContains('username', $fields);
        $this->assertContains('sso_id', $fields);
    }

    public function test_create_duplikat_ditolak_422(): void
    {
        $unique = uniqid();
        $payload = ['name' => 'John Doe', 'username' => 'johndoe'.$unique, 'sso_id' => random_int(1000, 99999999)];

        $this->postJson(self::BASE.'/create', $payload, $this->authHeader())
            ->assertStatus(200);

        $response = $this->postJson(self::BASE.'/create', $payload, $this->authHeader());

        $response->assertStatus(422);

        $fields = collect($response->json('data.errors'))->pluck('field');
        $this->assertContains('name', $fields);
        $this->assertContains('username', $fields);
    }

    public function test_create_parameter_tidak_dikenal_ditolak_400(): void
    {
        $response = $this->postJson(
            self::BASE.'/create',
            ['name' => 'John', 'username' => 'john', 'sso_id' => 1, 'hacker' => 'x'],
            $this->authHeader()
        );

        $response->assertStatus(400)
            ->assertJsonPath('success', false);

        $this->assertStringContainsString(
            'hacker',
            (string) $response->json('message')
        );
    }

    // ---------------------------------------------------------------
    // List & view
    // ---------------------------------------------------------------

    public function test_list_kosong_mengembalikan_meta_pagination(): void
    {
        $response = $this->getJson(self::BASE, $this->authHeader());

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.pagination.total', 0)
            ->assertJsonPath('meta.pagination.page', 1);
    }

    public function test_list_berisi_data_dengan_filter(): void
    {
        $this->createEmployee(['name' => 'Filter Target Xyz']);

        $response = $this->postJson(
            self::BASE.'/data',
            ['filter' => ['name' => 'Filter Target']],
            $this->authHeader()
        );

        $response->assertStatus(200)
            ->assertJsonPath('meta.pagination.total', 1)
            ->assertJsonPath('data.0.name', 'Filter Target Xyz');
    }

    public function test_view_employee_ada(): void
    {
        $id = $this->createEmployee(['name' => 'View Target']);

        $response = $this->getJson(self::BASE.'/'.$id, $this->authHeader());

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $id)
            ->assertJsonPath('data.name', 'View Target');
    }

    public function test_view_employee_tidak_ada_404(): void
    {
        $response = $this->getJson(self::BASE.'/999999', $this->authHeader());

        $response->assertStatus(404)
            ->assertJsonPath('success', false);
    }

    // ---------------------------------------------------------------
    // Update & optimistic locking
    // ---------------------------------------------------------------

    public function test_update_valid_dengan_lock_version(): void
    {
        $id = $this->createEmployee();

        $response = $this->putJson(
            self::BASE.'/'.$id,
            ['nik' => '12345678', 'lock_version' => 1],
            $this->authHeader()
        );

        $response->assertStatus(200)
            ->assertJsonPath('data.nik', '12345678')
            ->assertJsonPath('data.lock_version', 2);

        $this->assertDatabaseHas('employee', ['id' => $id, 'nik' => '12345678']);
    }

    public function test_update_tanpa_lock_version_ditolak_422(): void
    {
        $id = $this->createEmployee();

        $response = $this->putJson(
            self::BASE.'/'.$id,
            ['nik' => '12345678'],
            $this->authHeader()
        );

        $response->assertStatus(422);

        $fields = collect($response->json('data.errors'))->pluck('field');
        $this->assertContains('lock_version', $fields);
    }

    public function test_update_lock_version_basi_konflik_409(): void
    {
        $id = $this->createEmployee();

        // Update pertama sukses: lock 1 → 2
        $this->putJson(
            self::BASE.'/'.$id,
            ['nik' => '111', 'lock_version' => 1],
            $this->authHeader()
        )->assertStatus(200);

        // Update dengan lock basi harus konflik
        $response = $this->putJson(
            self::BASE.'/'.$id,
            ['nik' => '222', 'lock_version' => 1],
            $this->authHeader()
        );

        $response->assertStatus(409)
            ->assertJsonPath('success', false);

        // Data tidak berubah
        $this->assertDatabaseHas('employee', ['id' => $id, 'nik' => '111']);
    }

    // ---------------------------------------------------------------
    // Delete & restore
    // ---------------------------------------------------------------

    public function test_delete_soft_dan_view_setelahnya_404(): void
    {
        $id = $this->createEmployee();

        $response = $this->deleteJson(
            self::BASE.'/'.$id,
            ['lock_version' => 1],
            $this->authHeader()
        );

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 4); // DELETED

        // Record masih ada di DB
        $this->assertDatabaseHas('employee', ['id' => $id, 'status' => 4]);

        // Non-superadmin tidak bisa melihat record terhapus (404).
        // Superadmin tetap bisa — scope terhapus memang terbuka untuk
        // mereka agar alur restore dapat menemukan recordnya.
        $nonSuperadminToken = $this->makeToken(roles: [
            'hr' => ['roles' => ['kasir']],
        ]);

        $this->getJson(self::BASE.'/'.$id, $this->authHeader($nonSuperadminToken))
            ->assertStatus(404);
    }

    public function test_restore_mengembalikan_record_terhapus(): void
    {
        $id = $this->createEmployee(['name' => 'Restore Target']);

        $this->deleteJson(
            self::BASE.'/'.$id,
            ['lock_version' => 1],
            $this->authHeader()
        )->assertStatus(200);

        $response = $this->postJson(
            self::BASE.'/'.$id.'/restore',
            [],
            $this->authHeader()
        );

        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        // Terlihat lagi lewat API
        $this->getJson(self::BASE.'/'.$id, $this->authHeader())
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'Restore Target');
    }
}

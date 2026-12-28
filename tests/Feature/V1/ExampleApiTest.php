<?php

declare(strict_types=1);

namespace Tests\Feature\V1;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Feature test endpoint /api/v1/example — autentikasi, otorisasi,
 * validasi, optimistic locking, soft delete/restore.
 *
 * Catatan: sequence PostgreSQL tidak transaksional — semua test memakai
 * id dinamis dari response create, bukan id hardcoded.
 */
final class ExampleApiTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const BASE = '/api/v1/example';

    /**
     * Buat record lewat API dan kembalikan id-nya.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function createRecord(array $overrides = []): int
    {
        $payload = array_merge(
            ['name' => 'Test Example '.uniqid()],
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
        $token = $this->makeToken(roles: ['hr' => ['roles' => []]]);

        $response = $this->postJson(
            self::BASE.'/create',
            ['name' => 'Forbidden Example'],
            $this->authHeader($token)
        );

        $response->assertStatus(403)
            ->assertJsonPath('success', false);
    }

    // ---------------------------------------------------------------
    // Create
    // ---------------------------------------------------------------

    public function test_create_valid(): void
    {
        $response = $this->postJson(
            self::BASE.'/create',
            ['name' => 'Valid Example'],
            $this->authHeader()
        );

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Example has been created successfully.')
            ->assertJsonPath('data.name', 'Valid Example')
            ->assertJsonPath('data.status', 2) // DRAFT
            ->assertJsonPath('data.lock_version', 1)
            ->assertJsonPath('data.detail_info.change_log.created_by', 'tester');

        $this->assertDatabaseHas('example', [
            'name' => 'Valid Example',
            'status' => 2,
        ]);
    }

    public function test_create_tanpa_name_ditolak_422(): void
    {
        $response = $this->postJson(
            self::BASE.'/create',
            [],
            $this->authHeader()
        );

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_create_name_duplikat_ditolak_422(): void
    {
        $name = 'Dupe Example '.uniqid();
        $this->createRecord(['name' => $name]);

        $response = $this->postJson(
            self::BASE.'/create',
            ['name' => $name],
            $this->authHeader()
        );

        $response->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_create_parameter_unknown_ditolak_400(): void
    {
        $response = $this->postJson(
            self::BASE.'/create',
            ['name' => 'Some Example', 'ngawur' => 'x'],
            $this->authHeader()
        );

        $response->assertStatus(400)
            ->assertJsonPath('success', false);
    }

    // ---------------------------------------------------------------
    // List & view
    // ---------------------------------------------------------------

    public function test_list_mengembalikan_paginasi(): void
    {
        $this->createRecord();

        $response = $this->getJson(self::BASE, $this->authHeader());

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data', 'meta' => ['pagination']]);
    }

    public function test_data_filter_ilike(): void
    {
        $id = $this->createRecord(['name' => 'NeedleXYZ Example']);

        $response = $this->postJson(
            self::BASE.'/data',
            ['filter' => ['name' => 'NeedleXYZ']],
            $this->authHeader()
        );

        $response->assertStatus(200);
        $this->assertGreaterThanOrEqual(1, count($response->json('data')));
        $this->assertSame($id, (int) $response->json('data.0.id'));
    }

    public function test_view_detail(): void
    {
        $id = $this->createRecord();

        $response = $this->getJson(self::BASE.'/'.$id, $this->authHeader());

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $id);
    }

    public function test_view_tidak_ada_404(): void
    {
        $response = $this->getJson(self::BASE.'/999999', $this->authHeader());

        $response->assertStatus(404)
            ->assertJsonPath('success', false);
    }

    // ---------------------------------------------------------------
    // Update & optimistic locking
    // ---------------------------------------------------------------

    public function test_update_valid(): void
    {
        $id = $this->createRecord();

        $response = $this->putJson(
            self::BASE.'/'.$id,
            ['name' => 'Updated Example', 'lock_version' => 1],
            $this->authHeader()
        );

        $response->assertStatus(200)
            ->assertJsonPath('data.name', 'Updated Example')
            ->assertJsonPath('data.lock_version', 2);
    }

    public function test_update_lock_version_basi_ditolak_409(): void
    {
        $id = $this->createRecord();

        // Update pertama: lock_version 1 -> 2
        $this->putJson(
            self::BASE.'/'.$id,
            ['name' => 'First Update', 'lock_version' => 1],
            $this->authHeader()
        )->assertStatus(200);

        // Update kedua dengan lock basi (1) harus conflict
        $response = $this->putJson(
            self::BASE.'/'.$id,
            ['name' => 'Stale Update', 'lock_version' => 1],
            $this->authHeader()
        );

        $response->assertStatus(409)
            ->assertJsonPath('success', false);

        // Data tidak berubah oleh update basi
        $this->assertDatabaseMissing('example', [
            'id' => $id,
            'name' => 'Stale Update',
        ]);
    }

    // ---------------------------------------------------------------
    // Delete & restore
    // ---------------------------------------------------------------

    public function test_delete_soft(): void
    {
        $id = $this->createRecord();

        $response = $this->deleteJson(self::BASE.'/'.$id, [], $this->authHeader());

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 4); // DELETED

        $this->assertDatabaseHas('example', [
            'id' => $id,
            'status' => 4,
        ]);
    }

    public function test_record_terhapus_tidak_muncul_di_view_untuk_non_superadmin(): void
    {
        $id = $this->createRecord();
        $this->deleteJson(self::BASE.'/'.$id, [], $this->authHeader());

        // Kasir biasa (bukan superadmin) mendapat 404 — scopeWhereNotDeleted
        // hanya membuka record terhapus untuk superadmin key 'api'
        $kasirToken = $this->makeToken(roles: ['hr' => ['roles' => ['kasir']]]);

        $response = $this->getJson(self::BASE.'/'.$id, $this->authHeader($kasirToken));

        $response->assertStatus(404);

        // Superadmin tetap bisa melihatnya — ini memang by design
        $this->getJson(self::BASE.'/'.$id, $this->authHeader())
            ->assertStatus(200);
    }

    public function test_restore_mengembalikan_record(): void
    {
        $id = $this->createRecord();
        $this->deleteJson(self::BASE.'/'.$id, [], $this->authHeader());

        $response = $this->postJson(self::BASE.'/'.$id.'/restore', [], $this->authHeader());

        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        // Restore mengembalikan status ke INACTIVE (0) — semantic
        // ResourceStatus::restored() di domain
        $this->assertDatabaseHas('example', [
            'id' => $id,
            'status' => 0,
        ]);

        // Terlihat lagi lewat API
        $this->getJson(self::BASE.'/'.$id, $this->authHeader())
            ->assertStatus(200)
            ->assertJsonPath('data.id', $id);
    }

    // ---------------------------------------------------------------
    // Contact — kolom JSON ber-ValueObject
    // ---------------------------------------------------------------

    public function test_create_dengan_contact_valid(): void
    {
        $response = $this->postJson(
            self::BASE.'/create',
            [
                'name' => 'With Contact',
                'contact' => ['+628123456789', '628987654321'],
            ],
            $this->authHeader()
        );

        $response->assertStatus(200)
            ->assertJsonPath('data.contact', ['+628123456789', '628987654321']);
    }

    public function test_create_tanpa_contact_contact_null(): void
    {
        $response = $this->postJson(
            self::BASE.'/create',
            ['name' => 'No Contact'],
            $this->authHeader()
        );

        $response->assertStatus(200)
            ->assertJsonPath('data.contact', null);
    }

    public function test_create_contact_format_invalid_ditolak(): void
    {
        $response = $this->postJson(
            self::BASE.'/create',
            [
                'name' => 'Bad Contact',
                'contact' => ['bukan-nomor'],
            ],
            $this->authHeader()
        );

        // BadRequestException dari Contact VO — validasi domain, bukan form request
        $response->assertStatus(400)
            ->assertJsonPath('success', false);
    }

    public function test_update_contact(): void
    {
        $id = $this->createRecord();

        $response = $this->putJson(
            self::BASE.'/'.$id,
            [
                'contact' => ['+62111222333'],
                'lock_version' => 1,
            ],
            $this->authHeader()
        );

        $response->assertStatus(200)
            ->assertJsonPath('data.contact', ['+62111222333']);

        // Persisted — view ulang membuktikan decode dari PostgreSQL
        $this->getJson(self::BASE.'/'.$id, $this->authHeader())
            ->assertJsonPath('data.contact', ['+62111222333']);
    }

    public function test_contact_muncul_di_list_response(): void
    {
        $this->createRecord(['contact' => ['+628555666777']]);

        $response = $this->postJson(
            self::BASE.'/data',
            ['filter' => ['name' => 'Test Example']],
            $this->authHeader()
        );

        $response->assertStatus(200);
        $first = $response->json('data.0');
        $this->assertIsArray($first['contact'] ?? null, 'contact harus ter-decode sebagai array di list response');
    }
}

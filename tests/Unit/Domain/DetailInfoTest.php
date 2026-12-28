<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\Shared\ValueObject\DetailInfo;
use PHPUnit\Framework\TestCase;

/**
 * Unit test DetailInfo value object — dot-notation accessor,
 * JSON hydration, dan immutability.
 */
final class DetailInfoTest extends TestCase
{
    public function test_get_dengan_dot_notation(): void
    {
        $detailInfo = DetailInfo::fromArray([
            'division' => ['id' => 5, 'name' => 'Engineering'],
            'employee_type' => ['is_contract' => true],
        ]);

        $this->assertSame(5, $detailInfo->get('division.id'));
        $this->assertSame('Engineering', $detailInfo->get('division.name'));
        $this->assertTrue($detailInfo->get('employee_type.is_contract'));
    }

    public function test_get_key_tidak_ada_mengembalikan_default(): void
    {
        $detailInfo = DetailInfo::fromArray([]);

        $this->assertNull($detailInfo->get('missing.key'));
        $this->assertSame('fallback', $detailInfo->get('missing.key', 'fallback'));
    }

    public function test_from_json_dan_to_array_roundtrip(): void
    {
        $data = [
            'branch' => ['id' => 1, 'name' => 'HQ'],
            'change_log' => ['created_by' => 'tester'],
        ];

        $detailInfo = DetailInfo::fromJson(json_encode($data));

        $this->assertSame('HQ', $detailInfo->get('branch.name'));
        $this->assertSame($data, $detailInfo->toArray());
    }

    public function test_from_json_null_menghasilkan_kosong(): void
    {
        $detailInfo = DetailInfo::fromJson(null);

        $this->assertSame([], $detailInfo->toArray());
    }

    public function test_with_merge_ke_change_log_dan_immutable(): void
    {
        $original = DetailInfo::fromArray([
            'branch' => ['id' => 1],
            'change_log' => ['created_by' => 'tester'],
        ]);

        $modified = $original->with(['updated_by' => 'admin']);

        // Instance asli tidak berubah
        $this->assertNull($original->get('change_log.updated_by'));

        // Instance baru memuat merge change_log + data lain utuh
        $this->assertSame('admin', $modified->get('change_log.updated_by'));
        $this->assertSame('tester', $modified->get('change_log.created_by'));
        $this->assertSame(1, $modified->get('branch.id'));
    }
}

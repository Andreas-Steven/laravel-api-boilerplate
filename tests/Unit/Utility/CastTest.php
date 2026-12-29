<?php

declare(strict_types=1);

namespace Tests\Unit\Utility;

use App\Shared\Utility\Cast;
use PHPUnit\Framework\TestCase;

/**
 * Cast adalah shared kernel — null-safety-nya kontrak arsitektur:
 * field opsional yang tidak dikirim HARUS tetap null, tidak boleh
 * silently menjadi 0/''/false.
 */
final class CastTest extends TestCase
{
    public function test_null_tetap_null_untuk_semua_tipe(): void
    {
        $this->assertNull(Cast::intOrNull(null));
        $this->assertNull(Cast::stringOrNull(null));
        $this->assertNull(Cast::floatOrNull(null));
        $this->assertNull(Cast::boolOrNull(null));
    }

    public function test_nilai_valid_tercast(): void
    {
        $this->assertSame(3, Cast::intOrNull('3'));
        $this->assertSame(3, Cast::intOrNull(3));
        $this->assertSame('abc', Cast::stringOrNull('abc'));
        $this->assertSame(1.5, Cast::floatOrNull('1.5'));
        $this->assertTrue(Cast::boolOrNull(1));
    }

    public function test_nol_valid_tidak_terhapus(): void
    {
        // 0 adalah nilai sah — hanya null yang berarti "tidak dikirim"
        $this->assertSame(0, Cast::intOrNull(0));
        $this->assertSame(0, Cast::intOrNull('0'));
        $this->assertFalse(Cast::boolOrNull(0));
    }
}

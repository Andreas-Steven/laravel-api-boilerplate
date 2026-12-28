<?php

declare(strict_types=1);

namespace Tests\Unit\Domain;

use App\Domain\Shared\ValueObject\ResourceStatus;
use App\Shared\Enums\RecordStatus;
use PHPUnit\Framework\TestCase;

/**
 * Unit test state machine ResourceStatus — murni domain logic,
 * tidak menyentuh framework.
 */
final class ResourceStatusTest extends TestCase
{
    public function test_draft_dan_active_valid_untuk_creation(): void
    {
        $this->assertTrue(ResourceStatus::draft()->isValidForCreation());
        $this->assertTrue(ResourceStatus::active()->isValidForCreation());
    }

    public function test_deleted_tidak_valid_untuk_creation(): void
    {
        $this->assertFalse(ResourceStatus::deleted()->isValidForCreation());
    }

    public function test_draft_bisa_transisi_ke_active(): void
    {
        $this->assertTrue(
            ResourceStatus::draft()->canTransitionTo(ResourceStatus::active())
        );
    }

    public function test_active_bisa_transisi_ke_inactive_tapi_tidak_ke_deleted(): void
    {
        $active = ResourceStatus::active();

        $this->assertTrue($active->canTransitionTo(ResourceStatus::inactive()));
        $this->assertFalse($active->canTransitionTo(ResourceStatus::deleted()));
    }

    public function test_deleted_tidak_bisa_transisi_kemanapun(): void
    {
        $deleted = ResourceStatus::deleted();

        $this->assertFalse($deleted->canTransitionTo(ResourceStatus::draft()));
        $this->assertFalse($deleted->canTransitionTo(ResourceStatus::active()));
    }

    public function test_draft_bisa_diupdate(): void
    {
        $this->assertTrue(ResourceStatus::draft()->canBeUpdated());
    }

    public function test_deleted_tidak_bisa_diupdate(): void
    {
        $this->assertFalse(ResourceStatus::deleted()->canBeUpdated());
    }

    public function test_from_integer_dan_value_roundtrip(): void
    {
        $status = ResourceStatus::from(RecordStatus::ACTIVE->value);

        $this->assertTrue($status->isActive());
        $this->assertSame(RecordStatus::ACTIVE->value, $status->value());
    }
}

<?php

declare(strict_types=1);

namespace App\Domain\TestModule\Service;

use App\Domain\Shared\Concerns\Service\DomainValidator;
use App\Domain\TestModule\Repository\TestModuleRepositoryInterface;

/**
 * TestModule Domain Service
 *
 * Tempat aturan bisnis lintas-entitas (permission guard, deletable
 * check, dst). Trait DomainValidator menyediakan guardPermission()
 * dan ensureDeletable().
 */
final class TestModuleDomainService
{
    use DomainValidator;

    public function __construct(
        private TestModuleRepositoryInterface $repository
    ) {}
}

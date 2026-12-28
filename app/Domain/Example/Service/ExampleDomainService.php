<?php

declare(strict_types=1);

namespace App\Domain\Example\Service;

use App\Domain\Example\Repository\ExampleRepositoryInterface;
use App\Domain\Shared\Concerns\Service\DomainValidator;

/**
 * Example Domain Service
 *
 * Tempat aturan bisnis lintas-entitas (permission guard, deletable
 * check, dst). Trait DomainValidator menyediakan guardPermission()
 * dan ensureDeletable().
 */
final class ExampleDomainService
{
    use DomainValidator;

    public function __construct(
        private ExampleRepositoryInterface $repository
    ) {}
}

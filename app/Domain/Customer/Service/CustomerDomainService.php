<?php

declare(strict_types=1);

namespace App\Domain\Customer\Service;

use App\Domain\Customer\Repository\CustomerRepositoryInterface;
use App\Domain\Shared\Concerns\Service\DomainValidator;

/**
 * Customer Domain Service
 *
 * Tempat aturan bisnis lintas-entitas (permission guard, deletable
 * check, dst). Trait DomainValidator menyediakan guardPermission()
 * dan ensureDeletable().
 */
final class CustomerDomainService
{
    use DomainValidator;

    public function __construct(
        private CustomerRepositoryInterface $repository
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Domain\Customer\Repository;

use App\Domain\Customer\Entity\Customer;
use App\Shared\Dto\PaginatedResult;
use App\Shared\Dto\SearchCriteria;

interface CustomerRepositoryInterface
{
    public function getResource(): string;

    public function findById(int $id, ?int $status = null): ?Customer;

    public function findByName(string $name, ?int $status = null): ?Customer;

    public function existsByName(string $name, ?int $status = null): bool;

    /**
     * @param  array<int, int>  $ids
     * @return array<int, Customer>
     */
    public function findByIds(array $ids): array;

    public function list(SearchCriteria $criteria): PaginatedResult;

    public function insert(Customer $entity): Customer;

    public function update(Customer $entity): Customer;

    public function delete(Customer $entity): Customer;

    public function restore(int $id): ?Customer;

    public function verifyLockVersion(object $entity, ?int $version): void;
}

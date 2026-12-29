<?php

declare(strict_types=1);

namespace App\Domain\TestModule\Repository;

use App\Domain\TestModule\Entity\TestModule;
use App\Shared\Dto\PaginatedResult;
use App\Shared\Dto\SearchCriteria;

interface TestModuleRepositoryInterface
{
    public function getResource(): string;

    public function findById(int $id, ?int $status = null): ?TestModule;

    public function findByName(string $name, ?int $status = null): ?TestModule;

    public function existsByName(string $name, ?int $status = null): bool;

    /**
     * @param  array<int, int>  $ids
     * @return array<int, TestModule>
     */
    public function findByIds(array $ids): array;

    public function list(SearchCriteria $criteria): PaginatedResult;

    public function insert(TestModule $entity): TestModule;

    public function update(TestModule $entity): TestModule;

    public function delete(TestModule $entity): TestModule;

    public function restore(int $id): ?TestModule;

    public function verifyLockVersion(object $entity, ?int $version): void;
}

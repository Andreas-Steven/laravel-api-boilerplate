<?php

declare(strict_types=1);

namespace App\Domain\Example\Repository;

use App\Domain\Example\Entity\Example;
use App\Shared\Dto\PaginatedResult;
use App\Shared\Dto\SearchCriteria;

interface ExampleRepositoryInterface
{
    public function getResource(): string;

    public function findById(int $id, ?int $status = null): ?Example;

    public function findByName(string $name, ?int $status = null): ?Example;

    public function existsByName(string $name, ?int $status = null): bool;

    /**
     * @param  array<int, int>  $ids
     * @return array<int, Example>
     */
    public function findByIds(array $ids): array;

    public function list(SearchCriteria $criteria): PaginatedResult;

    public function insert(Example $entity): Example;

    public function update(Example $entity): Example;

    public function delete(Example $entity): Example;

    public function restore(int $id): ?Example;

    public function verifyLockVersion(object $entity, ?int $version): void;
}

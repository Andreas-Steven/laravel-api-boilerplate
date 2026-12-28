<?php

declare(strict_types=1);

namespace App\Domain\Branch\Repository;

// Domain Layer
use App\Domain\Branch\Entity\Branch;
// Shared Layer
use App\Shared\Dto\PaginatedResult;
use App\Shared\Dto\SearchCriteria;

/**
 * Branch Repository Interface
 *
 * Pure repository pattern for Branch aggregate root operations.
 * Only handles aggregate root persistence and basic lookups.
 */
interface BranchRepositoryInterface
{
    public function getResource(): string;

    public function findById(int $id, ?int $status = null): ?Branch;

    public function findByName(string $name, ?int $status = null): ?Branch;

    public function existsByName(string $name, ?int $status = null): bool;

    public function list(SearchCriteria $criteria): PaginatedResult;

    public function insert(Branch $entity): Branch;

    public function update(Branch $entity): Branch;

    public function delete(Branch $entity): Branch;

    public function verifyLockVersion(object $entity, ?int $version): void;

    public function restore(int $id): ?Branch;

    public function findByIds(array $ids): array;

    public function existsById(int $id): bool;
}

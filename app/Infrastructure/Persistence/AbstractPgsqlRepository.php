<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Shared\ValueObject\LockVersion;
use App\Infrastructure\Concerns\HasCoreFeatures;
use App\Infrastructure\Concerns\HasMongoDBSync;
use App\Infrastructure\Concerns\ManagesPersistence;
use App\Infrastructure\Database\MongoDB\MongoDBService;
use App\Infrastructure\Security\CurrentUserAwareInterface;
use App\Shared\Dto\PaginatedResult;
use App\Shared\Dto\SearchCriteria;
use App\Shared\Enums\RecordStatus;
use App\Shared\Query\QueryConditionApplier;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;

/**
 * Abstract PostgreSQL Repository
 *
 * Menampung mekanika persistence yang identik di semua modul master-data
 * dalam bentuk worker methods terproteksi (performInsert, findEntityById,
 * dst). Subclass mengimplementasikan method interface yang type-safe
 * (insert(Branch $entity): Branch, dst) dengan mendelegasikan ke worker
 * ini — pemisahan yang menghindari masalah variance PHP sekaligus
 * menghilangkan duplikasi logika query.
 *
 * Subclass cukup menyediakan:
 * - TABLE_NAME constant
 * - reconstituteFromRow() — row array → entity
 * - mapEntityToTable() — entity → row array untuk INSERT/UPDATE
 * - mdbSchemaClass() — class schema MongoDB
 */
abstract class AbstractPgsqlRepository implements CurrentUserAwareInterface
{
    use HasCoreFeatures, HasMongoDBSync, ManagesPersistence;

    protected const LIKE_OPERATOR = 'ilike';

    public function __construct(
        protected ConnectionInterface $db,
        protected QueryConditionApplier $queryConditionApplier,
        protected MongoDBService $mongoDBService,
    ) {
        $this->initMongoDBSync(
            service: $mongoDBService,
            collection: static::TABLE_NAME
        );
    }

    /**
     * Rehidrasi entity dari row database (sudah dalam bentuk array).
     *
     * @param  array<string, mixed>  $row
     */
    abstract protected function reconstituteFromRow(array $row): object;

    /**
     * Pemetaan entity → kolom tabel untuk INSERT/UPDATE.
     * Kolom JSON wajib di-encode dengan encodeJson().
     *
     * @return array<string, mixed>
     */
    abstract protected function mapEntityToTable(object $entity, int $lockVersion): array;

    /**
     * Class schema MongoDB (punya static toArray(entity): array).
     *
     * @return class-string
     */
    abstract protected function mdbSchemaClass(): string;

    /**
     * Buat query dasar dengan scope not-deleted + status opsional.
     */
    protected function baseQuery(?int $status = null): Builder
    {
        $query = $this->db->table(static::TABLE_NAME);

        $this->applyScope($query, $this->scopeWhereNotDeleted());
        $this->applyScope($query, $this->scopeByStatus($status));

        return $query;
    }

    protected function findEntityById(int $id, ?int $status = null): ?object
    {
        $row = $this->baseQuery($status)
            ->where('id', '=', $id)
            ->first();

        if ($row === null) {
            return null;
        }

        return $this->reconstituteFromRow((array) $row);
    }

    protected function findEntityByName(string $name, ?int $status = null): ?object
    {
        $row = $this->baseQuery($status)
            ->where('name', '=', $name)
            ->first();

        if ($row === null) {
            return null;
        }

        return $this->reconstituteFromRow((array) $row);
    }

    public function existsByName(string $name, ?int $status = null): bool
    {
        return $this->baseQuery($status)
            ->where('name', '=', $name)
            ->exists();
    }

    public function existsById(int $id): bool
    {
        return $this->baseQuery()
            ->where('id', '=', $id)
            ->exists();
    }

    /**
     * @param  array<int, int>  $ids
     * @return array<int, object>
     */
    protected function findEntitiesByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $rows = $this->baseQuery()
            ->whereIn('id', $ids)
            ->get();

        $entities = [];
        foreach ($rows as $row) {
            $entity = $this->reconstituteFromRow((array) $row);
            $entities[$entity->getId()] = $entity;
        }

        return $entities;
    }

    /**
     * Kolom yang di-select pada list(). Override di subclass.
     *
     * @return array<int, string>
     */
    protected function listColumns(): array
    {
        return ['*'];
    }

    /**
     * Kolom exact-match yang boleh difilter pada list(). Override di subclass.
     *
     * @return array<int, string>
     */
    protected function exactMatchColumns(): array
    {
        return ['id', 'status'];
    }

    /**
     * Kolom teks yang difilter dengan ILIKE pada list(). Override di subclass.
     *
     * @return array<int, string>
     */
    protected function ilikeColumns(): array
    {
        return ['name'];
    }

    /**
     * Kolom JSON selain detail_info yang perlu di-decode saat streaming.
     * Override di subclass.
     *
     * @return array<int, string>
     */
    protected function listJsonKeys(): array
    {
        return [];
    }

    public function list(SearchCriteria $criteria): PaginatedResult
    {
        $query = $this->db->table(static::TABLE_NAME)
            ->select($this->listColumns());

        $this->applyScope($query, $this->scopeWhereNotDeleted());

        $filter = $criteria->filter;

        $this->queryConditionApplier->filterByExactMatch(
            query: $query,
            filters: $filter,
            allowedColumns: $this->exactMatchColumns(),
        );

        foreach ($this->ilikeColumns() as $column) {
            if (! empty($filter[$column])) {
                $this->queryConditionApplier->orLike(
                    query: $query,
                    operator: static::LIKE_OPERATOR,
                    conditions: [$column => '%'.$filter[$column].'%'],
                );
            }
        }

        $total = (clone $query)->count();

        foreach ($criteria->getOrderClause() as $column => $direction) {
            $query->orderBy($column, $direction === SORT_DESC ? 'desc' : 'asc');
        }

        $query->limit($criteria->pageSize)
            ->offset($criteria->calculateOffset());

        $rows = iterator_to_array(
            $this->streamRows(query: $query, jsonKeys: $this->listJsonKeys())
        );

        return new PaginatedResult(
            data: $rows,
            total: $total,
            page: $criteria->page,
            pageSize: $criteria->pageSize,
            filter: $criteria->filter,
            sort: [
                'by' => $criteria->sortBy,
                'dir' => $criteria->sortDir,
            ]
        );
    }

    protected function performInsert(object $entity): object
    {
        return $this->db->transaction(function () use ($entity) {
            $newId = (int) $this->db->table(static::TABLE_NAME)
                ->insertGetId(
                    $this->mapEntityToTable(
                        entity: $entity,
                        lockVersion: LockVersion::create()->value()
                    ),
                    'id'
                );

            $newEntity = $this->findEntityById($newId);

            if ($newEntity === null) {
                $this->handlePersistenceFailure($entity, false);
            }

            $this->syncMongoDB(
                entity: $newEntity,
                schemaClass: $this->mdbSchemaClass()
            );

            return $newEntity;
        });
    }

    protected function performUpdate(object $entity): object
    {
        return $this->db->transaction(function () use ($entity) {
            $currentLock = $entity->getLockVersion();
            $newLock = $this->upgradeEntityLockVersion($entity);

            $query = $this->db->table(static::TABLE_NAME);
            $this->applyConditions(
                $query,
                $this->buildLockConditions($entity, $currentLock->value())
            );

            $result = $query->update(
                $this->mapEntityToTable(
                    entity: $entity,
                    lockVersion: $newLock->value()
                )
            );

            if ($result === 0) {
                $this->handlePersistenceFailure($entity);
            }

            $this->syncMongoDB(
                entity: $entity,
                schemaClass: $this->mdbSchemaClass()
            );

            return $entity;
        });
    }

    protected function performDelete(object $entity): object
    {
        return $this->db->transaction(function () use ($entity) {
            $result = $this->db->table(static::TABLE_NAME)
                ->where('id', '=', $entity->getId())
                ->update($this->getDeletedState());

            if ($result === 0) {
                $this->handlePersistenceFailure($entity, false);
            }

            $deletedEntity = $entity->markAsDeleted();

            $this->syncMongoDB(
                entity: $deletedEntity,
                schemaClass: $this->mdbSchemaClass()
            );

            return $deletedEntity;
        });
    }

    protected function performRestore(int $id): ?object
    {
        // 1. Find deleted record
        $row = $this->db->table(static::TABLE_NAME)
            ->where('id', '=', $id)
            ->where('status', '=', RecordStatus::DELETED->value)
            ->first();

        if ($row === null) {
            return null;
        }

        $entity = $this->reconstituteFromRow((array) $row);

        $entity->restore();

        return $this->performUpdate(
            entity: $entity,
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Employee;

use App\Domain\Employee\Entity\Employee;
use App\Domain\Employee\Repository\EmployeeRepositoryInterface;
use App\Domain\Employee\ValueObject\Contact;
use App\Domain\Employee\ValueObject\DateRange;
use App\Domain\Employee\ValueObject\Image;
use App\Domain\Shared\ValueObject\DetailInfo;
use App\Domain\Shared\ValueObject\LockVersion;
use App\Domain\Shared\ValueObject\ResourceStatus;
use App\Domain\Shared\ValueObject\SyncMdb;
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

/**
 * Employee Repository menggunakan Illuminate Query Builder
 *
 * Implementasi referensi penuh: filter kompleks (exact match, ILIKE
 * multi-field, date range), streaming rows, optimistic locking,
 * soft-delete/restore, dan sinkronisasi MongoDB — padanan persis
 * versi yiisoft/db di proyek Yii3.
 */
final class EmployeeRepository implements CurrentUserAwareInterface, EmployeeRepositoryInterface
{
    use HasCoreFeatures, HasMongoDBSync, ManagesPersistence;

    public const TABLE_NAME = 'employee';

    private const LIKE_OPERATOR = 'ilike';

    public function __construct(
        private ConnectionInterface $db,
        private QueryConditionApplier $queryConditionApplier,
        private MongoDBService $mongoDBService,
    ) {
        $this->initMongoDBSync(
            service: $mongoDBService,
            collection: self::TABLE_NAME
        );
    }

    public function getResource(): string
    {
        return Employee::RESOURCE;
    }

    public function findById(int $id, ?int $status = null): ?Employee
    {
        $query = $this->db->table(self::TABLE_NAME)
            ->where('id', '=', $id);

        $this->applyScope($query, $this->scopeWhereNotDeleted());
        $this->applyScope($query, $this->scopeByStatus($status));

        $row = $query->first();

        if ($row === null) {
            return null;
        }

        return $this->reconstituteFromRow((array) $row);
    }

    /**
     * @param  int[]  $ids
     * @return array<int, Employee>
     */
    public function findAllByIds(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $query = $this->db->table(self::TABLE_NAME)
            ->whereIn('id', $ids);

        $this->applyScope($query, $this->scopeWhereNotDeleted());

        $rows = $query->get();

        $employees = [];
        foreach ($rows as $row) {
            $employee = $this->reconstituteFromRow((array) $row);

            // Penting: Indexing berdasarkan ID agar Domain Service bisa akses instan $employees[$id]
            $employees[$employee->getId()] = $employee;
        }

        return $employees;
    }

    public function findByName(string $name, ?int $status = null): ?Employee
    {
        $query = $this->db->table(self::TABLE_NAME)
            ->where('name', '=', $name);

        $this->applyScope($query, $this->scopeWhereNotDeleted());
        $this->applyScope($query, $this->scopeByStatus($status));

        $row = $query->first();

        if ($row === null) {
            return null;
        }

        return $this->reconstituteFromRow((array) $row);
    }

    public function existsByName(string $name, ?int $status = null): bool
    {
        $query = $this->db->table(self::TABLE_NAME)
            ->where('name', '=', $name);

        $this->applyScope($query, $this->scopeWhereNotDeleted());
        $this->applyScope($query, $this->scopeByStatus($status));

        return $query->exists();
    }

    /**
     * @return array<int, Employee>
     */
    public function findAllActive(): array
    {
        $query = $this->db->table(self::TABLE_NAME)
            ->where('status', '=', ResourceStatus::active()->value());

        $this->applyScope($query, $this->scopeWhereNotDeleted());

        $employees = [];
        foreach ($query->get() as $row) {
            $employee = $this->reconstituteFromRow((array) $row);
            $employees[$employee->getId()] = $employee;
        }

        return $employees;
    }

    /**
     * @return array<int, Employee>
     */
    public function findByBranchId(int $branchId): array
    {
        return $this->findActiveByCondition('branch_id', $branchId);
    }

    /**
     * @return array<int, Employee>
     */
    public function findByDivisionId(int $divisionId): array
    {
        return $this->findActiveByCondition('division_id', $divisionId);
    }

    /**
     * @return array<int, Employee>
     */
    public function findByEmployeeTypeId(int $employeeTypeId): array
    {
        return $this->findActiveByCondition('employee_type_id', $employeeTypeId);
    }

    /**
     * @param  array<int, int>  $ids
     * @return array<int, Employee>
     */
    public function findByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $query = $this->db->table(self::TABLE_NAME)
            ->whereIn('id', $ids)
            ->where('status', '=', ResourceStatus::active()->value());

        $this->applyScope($query, $this->scopeWhereNotDeleted());

        $employees = [];
        foreach ($query->get() as $row) {
            $employee = $this->reconstituteFromRow((array) $row);
            $employees[$employee->getId()] = $employee;
        }

        return $employees;
    }

    /**
     * @return array<int, Employee>
     */
    private function findActiveByCondition(string $column, int $value): array
    {
        $query = $this->db->table(self::TABLE_NAME)
            ->where($column, '=', $value)
            ->where('status', '=', ResourceStatus::active()->value());

        $this->applyScope($query, $this->scopeWhereNotDeleted());

        $employees = [];
        foreach ($query->get() as $row) {
            $employee = $this->reconstituteFromRow((array) $row);
            $employees[$employee->getId()] = $employee;
        }

        return $employees;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function reconstituteFromRow(array $row): Employee
    {
        return Employee::reconstitute(
            id: (int) $row['id'],
            name: $row['name'],
            username: $row['username'],
            nik: $row['nik'],
            email: $row['email'],
            contact: Contact::fromArray($this->castToArray($row['contact'] ?? null)),
            birthDate: $row['birth_date'],
            dateStart: $row['date_start'],
            contractEndDate: $row['contract_end_date'],
            dateResign: $row['date_resign'],
            ssoId: (int) $row['sso_id'],
            divisionId: isset($row['division_id']) ? (int) $row['division_id'] : null,
            positionId: isset($row['position_id']) ? (int) $row['position_id'] : null,
            employeeTypeId: isset($row['employee_type_id']) ? (int) $row['employee_type_id'] : null,
            branchId: isset($row['branch_id']) ? (int) $row['branch_id'] : null,
            gradeId: isset($row['grade_id']) ? (int) $row['grade_id'] : null,
            image: Image::fromArray($this->castToArray($row['image'] ?? null)),
            status: ResourceStatus::from((int) $row['status']),
            detailInfo: DetailInfo::fromJson(is_string($row['detail_info'] ?? null) ? $row['detail_info'] : null),
            syncMdb: SyncMdb::fromInt(isset($row[SyncMdb::field()]) && $row[SyncMdb::field()] !== null ? (int) $row[SyncMdb::field()] : null),
            lockVersion: LockVersion::fromInt((int) $row[LockVersion::field()]),
        );
    }

    public function list(SearchCriteria $criteria): PaginatedResult
    {
        $query = $this->db->table(self::TABLE_NAME)
            ->select([
                'id',
                'name',
                'username',
                'nik',
                'email',
                'contact',
                'birth_date',
                'date_start',
                'contract_end_date',
                'date_resign',
                'sso_id',
                'division_id',
                'position_id',
                'employee_type_id',
                'branch_id',
                'grade_id',
                'image',
                'status',
                'detail_info',
                SyncMdb::field(),
                LockVersion::field(),
            ]);

        $this->applyScope($query, $this->scopeWhereNotDeleted());

        $filter = $criteria->filter;

        $this->queryConditionApplier->filterByExactMatch(
            query: $query,
            filters: $filter,
            allowedColumns: [
                'id',
                'sso_id',
                'division_id',
                'position_id',
                'employee_type_id',
                'branch_id',
                'grade_id',
                'status',
                SyncMdb::field(),
            ]
        );

        foreach (['name', 'username', 'nik', 'email'] as $column) {
            if (! empty($filter[$column])) {
                $this->queryConditionApplier->orLike(
                    query: $query,
                    operator: self::LIKE_OPERATOR,
                    conditions: [$column => '%'.$filter[$column].'%']
                );
            }
        }

        // Date range fields
        foreach (['birth_date', 'date_start', 'contract_end_date', 'date_resign'] as $dateColumn) {
            if (! empty($filter[$dateColumn])) {
                $range = DateRange::fromFilterString($filter[$dateColumn]);
                $query->where($dateColumn, '>=', $range->startDate)
                    ->where($dateColumn, '<=', $range->endDate);
            }
        }

        $total = (clone $query)->count();

        foreach ($criteria->getOrderClause() as $column => $direction) {
            $query->orderBy($column, $direction === SORT_DESC ? 'desc' : 'asc');
        }

        $query->limit($criteria->pageSize)
            ->offset($criteria->calculateOffset());

        $rows = iterator_to_array(
            $this->streamRows(
                query: $query,
                jsonKeys: [
                    'contact',
                    'image',
                ]
            )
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

    public function insert(Employee $entity): Employee
    {
        return $this->db->transaction(function () use ($entity) {
            $newId = (int) $this->db->table(self::TABLE_NAME)
                ->insertGetId(
                    $this->mapEntityToTable(
                        entity: $entity,
                        lockVersion: LockVersion::create()->value()
                    ),
                    'id'
                );

            $query = $this->db->table(self::TABLE_NAME)->where('id', '=', $newId);
            $this->applyScope($query, $this->scopeWhereNotDeleted());
            $row = $query->first();

            if ($row === null) {
                $this->handlePersistenceFailure($entity, false);
            }

            $newEntity = $this->reconstituteFromRow((array) $row);

            $this->syncMongoDB(
                entity: $newEntity,
                schemaClass: MdbEmployeeSchema::class
            );

            return $newEntity;
        });
    }

    public function update(Employee $entity): Employee
    {
        return $this->db->transaction(function () use ($entity) {
            $currentLock = $entity->getLockVersion();
            $newLock = $this->upgradeEntityLockVersion($entity);

            $query = $this->db->table(self::TABLE_NAME);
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
                schemaClass: MdbEmployeeSchema::class
            );

            return $entity;
        });
    }

    public function delete(Employee $entity): Employee
    {
        return $this->db->transaction(function () use ($entity) {
            $result = $this->db->table(self::TABLE_NAME)
                ->where('id', '=', $entity->getId())
                ->update($this->getDeletedState());

            if ($result === 0) {
                $this->handlePersistenceFailure($entity, false);
            }

            $deletedEntity = $entity->markAsDeleted();

            $this->syncMongoDB(
                entity: $deletedEntity,
                schemaClass: MdbEmployeeSchema::class
            );

            return $deletedEntity;
        });
    }

    public function restore(int $id): ?Employee
    {
        // 1. Find deleted record
        $row = $this->db->table(self::TABLE_NAME)
            ->where('id', '=', $id)
            ->where('status', '=', RecordStatus::DELETED->value)
            ->first();

        if ($row === null) {
            return null;
        }

        $entity = $this->reconstituteFromRow((array) $row);

        $entity->restore();

        return $this->update(
            entity: $entity,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function mapEntityToTable(Employee $entity, int $lockVersion): array
    {
        return [
            'name' => $entity->getName(),
            'username' => $entity->getUsername(),
            'nik' => $entity->getNik(),
            'email' => $entity->getEmail(),
            'contact' => $this->encodeJson($entity->getContact()?->toArray() ?? []),
            'birth_date' => $entity->getBirthDate(),
            'date_start' => $entity->getDateStart(),
            'contract_end_date' => $entity->getContractEndDate(),
            'date_resign' => $entity->getDateResign(),
            'sso_id' => $entity->getSsoId(),
            'division_id' => $entity->getDivisionId(),
            'position_id' => $entity->getPositionId(),
            'employee_type_id' => $entity->getEmployeeTypeId(),
            'branch_id' => $entity->getBranchId(),
            'grade_id' => $entity->getGradeId(),
            'image' => $this->encodeJson($entity->getImage()?->toArray() ?? []),
            'status' => $entity->getStatus()->value(),
            'detail_info' => $this->encodeJson($entity->getDetailInfo()->toArray()),
            SyncMdb::field() => $entity->getSyncMdbValue(),
            LockVersion::field() => $lockVersion,
        ];
    }
}

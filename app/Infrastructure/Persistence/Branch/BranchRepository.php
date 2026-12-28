<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Branch;

use App\Domain\Branch\Entity\Branch;
use App\Domain\Branch\Repository\BranchRepositoryInterface;
use App\Domain\Shared\ValueObject\DetailInfo;
use App\Domain\Shared\ValueObject\LockVersion;
use App\Domain\Shared\ValueObject\ResourceStatus;
use App\Domain\Shared\ValueObject\SyncMdb;
use App\Infrastructure\Persistence\AbstractPgsqlRepository;

final class BranchRepository extends AbstractPgsqlRepository implements BranchRepositoryInterface
{
    public const TABLE_NAME = 'employee_branches';

    public function getResource(): string
    {
        return Branch::RESOURCE;
    }

    public function findById(int $id, ?int $status = null): ?Branch
    {
        /** @var ?Branch */
        return $this->findEntityById($id, $status);
    }

    public function findByName(string $name, ?int $status = null): ?Branch
    {
        /** @var ?Branch */
        return $this->findEntityByName($name, $status);
    }

    /**
     * @param  array<int, int>  $ids
     * @return array<int, Branch>
     */
    public function findByIds(array $ids): array
    {
        return $this->findEntitiesByIds($ids);
    }

    public function insert(Branch $entity): Branch
    {
        /** @var Branch */
        return $this->performInsert($entity);
    }

    public function update(Branch $entity): Branch
    {
        /** @var Branch */
        return $this->performUpdate($entity);
    }

    public function delete(Branch $entity): Branch
    {
        /** @var Branch */
        return $this->performDelete($entity);
    }

    public function restore(int $id): ?Branch
    {
        /** @var ?Branch */
        return $this->performRestore($id);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function reconstituteFromRow(array $row): Branch
    {
        return Branch::reconstitute(
            id: (int) $row['id'],
            name: $row['name'],
            code: $row['code'],
            address: $row['address'] ?? '',
            attendancePoliciesId: isset($row['attendance_policies_id']) ? (int) $row['attendance_policies_id'] : null,
            workPatternId: isset($row['work_pattern_id']) ? (int) $row['work_pattern_id'] : null,
            status: ResourceStatus::from((int) $row['status']),
            branchType: isset($row['branch_type']) ? (int) $row['branch_type'] : null,
            detailInfo: DetailInfo::fromJson($row['detail_info']),
            syncMdb: SyncMdb::fromInt($row[SyncMdb::field()] !== null ? (int) $row[SyncMdb::field()] : null),
            lockVersion: LockVersion::fromInt((int) $row[LockVersion::field()]),
        );
    }

    /**
     * @param  Branch  $entity
     * @return array<string, mixed>
     */
    protected function mapEntityToTable(object $entity, int $lockVersion): array
    {
        return [
            'name' => $entity->getName(),
            'code' => $entity->getCode(),
            'address' => $entity->getAddress(),
            'attendance_policies_id' => $entity->getAttendancePoliciesId(),
            'work_pattern_id' => $entity->getWorkPatternId(),
            'branch_type' => $entity->getType(),
            'status' => $entity->getStatus()->value(),
            'detail_info' => $this->encodeJson($entity->getDetailInfo()->toArray()),
            SyncMdb::field() => $entity->getSyncMdbValue(),
            LockVersion::field() => $lockVersion,
        ];
    }

    protected function mdbSchemaClass(): string
    {
        return MdbBranchSchema::class;
    }

    protected function listColumns(): array
    {
        return [
            'id',
            'name',
            'code',
            'address',
            'branch_type',
            'attendance_policies_id',
            'work_pattern_id',
            'status',
            'detail_info',
            'sync_mdb',
            'lock_version',
        ];
    }

    protected function exactMatchColumns(): array
    {
        return ['id', 'status', 'branch_type', 'sync_mdb'];
    }

    protected function ilikeColumns(): array
    {
        return ['name', 'code'];
    }
}

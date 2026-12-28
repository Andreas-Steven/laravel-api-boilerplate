<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\EmployeePosition;

use App\Domain\EmployeePosition\Entity\EmployeePosition;
use App\Domain\EmployeePosition\Repository\EmployeePositionRepositoryInterface;
use App\Domain\Shared\ValueObject\DetailInfo;
use App\Domain\Shared\ValueObject\LockVersion;
use App\Domain\Shared\ValueObject\ResourceStatus;
use App\Domain\Shared\ValueObject\SyncMdb;
use App\Infrastructure\Persistence\AbstractPgsqlRepository;

final class EmployeePositionRepository extends AbstractPgsqlRepository implements EmployeePositionRepositoryInterface
{
    public const TABLE_NAME = 'employee_position';

    public function getResource(): string
    {
        return EmployeePosition::RESOURCE;
    }

    public function findById(int $id, ?int $status = null): ?EmployeePosition
    {
        /** @var ?EmployeePosition */
        return $this->findEntityById($id, $status);
    }

    public function findByName(string $name, ?int $status = null): ?EmployeePosition
    {
        /** @var ?EmployeePosition */
        return $this->findEntityByName($name, $status);
    }

    /**
     * @param  array<int, int>  $ids
     * @return array<int, EmployeePosition>
     */
    public function findByIds(array $ids): array
    {
        return $this->findEntitiesByIds($ids);
    }

    public function insert(EmployeePosition $entity): EmployeePosition
    {
        /** @var EmployeePosition */
        return $this->performInsert($entity);
    }

    public function update(EmployeePosition $entity): EmployeePosition
    {
        /** @var EmployeePosition */
        return $this->performUpdate($entity);
    }

    public function delete(EmployeePosition $entity): EmployeePosition
    {
        /** @var EmployeePosition */
        return $this->performDelete($entity);
    }

    public function restore(int $id): ?EmployeePosition
    {
        /** @var ?EmployeePosition */
        return $this->performRestore($id);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function reconstituteFromRow(array $row): EmployeePosition
    {
        return EmployeePosition::reconstitute(
            id: (int) $row['id'],
            name: $row['name'],

            status: ResourceStatus::from((int) $row['status']),
            detailInfo: DetailInfo::fromJson($row['detail_info']),
            syncMdb: SyncMdb::fromInt($row[SyncMdb::field()] !== null ? (int) $row[SyncMdb::field()] : null),
            lockVersion: LockVersion::fromInt((int) $row[LockVersion::field()]),
        );
    }

    /**
     * @param  EmployeePosition  $entity
     * @return array<string, mixed>
     */
    protected function mapEntityToTable(object $entity, int $lockVersion): array
    {
        return [
            'name' => $entity->getName(),

            'status' => $entity->getStatus()->value(),
            'detail_info' => $this->encodeJson($entity->getDetailInfo()->toArray()),
            SyncMdb::field() => $entity->getSyncMdbValue(),
            LockVersion::field() => $lockVersion,
        ];
    }

    protected function mdbSchemaClass(): string
    {
        return MdbEmployeePositionSchema::class;
    }

    protected function listColumns(): array
    {
        return ['id', 'name', 'status', 'detail_info', 'sync_mdb', 'lock_version'];
    }

    protected function exactMatchColumns(): array
    {
        return ['id', 'status', 'sync_mdb'];
    }

    protected function ilikeColumns(): array
    {
        return ['name'];
    }
}

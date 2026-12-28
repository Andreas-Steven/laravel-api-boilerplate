<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\EmployeeDivision;

use App\Domain\EmployeeDivision\Entity\EmployeeDivision;
use App\Domain\EmployeeDivision\Repository\EmployeeDivisionRepositoryInterface;
use App\Domain\Shared\ValueObject\DetailInfo;
use App\Domain\Shared\ValueObject\LockVersion;
use App\Domain\Shared\ValueObject\ResourceStatus;
use App\Domain\Shared\ValueObject\SyncMdb;
use App\Infrastructure\Persistence\AbstractPgsqlRepository;

final class EmployeeDivisionRepository extends AbstractPgsqlRepository implements EmployeeDivisionRepositoryInterface
{
    public const TABLE_NAME = 'employee_division';

    public function getResource(): string
    {
        return EmployeeDivision::RESOURCE;
    }

    public function findById(int $id, ?int $status = null): ?EmployeeDivision
    {
        /** @var ?EmployeeDivision */
        return $this->findEntityById($id, $status);
    }

    public function findByName(string $name, ?int $status = null): ?EmployeeDivision
    {
        /** @var ?EmployeeDivision */
        return $this->findEntityByName($name, $status);
    }

    /**
     * @param  array<int, int>  $ids
     * @return array<int, EmployeeDivision>
     */
    public function findByIds(array $ids): array
    {
        return $this->findEntitiesByIds($ids);
    }

    public function insert(EmployeeDivision $entity): EmployeeDivision
    {
        /** @var EmployeeDivision */
        return $this->performInsert($entity);
    }

    public function update(EmployeeDivision $entity): EmployeeDivision
    {
        /** @var EmployeeDivision */
        return $this->performUpdate($entity);
    }

    public function delete(EmployeeDivision $entity): EmployeeDivision
    {
        /** @var EmployeeDivision */
        return $this->performDelete($entity);
    }

    public function restore(int $id): ?EmployeeDivision
    {
        /** @var ?EmployeeDivision */
        return $this->performRestore($id);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function reconstituteFromRow(array $row): EmployeeDivision
    {
        return EmployeeDivision::reconstitute(
            id: (int) $row['id'],
            name: $row['name'],
            code: $row['code'],

            status: ResourceStatus::from((int) $row['status']),
            detailInfo: DetailInfo::fromJson($row['detail_info']),
            syncMdb: SyncMdb::fromInt($row[SyncMdb::field()] !== null ? (int) $row[SyncMdb::field()] : null),
            lockVersion: LockVersion::fromInt((int) $row[LockVersion::field()]),
        );
    }

    /**
     * @param  EmployeeDivision  $entity
     * @return array<string, mixed>
     */
    protected function mapEntityToTable(object $entity, int $lockVersion): array
    {
        return [
            'name' => $entity->getName(),
            'code' => $entity->getCode(),

            'status' => $entity->getStatus()->value(),
            'detail_info' => $this->encodeJson($entity->getDetailInfo()->toArray()),
            SyncMdb::field() => $entity->getSyncMdbValue(),
            LockVersion::field() => $lockVersion,
        ];
    }

    protected function mdbSchemaClass(): string
    {
        return MdbEmployeeDivisionSchema::class;
    }

    protected function listColumns(): array
    {
        return ['id', 'name', 'code', 'status', 'detail_info', 'sync_mdb', 'lock_version'];
    }

    protected function exactMatchColumns(): array
    {
        return ['id', 'status', 'sync_mdb'];
    }

    protected function ilikeColumns(): array
    {
        return ['name', 'code'];
    }
}

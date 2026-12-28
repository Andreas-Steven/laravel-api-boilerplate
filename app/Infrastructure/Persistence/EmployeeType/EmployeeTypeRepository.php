<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\EmployeeType;

use App\Domain\EmployeeType\Entity\EmployeeType;
use App\Domain\EmployeeType\Repository\EmployeeTypeRepositoryInterface;
use App\Domain\Shared\ValueObject\DetailInfo;
use App\Domain\Shared\ValueObject\LockVersion;
use App\Domain\Shared\ValueObject\ResourceStatus;
use App\Domain\Shared\ValueObject\SyncMdb;
use App\Infrastructure\Persistence\AbstractPgsqlRepository;

final class EmployeeTypeRepository extends AbstractPgsqlRepository implements EmployeeTypeRepositoryInterface
{
    public const TABLE_NAME = 'employee_type';

    public function getResource(): string
    {
        return EmployeeType::RESOURCE;
    }

    public function findById(int $id, ?int $status = null): ?EmployeeType
    {
        /** @var ?EmployeeType */
        return $this->findEntityById($id, $status);
    }

    public function findByName(string $name, ?int $status = null): ?EmployeeType
    {
        /** @var ?EmployeeType */
        return $this->findEntityByName($name, $status);
    }

    /**
     * @param  array<int, int>  $ids
     * @return array<int, EmployeeType>
     */
    public function findByIds(array $ids): array
    {
        return $this->findEntitiesByIds($ids);
    }

    public function insert(EmployeeType $entity): EmployeeType
    {
        /** @var EmployeeType */
        return $this->performInsert($entity);
    }

    public function update(EmployeeType $entity): EmployeeType
    {
        /** @var EmployeeType */
        return $this->performUpdate($entity);
    }

    public function delete(EmployeeType $entity): EmployeeType
    {
        /** @var EmployeeType */
        return $this->performDelete($entity);
    }

    public function restore(int $id): ?EmployeeType
    {
        /** @var ?EmployeeType */
        return $this->performRestore($id);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function reconstituteFromRow(array $row): EmployeeType
    {
        return EmployeeType::reconstitute(
            id: (int) $row['id'],
            name: $row['name'],

            status: ResourceStatus::from((int) $row['status']),
            detailInfo: DetailInfo::fromJson($row['detail_info']),
            syncMdb: SyncMdb::fromInt($row[SyncMdb::field()] !== null ? (int) $row[SyncMdb::field()] : null),
            lockVersion: LockVersion::fromInt((int) $row[LockVersion::field()]),
        );
    }

    /**
     * @param  EmployeeType  $entity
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
        return MdbEmployeeTypeSchema::class;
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

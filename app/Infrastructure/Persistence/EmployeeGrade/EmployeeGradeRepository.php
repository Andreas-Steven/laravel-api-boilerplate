<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\EmployeeGrade;

use App\Domain\EmployeeGrade\Entity\EmployeeGrade;
use App\Domain\EmployeeGrade\Repository\EmployeeGradeRepositoryInterface;
use App\Domain\Shared\ValueObject\DetailInfo;
use App\Domain\Shared\ValueObject\LockVersion;
use App\Domain\Shared\ValueObject\ResourceStatus;
use App\Domain\Shared\ValueObject\SyncMdb;
use App\Infrastructure\Persistence\AbstractPgsqlRepository;

final class EmployeeGradeRepository extends AbstractPgsqlRepository implements EmployeeGradeRepositoryInterface
{
    public const TABLE_NAME = 'employee_grade';

    public function getResource(): string
    {
        return EmployeeGrade::RESOURCE;
    }

    public function findById(int $id, ?int $status = null): ?EmployeeGrade
    {
        /** @var ?EmployeeGrade */
        return $this->findEntityById($id, $status);
    }

    public function findByName(string $name, ?int $status = null): ?EmployeeGrade
    {
        /** @var ?EmployeeGrade */
        return $this->findEntityByName($name, $status);
    }

    /**
     * @param  array<int, int>  $ids
     * @return array<int, EmployeeGrade>
     */
    public function findByIds(array $ids): array
    {
        return $this->findEntitiesByIds($ids);
    }

    public function insert(EmployeeGrade $entity): EmployeeGrade
    {
        /** @var EmployeeGrade */
        return $this->performInsert($entity);
    }

    public function update(EmployeeGrade $entity): EmployeeGrade
    {
        /** @var EmployeeGrade */
        return $this->performUpdate($entity);
    }

    public function delete(EmployeeGrade $entity): EmployeeGrade
    {
        /** @var EmployeeGrade */
        return $this->performDelete($entity);
    }

    public function restore(int $id): ?EmployeeGrade
    {
        /** @var ?EmployeeGrade */
        return $this->performRestore($id);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function reconstituteFromRow(array $row): EmployeeGrade
    {
        return EmployeeGrade::reconstitute(
            id: (int) $row['id'],
            name: $row['name'],
            level: (int) $row['level'],

            status: ResourceStatus::from((int) $row['status']),
            detailInfo: DetailInfo::fromJson($row['detail_info']),
            syncMdb: SyncMdb::fromInt($row[SyncMdb::field()] !== null ? (int) $row[SyncMdb::field()] : null),
            lockVersion: LockVersion::fromInt((int) $row[LockVersion::field()]),
        );
    }

    /**
     * @param  EmployeeGrade  $entity
     * @return array<string, mixed>
     */
    protected function mapEntityToTable(object $entity, int $lockVersion): array
    {
        return [
            'name' => $entity->getName(),
            'level' => $entity->getLevel(),

            'status' => $entity->getStatus()->value(),
            'detail_info' => $this->encodeJson($entity->getDetailInfo()->toArray()),
            SyncMdb::field() => $entity->getSyncMdbValue(),
            LockVersion::field() => $lockVersion,
        ];
    }

    protected function mdbSchemaClass(): string
    {
        return MdbEmployeeGradeSchema::class;
    }

    protected function listColumns(): array
    {
        return ['id', 'name', 'level', 'status', 'detail_info', 'sync_mdb', 'lock_version'];
    }

    protected function exactMatchColumns(): array
    {
        return ['id', 'status', 'level', 'sync_mdb'];
    }

    protected function ilikeColumns(): array
    {
        return ['name'];
    }
}

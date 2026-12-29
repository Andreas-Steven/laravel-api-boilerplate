<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\TestModule;

use App\Domain\Shared\ValueObject\DetailInfo;
use App\Domain\Shared\ValueObject\LockVersion;
use App\Domain\Shared\ValueObject\ResourceStatus;
use App\Domain\Shared\ValueObject\SyncMdb;
use App\Domain\TestModule\Entity\TestModule;
use App\Domain\TestModule\Repository\TestModuleRepositoryInterface;
use App\Infrastructure\Persistence\AbstractPgsqlRepository;

final class TestModuleRepository extends AbstractPgsqlRepository implements TestModuleRepositoryInterface
{
    public const TABLE_NAME = 'test_module';

    public function getResource(): string
    {
        return TestModule::RESOURCE;
    }

    public function findById(int $id, ?int $status = null): ?TestModule
    {
        /** @var ?TestModule */
        return $this->findEntityById($id, $status);
    }

    public function findByName(string $name, ?int $status = null): ?TestModule
    {
        /** @var ?TestModule */
        return $this->findEntityByName($name, $status);
    }

    /**
     * @param  array<int, int>  $ids
     * @return array<int, TestModule>
     */
    public function findByIds(array $ids): array
    {
        return $this->findEntitiesByIds($ids);
    }

    public function insert(TestModule $entity): TestModule
    {
        /** @var TestModule */
        return $this->performInsert($entity);
    }

    public function update(TestModule $entity): TestModule
    {
        /** @var TestModule */
        return $this->performUpdate($entity);
    }

    public function delete(TestModule $entity): TestModule
    {
        /** @var TestModule */
        return $this->performDelete($entity);
    }

    public function restore(int $id): ?TestModule
    {
        /** @var ?TestModule */
        return $this->performRestore($id);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function reconstituteFromRow(array $row): TestModule
    {
        return TestModule::reconstitute(
            id: (int) $row['id'],
            name: $row['name'],
            status: ResourceStatus::from((int) $row['status']),
            detailInfo: DetailInfo::fromJson(is_string($row['detail_info'] ?? null) ? $row['detail_info'] : null),
            syncMdb: SyncMdb::fromInt(isset($row[SyncMdb::field()]) && $row[SyncMdb::field()] !== null ? (int) $row[SyncMdb::field()] : null),
            lockVersion: LockVersion::fromInt((int) $row[LockVersion::field()]),
        );
    }

    /**
     * @param  TestModule  $entity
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
        return MdbTestModuleSchema::class;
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

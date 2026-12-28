<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Customer;

use App\Domain\Customer\Entity\Customer;
use App\Domain\Customer\Repository\CustomerRepositoryInterface;
use App\Domain\Shared\ValueObject\DetailInfo;
use App\Domain\Shared\ValueObject\LockVersion;
use App\Domain\Shared\ValueObject\ResourceStatus;
use App\Domain\Shared\ValueObject\SyncMdb;
use App\Infrastructure\Persistence\AbstractPgsqlRepository;

final class CustomerRepository extends AbstractPgsqlRepository implements CustomerRepositoryInterface
{
    public const TABLE_NAME = 'customer';

    public function getResource(): string
    {
        return Customer::RESOURCE;
    }

    public function findById(int $id, ?int $status = null): ?Customer
    {
        /** @var ?Customer */
        return $this->findEntityById($id, $status);
    }

    public function findByName(string $name, ?int $status = null): ?Customer
    {
        /** @var ?Customer */
        return $this->findEntityByName($name, $status);
    }

    /**
     * @param  array<int, int>  $ids
     * @return array<int, Customer>
     */
    public function findByIds(array $ids): array
    {
        return $this->findEntitiesByIds($ids);
    }

    public function insert(Customer $entity): Customer
    {
        /** @var Customer */
        return $this->performInsert($entity);
    }

    public function update(Customer $entity): Customer
    {
        /** @var Customer */
        return $this->performUpdate($entity);
    }

    public function delete(Customer $entity): Customer
    {
        /** @var Customer */
        return $this->performDelete($entity);
    }

    public function restore(int $id): ?Customer
    {
        /** @var ?Customer */
        return $this->performRestore($id);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function reconstituteFromRow(array $row): Customer
    {
        return Customer::reconstitute(
            id: (int) $row['id'],
            name: $row['name'],
            status: ResourceStatus::from((int) $row['status']),
            detailInfo: DetailInfo::fromJson(is_string($row['detail_info'] ?? null) ? $row['detail_info'] : null),
            syncMdb: SyncMdb::fromInt(isset($row[SyncMdb::field()]) && $row[SyncMdb::field()] !== null ? (int) $row[SyncMdb::field()] : null),
            lockVersion: LockVersion::fromInt((int) $row[LockVersion::field()]),
        );
    }

    /**
     * @param  Customer  $entity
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
        return MdbCustomerSchema::class;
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

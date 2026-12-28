<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Example;

use App\Domain\Example\Entity\Example;
use App\Domain\Example\Repository\ExampleRepositoryInterface;
use App\Domain\Example\ValueObject\Contact;
use App\Domain\Shared\ValueObject\DetailInfo;
use App\Domain\Shared\ValueObject\LockVersion;
use App\Domain\Shared\ValueObject\ResourceStatus;
use App\Domain\Shared\ValueObject\SyncMdb;
use App\Infrastructure\Persistence\AbstractPgsqlRepository;

final class ExampleRepository extends AbstractPgsqlRepository implements ExampleRepositoryInterface
{
    public const TABLE_NAME = 'example';

    public function getResource(): string
    {
        return Example::RESOURCE;
    }

    public function findById(int $id, ?int $status = null): ?Example
    {
        /** @var ?Example */
        return $this->findEntityById($id, $status);
    }

    public function findByName(string $name, ?int $status = null): ?Example
    {
        /** @var ?Example */
        return $this->findEntityByName($name, $status);
    }

    /**
     * @param  array<int, int>  $ids
     * @return array<int, Example>
     */
    public function findByIds(array $ids): array
    {
        return $this->findEntitiesByIds($ids);
    }

    public function insert(Example $entity): Example
    {
        /** @var Example */
        return $this->performInsert($entity);
    }

    public function update(Example $entity): Example
    {
        /** @var Example */
        return $this->performUpdate($entity);
    }

    public function delete(Example $entity): Example
    {
        /** @var Example */
        return $this->performDelete($entity);
    }

    public function restore(int $id): ?Example
    {
        /** @var ?Example */
        return $this->performRestore($id);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function reconstituteFromRow(array $row): Example
    {
        $contact = $this->castToArray($row['contact'] ?? null);

        return Example::reconstitute(
            id: (int) $row['id'],
            name: $row['name'],
            status: ResourceStatus::from((int) $row['status']),
            detailInfo: DetailInfo::fromJson(is_string($row['detail_info'] ?? null) ? $row['detail_info'] : null),
            contact: $contact !== [] ? Contact::fromArray($contact) : null,
            syncMdb: SyncMdb::fromInt(isset($row[SyncMdb::field()]) && $row[SyncMdb::field()] !== null ? (int) $row[SyncMdb::field()] : null),
            lockVersion: LockVersion::fromInt((int) $row[LockVersion::field()]),
        );
    }

    /**
     * @param  Example  $entity
     * @return array<string, mixed>
     */
    protected function mapEntityToTable(object $entity, int $lockVersion): array
    {
        return [
            'name' => $entity->getName(),
            'status' => $entity->getStatus()->value(),
            'contact' => $this->encodeJson($entity->getContact()?->toArray() ?? []),
            'detail_info' => $this->encodeJson($entity->getDetailInfo()->toArray()),
            SyncMdb::field() => $entity->getSyncMdbValue(),
            LockVersion::field() => $lockVersion,
        ];
    }

    protected function mdbSchemaClass(): string
    {
        return MdbExampleSchema::class;
    }

    protected function listColumns(): array
    {
        return ['id', 'name', 'status', 'contact', 'detail_info', 'sync_mdb', 'lock_version'];
    }

    /**
     * Kolom JSON selain detail_info yang perlu di-decode di list response.
     */
    protected function listJsonKeys(): array
    {
        return ['contact'];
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

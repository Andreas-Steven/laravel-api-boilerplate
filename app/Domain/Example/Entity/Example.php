<?php

declare(strict_types=1);

namespace App\Domain\Example\Entity;

use App\Domain\Example\ValueObject\Contact;
use App\Domain\Shared\Concerns\Entity\Descriptive;
use App\Domain\Shared\Concerns\Entity\Identifiable;
use App\Domain\Shared\Concerns\Entity\Stateful;
use App\Domain\Shared\ValueObject\DetailInfo;
use App\Domain\Shared\ValueObject\LockVersion;
use App\Domain\Shared\ValueObject\ResourceStatus;
use App\Domain\Shared\ValueObject\SyncMdb;
use App\Shared\Exception\BadRequestException;
use App\Shared\ValueObject\Message;

/**
 * Example Entity (Aggregate Root)
 *
 * Referensi pengembangan modul: field standar (id, name, status,
 * detail_info) plus satu kolom JSON ber-ValueObject (contact) —
 * lihat App\Domain\Example\ValueObject\Contact.
 */
final class Example
{
    use Descriptive, Identifiable, Stateful;

    public const RESOURCE = 'Example';

    private LockVersion $lockVersion;

    protected function __construct(
        private readonly ?int $id,
        private string $name,
        private ResourceStatus $status,
        private DetailInfo $detailInfo,
        private ?Contact $contact = null,
        private ?SyncMdb $syncMdb = null,
        ?LockVersion $lockVersion = null,
    ) {
        $this->resource = self::RESOURCE;
        $this->lockVersion = $lockVersion ?? LockVersion::create();
    }

    public static function getResource(): string
    {
        return self::RESOURCE;
    }

    public static function create(
        string $name,
        ResourceStatus $status,
        DetailInfo $detailInfo,
        ?Contact $contact = null,
        ?SyncMdb $syncMdb = null,
    ): self {
        self::guardInitialStatus(
            status: $status,
            resource: self::RESOURCE
        );

        return new self(
            id: null,
            name: $name,
            status: $status,
            detailInfo: $detailInfo,
            contact: $contact,
            syncMdb: $syncMdb,
            lockVersion: LockVersion::create()
        );
    }

    public static function reconstitute(
        int $id,
        string $name,
        ResourceStatus $status,
        DetailInfo $detailInfo,
        ?Contact $contact = null,
        ?SyncMdb $syncMdb = null,
        ?LockVersion $lockVersion = null,
    ): self {
        return new self(
            id: $id,
            name: $name,
            status: $status,
            detailInfo: $detailInfo,
            contact: $contact,
            syncMdb: $syncMdb,
            lockVersion: $lockVersion ?? LockVersion::create()
        );
    }

    public function getContact(): ?Contact
    {
        return $this->contact;
    }

    public function updateContact(?Contact $contact): void
    {
        if ($contact !== null) {
            $this->contact = $contact;
        }
    }

    /**
     * Ringkasan untuk embedding referensi di detail_info modul lain.
     *
     * @return array<string, mixed>
     */
    public function toPersistence(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'status' => $this->status->value(),
            'contact' => $this->contact?->toArray(),
            'detail_info' => $this->detailInfo->toArray(),
            'sync_mdb' => $this->getSyncMdbValue(),
            'lock_version' => $this->getLockVersion()->value(),
        ];
    }

    public function restore(): void
    {
        if (! $this->status->isDeleted()) {
            throw new BadRequestException(
                translate: Message::create(
                    key: 'resource.not_deleted',
                    params: [
                        'resource' => self::RESOURCE,
                        'id' => $this->id,
                    ]
                )
            );
        }

        $this->status = ResourceStatus::restored();
    }
}

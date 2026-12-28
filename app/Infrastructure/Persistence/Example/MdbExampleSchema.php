<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Example;

use App\Domain\Example\Entity\Example;
use MongoDB\BSON\UTCDateTime;

final class MdbExampleSchema
{
    /**
     * @return array<string, mixed>
     */
    public static function toArray(Example $entity): array
    {
        return [
            'name' => $entity->getName(),
            'status' => $entity->getStatus()->value(),
            'contact' => $entity->getContact()?->toArray(),
            'detail_info' => $entity->getDetailInfo()->toArray(),
            'lock_version' => $entity->getLockVersion()->value(),
            'sync_at' => new UTCDateTime,
        ];
    }
}

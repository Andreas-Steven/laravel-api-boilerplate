<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\TestModule;

use App\Domain\TestModule\Entity\TestModule;
use MongoDB\BSON\UTCDateTime;

final class MdbTestModuleSchema
{
    /**
     * @return array<string, mixed>
     */
    public static function toArray(TestModule $entity): array
    {
        return [
            'name' => $entity->getName(),
            'status' => $entity->getStatus()->value(),
            'detail_info' => $entity->getDetailInfo()->toArray(),
            'lock_version' => $entity->getLockVersion()->value(),
            'sync_at' => new UTCDateTime,
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Customer;

use App\Domain\Customer\Entity\Customer;
use MongoDB\BSON\UTCDateTime;

final class MdbCustomerSchema
{
    /**
     * @return array<string, mixed>
     */
    public static function toArray(Customer $entity): array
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

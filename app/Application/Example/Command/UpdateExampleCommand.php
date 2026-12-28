<?php

declare(strict_types=1);

namespace App\Application\Example\Command;

final readonly class UpdateExampleCommand
{
    public function __construct(
        public int $id,
        public ?string $name,
        public ?int $status,
        public ?array $contact,
        public ?array $detailInfo,
        public ?int $lockVersion,
    ) {}

    public static function create(
        int $id,
        ?string $name = null,
        ?int $status = null,
        ?array $contact = null,
        ?array $detailInfo = null,
        ?int $lockVersion = null,
    ): self {
        return new self(
            id: $id,
            name: $name,
            status: $status,
            contact: $contact,
            detailInfo: $detailInfo,
            lockVersion: $lockVersion,
        );
    }
}

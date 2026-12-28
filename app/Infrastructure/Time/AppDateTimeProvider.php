<?php

declare(strict_types=1);

namespace App\Infrastructure\Time;

use App\Domain\Shared\Contract\DateTimeProviderInterface;
use DateTimeImmutable;
use DateTimeZone;

final class AppDateTimeProvider implements DateTimeProviderInterface
{
    public function __construct(
        private readonly string $timezone = 'UTC'
    ) {}

    public function object(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone($this->timezone));
    }

    public function database(): string
    {
        return $this->object()->format('Y-m-d H:i:s');
    }

    public function iso8601(): string
    {
        return $this->object()
            ->setTimezone(new DateTimeZone('UTC'))
            ->format('Y-m-d\TH:i:s\Z');
    }
}

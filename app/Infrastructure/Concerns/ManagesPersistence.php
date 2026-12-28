<?php

declare(strict_types=1);

namespace App\Infrastructure\Concerns;

use App\Domain\Shared\ValueObject\DetailInfo;
use App\Domain\Shared\ValueObject\LockVersion;
use App\Shared\Exception\NotFoundException;
use App\Shared\Exception\OptimisticLockException;
use App\Shared\ValueObject\LockVersionConfig;
use App\Shared\ValueObject\Message;
use Illuminate\Database\Query\Builder;

trait ManagesPersistence
{
    protected LockVersionConfig $lockVersionConfig;

    public function getResource(): string
    {
        return str_ireplace('Repository', '', (new \ReflectionClass($this))->getShortName());
    }

    /**
     * Stream rows sebagai generator agar hemat memori.
     *
     * @param  array<int, string>  $jsonKeys  kolom JSON selain detail_info yang perlu di-decode
     */
    private function streamRows(Builder $query, array $jsonKeys = []): iterable
    {
        foreach ($query->cursor() as $row) {
            $row = (array) $row;

            // 1. Domain Logic encapsulated in Value Object
            $row['detail_info'] = DetailInfo::fromJson($row['detail_info'] ?? '')->toArray();

            // 2. Generic Logic encapsulated in a helper or VO
            foreach ($jsonKeys as $key) {
                $row[$key] = $this->castToArray($row[$key] ?? null);
            }

            yield $row;
        }
    }

    /**
     * Encapsulates the messy "double-encoded" JSON logic
     */
    protected function castToArray(mixed $value): array
    {
        if (! is_string($value)) {
            return is_array($value) ? $value : [];
        }

        $data = json_decode($value, true);

        // Handle the double-encoded case: "{\"key\": \"val\"}"
        if (is_string($data)) {
            $data = json_decode($data, true);
        }

        return is_array($data) ? $data : [];
    }

    /**
     * Encode value object/array menjadi JSON string untuk kolom json pgsql.
     */
    protected function encodeJson(mixed $value): string
    {
        return json_encode($value ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    protected function isOptimisticLockEnabled(object $entity): bool
    {
        $className = (new \ReflectionClass($entity))->getShortName();

        return $this->lockVersionConfig->isEnabledForRepository($className);
    }

    protected function hasOptimisticLockEnabled(string $className): bool
    {
        return $this->lockVersionConfig->isEnabledForRepository($className);
    }

    public function setLockVersionConfig(LockVersionConfig $lockVersionConfig): void
    {
        $this->lockVersionConfig = $lockVersionConfig;
    }

    public function verifyLockVersion(object $entity, ?int $version): void
    {
        if ($version === null || ! $this->hasOptimisticLockEnabled($this->getResource())) {
            return;
        }

        if (! $entity->getLockVersion()->equals(LockVersion::fromInt($version))) {
            throw new OptimisticLockException(
                translate: Message::create(
                    key: 'optimistic.lock.failed',
                    params: [
                        'resource' => defined('static::RESOURCE') ? static::RESOURCE : 'resource',
                        'version' => $version,
                    ]
                )
            );
        }
    }

    public function upgradeEntityLockVersion(object $entity): LockVersion
    {
        if ($this->hasOptimisticLockEnabled($this->getResource())) {
            $entity->upgradeLockVersion();
        }

        return $entity->getLockVersion();
    }

    private function handlePersistenceFailure(object $entity, bool $checkLock = true): void
    {
        $resourceName = defined(get_class($entity).'::RESOURCE') ? $entity::RESOURCE : 'resource';

        // Jika kita ingin mengecek lock dan lock aktif
        if ($checkLock && $this->isOptimisticLockEnabled($entity)) {
            throw new OptimisticLockException(
                translate: Message::create(
                    key: 'optimistic.lock.failed',
                    params: ['resource' => $resourceName]
                )
            );
        }

        throw new NotFoundException(
            translate: Message::create(
                key: 'resource.not_found',
                params: [
                    'resource' => $resourceName,
                    'id' => $entity->getId(),
                ]
            )
        );
    }

    /**
     * Kondisi where untuk update dengan optimistic lock.
     *
     * @return array<int, array{0: string, 1: string, 2: mixed}>
     */
    private function buildLockConditions(object $entity, int $currentLockVersion): array
    {
        $conditions = [['id', '=', $entity->getId()]];
        if ($this->isOptimisticLockEnabled($entity)) {
            $conditions[] = [LockVersion::field(), '=', $currentLockVersion];
        }

        return $conditions;
    }

    /**
     * Terapkan kondisi tuple hasil buildLockConditions ke builder.
     *
     * @param  array<int, array{0: string, 1: string, 2: mixed}>  $conditions
     */
    private function applyConditions(Builder $query, array $conditions): Builder
    {
        foreach ($conditions as [$column, $operator, $value]) {
            $query->where($column, $operator, $value);
        }

        return $query;
    }
}

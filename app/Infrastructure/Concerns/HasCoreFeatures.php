<?php

declare(strict_types=1);

namespace App\Infrastructure\Concerns;

use App\Infrastructure\Security\CurrentUser;
use App\Shared\Enums\RecordStatus;
use Illuminate\Database\Query\Builder;

/**
 * Scope query umum untuk repository.
 *
 * Scope dikembalikan sebagai tuple [column, operator, value] agar bisa
 * diterapkan ke Illuminate Query Builder via applyScope().
 */
trait HasCoreFeatures
{
    private ?CurrentUser $currentUser = null;

    public function setCurrentUser(CurrentUser $currentUser): void
    {
        $this->currentUser = $currentUser;
    }

    /**
     * Super admin boleh melihat data terhapus; selain itu selalu diskope.
     *
     * @return array{0: string, 1: string, 2: mixed}|array{}
     */
    public function scopeWhereNotDeleted(?string $app = 'api'): array
    {
        if ($this->currentUser !== null && $this->currentUser->getActor()?->isSuperAdmin($app)) {
            return [];
        }

        return ['status', '<>', RecordStatus::DELETED->value];
    }

    /**
     * @return array{0: string, 1: string, 2: mixed}|array{}
     */
    public function scopeByStatus(?int $status): array
    {
        if ($status === null) {
            return [];
        }

        return ['status', '=', $status];
    }

    /**
     * @return array{0: string, 1: string, 2: mixed}
     */
    public function scopeWhereDeleted(): array
    {
        return ['status', '=', RecordStatus::DELETED->value];
    }

    /**
     * Terapkan scope tuple ke query builder; no-op untuk scope kosong.
     *
     * @param  array{0: string, 1: string, 2: mixed}|array{}  $scope
     */
    protected function applyScope(Builder $query, array $scope): Builder
    {
        if ($scope !== []) {
            $query->where($scope[0], $scope[1], $scope[2]);
        }

        return $query;
    }

    /**
     * @return array{status: int}
     */
    public function getDeletedState(): array
    {
        return [
            'status' => RecordStatus::DELETED->value,
        ];
    }
}

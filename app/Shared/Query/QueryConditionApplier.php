<?php

declare(strict_types=1);

namespace App\Shared\Query;

use Illuminate\Database\Query\Builder;

/**
 * Query Condition Applier
 *
 * Helper terpusat untuk menerapkan filter/sort/pagination ke Illuminate
 * Query Builder — padanan versi yiisoft/db di proyek Yii3.
 */
final class QueryConditionApplier
{
    /**
     * Terapkan filter exact-match hanya untuk kolom yang di-whitelist.
     *
     * @param  array<string, mixed>  $filters
     * @param  array<int, string>  $allowedColumns
     */
    public function filterByExactMatch(Builder $query, array $filters, array $allowedColumns): Builder
    {
        $whitelisted = array_intersect_key($filters, array_flip($allowedColumns));
        $activeFilters = array_filter($whitelisted, fn ($v) => $v !== null && $v !== '');

        foreach ($activeFilters as $column => $value) {
            $query->where($column, '=', $value);
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $conditions
     */
    public function andWhere(Builder $query, array $conditions): Builder
    {
        foreach ($conditions as $column => $value) {
            if ($this->isFilled($value)) {
                $query->where($column, '=', $value);
            }
        }

        return $query;
    }

    /**
     * AND LIKE per kondisi.
     *
     * @param  array<string, mixed>  $conditions
     */
    public function andLike(Builder $query, string $operator, array $conditions): Builder
    {
        foreach ($conditions as $column => $value) {
            if ($this->isFilled($value)) {
                $query->where($column, $operator, $value);
            }
        }

        return $query;
    }

    /**
     * Grup OR dari beberapa kondisi LIKE, dibungkus dalam satu AND.
     *
     * @param  array<string, mixed>  $conditions
     */
    public function orLike(Builder $query, string $operator, array $conditions): Builder
    {
        $filled = array_filter($conditions, fn ($v) => $this->isFilled($v));

        if ($filled !== []) {
            $query->where(function (Builder $q) use ($filled, $operator) {
                foreach ($filled as $column => $value) {
                    $q->orWhere($column, $operator, $value);
                }
            });
        }

        return $query;
    }

    /**
     * Grup OR dari kondisi exact-match, dibungkus dalam satu AND.
     *
     * @param  array<string, mixed>  $conditions
     */
    public function orWhere(Builder $query, array $conditions): Builder
    {
        $filled = array_filter($conditions, fn ($v) => $this->isFilled($v));

        if ($filled !== []) {
            $query->where(function (Builder $q) use ($filled) {
                foreach ($filled as $column => $value) {
                    $q->orWhere($column, '=', $value);
                }
            });
        }

        return $query;
    }

    /**
     * @param  array<string, array<int, mixed>>  $conditions
     */
    public function andIn(Builder $query, array $conditions): Builder
    {
        foreach ($conditions as $column => $values) {
            if (is_array($values) && $values !== []) {
                $query->whereIn($column, $values);
            }
        }

        return $query;
    }

    private function isFilled(mixed $value): bool
    {
        return $value !== null && $value !== '';
    }
}

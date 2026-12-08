<?php

namespace App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

readonly class IndexQueryService
{
    public function __construct(
        private Builder $query,
        private array   $params = [],
    )
    {
    }

    public static function for(Builder $query, array $params = []): self
    {
        return new self($query, $params);
    }

    public function search(string ...$fields): self
    {
        $search = mb_strtolower(trim($this->params['search'] ?? ''));

        if ($search === '' || $fields === []) {
            return $this;
        }

        $this->query->where(function (Builder $query) use ($fields, $search): void {
            foreach ($fields as $field) {
                $query->orWhere($field, 'ilike', "%{$search}%");
            }
        });

        return $this;
    }

    public function sort(
        array  $columns,
        string $default = 'created_at',
        string $defaultDirection = 'desc',
    ): self
    {
        $sort = $this->params['sort'] ?? $default;
        $direction = $this->params['direction'] ?? $defaultDirection;

        if (!in_array($sort, $columns, true)) {
            $sort = $default;
        }

        if (!in_array($direction, ['asc', 'desc'], true)) {
            $direction = $defaultDirection;
        }

        $this->query
            ->orderBy($sort, $direction)
            ->orderByDesc('id');

        return $this;
    }

    public function paginate(): LengthAwarePaginator
    {
        $perPage = (int)($this->params['per_page'] ?? 15);
        $perPage = max(1, min($perPage, 100));

        return $this->query
            ->paginate($perPage)
            ->withQueryString();
    }

    public function builder(): Builder
    {
        return $this->query;
    }
}

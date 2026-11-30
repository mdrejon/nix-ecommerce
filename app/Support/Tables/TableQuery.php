<?php

namespace App\Support\Tables;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class TableQuery
{
    public function __construct(
        protected Builder $query,
        protected Request $request,
    ) {}

    public static function for(Builder $query, Request $request): self
    {
        return new self($query, $request);
    }

    /**
     * Apply LIKE search across one or more columns (supports 'relation.column').
     *
     * @param  array<int, string>  $columns
     */
    public function search(array $columns): self
    {
        $term = trim((string) $this->request->input('search', ''));

        if ($term === '' || $columns === []) {
            return $this;
        }

        $this->query->where(function (Builder $q) use ($columns, $term): void {
            foreach ($columns as $column) {
                if (str_contains($column, '.')) {
                    [$relation, $relColumn] = explode('.', $column, 2);
                    $q->orWhereHas($relation, fn (Builder $rel) => $rel->where($relColumn, 'like', "%{$term}%"));
                } else {
                    $q->orWhere($q->qualifyColumn($column), 'like', "%{$term}%");
                }
            }
        });

        return $this;
    }

    /**
     * Apply allow-listed sorting from ?sort=&direction= (the panel DataTable sends `dir`, accepted as an alias).
     *
     * @param  array<int, string>  $allowed
     */
    public function sortable(array $allowed, string $defaultSort = 'created_at', string $defaultDirection = 'desc'): self
    {
        $sort = (string) $this->request->input('sort', $defaultSort);
        $direction = strtolower((string) $this->request->input('direction', $this->request->input('dir', $defaultDirection)));

        if (! in_array($sort, $allowed, true)) {
            $sort = $defaultSort;
        }

        if (! in_array($direction, ['asc', 'desc'], true)) {
            $direction = $defaultDirection;
        }

        $this->query->orderBy($this->query->qualifyColumn($sort), $direction);

        return $this;
    }

    /**
     * Apply allow-listed filters from ?filter[key]=value, falling back to a top-level ?key=value
     * (the panel list pages send filters as top-level query parameters).
     *
     * @param  array<int|string, string|callable>  $allowedFilters
     */
    public function filters(array $allowedFilters): self
    {
        $filters = (array) $this->request->input('filter', []);

        foreach ($allowedFilters as $key => $handler) {
            $filterName = is_int($key) ? (string) $handler : $key;

            if (array_key_exists($filterName, $filters)) {
                $value = $filters[$filterName];
            } elseif ($this->request->query->has($filterName) && ! is_array($this->request->query($filterName))) {
                $value = $this->request->query($filterName);
            } else {
                continue;
            }

            if ($value === null || $value === '') {
                continue;
            }

            if (is_callable($handler) && ! is_string($handler)) {
                $handler($this->query, $value);
            } else {
                $column = is_int($key) ? $filterName : (string) $handler;
                $this->query->where($this->query->qualifyColumn($column), $value);
            }
        }

        return $this;
    }

    /**
     * Paginate with clamped per_page and preserved query string.
     */
    public function paginate(int $defaultPerPage = 25, int $maxPerPage = 100): LengthAwarePaginator
    {
        $perPage = (int) $this->request->input('per_page', $defaultPerPage);
        $perPage = max(1, min($maxPerPage, $perPage));

        return $this->query->paginate($perPage)->withQueryString();
    }
}

<?php

declare(strict_types=1);

namespace LocalVector\Laravel\Pagination;

use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use LocalVector\SearchResult;

/**
 * Wraps a LocalVector SearchResult into Laravel's LengthAwarePaginator.
 *
 * Usage:
 *   $result = LocalVector::index('articles')
 *       ->search(SearchQuery::create()->query('php')->page(1)->pageSize(10));
 *
 *   $paginator = LocalVectorPaginator::fromSearchResult($result);
 *   // Now use it like a normal Laravel paginator:
 *   foreach ($paginator as $hit) { ... }
 *   $paginator->links();
 *   $paginator->total();
 */
class LocalVectorPaginator
{
    /**
     * Build a LengthAwarePaginator from a raw SearchResult.
     *
     * @param  string|null  $path  URL path for pagination links.
     */
    public static function fromSearchResult(
        SearchResult $result,
        ?string $path = null,
    ): LengthAwarePaginator {
        $items = new Collection($result->hits);

        $paginator = new LengthAwarePaginator(
            items: $items,
            total: $result->total,
            perPage: $result->perPage > 0 ? $result->perPage : $items->count(),
            currentPage: $result->page,
            options: [
                'path' => $path ?? request()->path(),
            ],
        );

        $paginator->appends(['q' => request('q')]);

        return $paginator;
    }

    /**
     * Convenience: pass through a SearchResult and return a paginator
     * with the hits wrapped as a simple array (for blade templates).
     */
    public static function simple(SearchResult $result, ?string $path = null): LengthAwarePaginator
    {
        return self::fromSearchResult($result, $path);
    }
}

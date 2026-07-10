<?php

declare(strict_types=1);

namespace LocalVector\Laravel\Tests;

use LocalVector\Hit;
use LocalVector\Laravel\Pagination\LocalVectorPaginator;
use LocalVector\SearchResult;

class PaginatorTest extends TestCase
{
    public function testFromSearchResultBuildsPaginator(): void
    {
        $result = new SearchResult(
            hits: [
                new Hit('1', 0.9, 'laravel', [], 'hybrid'),
                new Hit('2', 0.5, 'php', [], 'hybrid'),
                new Hit('3', 0.3, 'rust', [], 'hybrid'),
            ],
            total: 10,
            page: 1,
            perPage: 3,
            mode: 'hybrid',
            facets: [],
            queryTimeMs: 5,
        );

        $paginator = LocalVectorPaginator::fromSearchResult($result);

        $this->assertSame(10, $paginator->total());
        $this->assertSame(3, $paginator->perPage());
        $this->assertSame(1, $paginator->currentPage());
        $this->assertCount(3, $paginator->items());
        $this->assertSame(4, $paginator->lastPage());

        // Verify hits are accessible as items
        $first = $paginator->first();
        $this->assertSame('1', $first->id);
        $this->assertSame(0.9, $first->score);
    }

    public function testFromSearchResultWithPage2(): void
    {
        $result = new SearchResult(
            hits: [
                new Hit('5', 0.4, 'test', []),
            ],
            total: 10,
            page: 2,
            perPage: 5,
            mode: 'hybrid',
            facets: [],
            queryTimeMs: 3,
        );

        $paginator = LocalVectorPaginator::fromSearchResult($result);

        $this->assertSame(10, $paginator->total());
        $this->assertSame(5, $paginator->perPage());
        $this->assertSame(2, $paginator->currentPage());
        $this->assertCount(1, $paginator->items());
    }

    public function testNoHitsReturnsEmptyPaginator(): void
    {
        $result = new SearchResult(
            hits: [],
            total: 0,
            page: 1,
            perPage: 10,
            mode: 'keyword',
            facets: [],
            queryTimeMs: 0,
        );

        $paginator = LocalVectorPaginator::fromSearchResult($result);

        $this->assertSame(0, $paginator->total());
        $this->assertCount(0, $paginator->items());
        $this->assertSame(1, $paginator->currentPage());
    }
}

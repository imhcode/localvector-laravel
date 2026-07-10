<?php

declare(strict_types=1);

namespace LocalVector\Laravel\Tests;

use LocalVector\Laravel\Scout\LocalVectorEngine;
use LocalVector\SearchQuery;
use LocalVector\SearchResult;

class LocalVectorEngineTest extends TestCase
{
    use MockEngine;

    private LocalVectorEngine $engine;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpMockEngine();

        $client = $this->makeClient();

        $this->engine = new LocalVectorEngine(
            client: $client,
            defaultMode: 'hybrid',
            defaultIndex: 'testing',
        );
    }

    public function testUpdateSendsDocuments(): void
    {
        $this->enqueue(200, ['batch_id' => null, 'total' => 2, 'done' => 2, 'state' => 'done']);

        $models = collect([
            new TestModel(['id' => 1, 'title' => 'Hello']),
            new TestModel(['id' => 2, 'title' => 'World']),
        ]);

        $this->engine->update($models);

        $this->assertSent('POST', '/indexes/testing/documents');
        $this->addToAssertionCount(1);
    }

    public function testDeleteSendsDelete(): void
    {
        $this->enqueue(200, ['deleted' => true, 'id' => '5']);

        $models = collect([new TestModel(['id' => 5])]);

        $this->engine->delete($models);

        $this->assertSent('DELETE', '/indexes/testing/documents/5');
        $this->addToAssertionCount(1);
    }

    public function testSearchReturnsMappedModels(): void
    {
        $this->enqueue(200, [
            'hits' => [
                ['id' => '1', 'score' => 0.9, 'content' => 'laravel', 'metadata' => []],
                ['id' => '2', 'score' => 0.5, 'content' => 'php', 'metadata' => []],
            ],
            'total' => 2,
            'page' => 1,
            'per_page' => 2,
            'mode' => 'hybrid',
            'facets' => [],
            'query_time_ms' => 2,
        ]);

        $builder = new \Laravel\Scout\Builder(
            model: new TestModel(),
            query: 'laravel',
        );

        $results = $this->engine->search($builder);

        $this->assertInstanceOf(SearchResult::class, $results);
        $this->assertCount(2, $results->hits);
        $this->assertSame('1', $results->hits[0]->id);
    }

    public function testPaginateReturnsSearchResult(): void
    {
        $this->enqueue(200, [
            'hits' => [
                ['id' => '3', 'score' => 0.8, 'content' => 'test', 'metadata' => []],
            ],
            'total' => 10,
            'page' => 2,
            'per_page' => 1,
            'mode' => 'hybrid',
            'facets' => [],
            'query_time_ms' => 1,
        ]);

        $builder = new \Laravel\Scout\Builder(
            model: new TestModel(),
            query: 'test',
        );

        $results = $this->engine->paginate($builder, 1, 2);

        $this->assertSame(10, $results->total);
        $this->assertCount(1, $results->hits);
        $this->assertSame(2, $results->page);
    }

    public function testMapReturnsEmptyCollectionForNoHits(): void
    {
        $results = new SearchResult(
            hits: [],
            total: 0,
            page: 1,
            perPage: 0,
            mode: 'hybrid',
            facets: [],
            queryTimeMs: 0,
        );

        $builder = new \Laravel\Scout\Builder(new TestModel(), 'test');
        $mapped = $this->engine->map($builder, $results, new TestModel());

        $this->assertCount(0, $mapped);
    }

    public function testGetTotalCount(): void
    {
        $results = new SearchResult(
            hits: [],
            total: 42,
            page: 1,
            perPage: 10,
            mode: 'hybrid',
            facets: [],
            queryTimeMs: 0,
        );

        $this->assertSame(42, $this->engine->getTotalCount($results));
    }
}

// Test model with Searchable-like behavior
class TestModel extends \Illuminate\Database\Eloquent\Model
{
    protected $table = 'test_models';
    protected $guarded = [];

    public function getScoutKey(): mixed
    {
        return $this->getKey();
    }

    public function getScoutKeyName(): string
    {
        return 'id';
    }

    public function toSearchableArray(): array
    {
        return ['title' => $this->title ?? ''];
    }

    public function localvectorMetadata(): array
    {
        return [];
    }
}

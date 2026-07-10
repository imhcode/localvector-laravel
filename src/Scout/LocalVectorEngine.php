<?php

declare(strict_types=1);

namespace LocalVector\Laravel\Scout;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\LazyCollection;
use Laravel\Scout\Builder;
use Laravel\Scout\Engines\Engine;
use LocalVector\Client as SdkClient;
use LocalVector\Document as SdkDocument;
use LocalVector\SearchQuery as SdkQuery;

/**
 * Scout engine that delegates to the LocalVector SDK.
 *
 * This allows any model using the Searchable trait to be indexed in and
 * searched from LocalVector without writing custom integration code:
 *
 *   $articles = Article::search('laravel tips')->get();
 *
 * For advanced features (hybrid mode, facets, filters, semantic_weight),
 * use the LocalVector facade or the SearchableModel trait instead:
 *
 *   $result = LocalVector::index('articles')->search(
 *       SearchQuery::create()->query('tips')->mode('hybrid')->facets(['category'])
 *   );
 */
class LocalVectorEngine extends Engine
{
    public function __construct(
        private readonly SdkClient $client,
        private readonly string $defaultMode,
        private readonly string $defaultIndex,
    ) {}

    /**
     * Index a collection of models into LocalVector.
     *
     * @param  \Illuminate\Database\Eloquent\Collection  $models
     */
    public function update($models): void
    {
        if ($models->isEmpty()) {
            return;
        }

        $index = $this->indexName($models->first());
        $documents = [];

        foreach ($models as $model) {
            $documents[] = new SdkDocument(
                id: (string) $model->getScoutKey(),
                content: $this->buildSearchableText($model),
                metadata: $this->buildMetadata($model),
            );
        }

        $this->client->index($index)->upsert($documents);
    }

    /**
     * Remove models from the index.
     *
     * @param  \Illuminate\Database\Eloquent\Collection  $models
     */
    public function delete($models): void
    {
        if ($models->isEmpty()) {
            return;
        }

        $index = $this->indexName($models->first());

        foreach ($models as $model) {
            $this->client->index($index)->delete((string) $model->getScoutKey());
        }
    }

    /**
     * Perform a search via Scout's Builder API.
     */
    public function search(Builder $builder): mixed
    {
        $index = $this->indexName($builder->model);
        $limit = $builder->limit ?? 20;
        $page = (int) ($builder->paginate ?? 1);

        $query = SdkQuery::create()
            ->query($builder->query)
            ->mode($this->defaultMode)
            ->topK($limit);

        if ($page > 1) {
            $query->page($page)->pageSize($limit);
        }

        $this->applyWheres($builder, $query);

        return $this->client->index($index)->search($query);
    }

    /**
     * Scout's paginated search. Returns result array with total for pagination.
     */
    public function paginate(Builder $builder, $perPage, $page): mixed
    {
        $index = $this->indexName($builder->model);

        $query = SdkQuery::create()
            ->query($builder->query)
            ->mode($this->defaultMode)
            ->page($page)
            ->pageSize($perPage);

        $this->applyWheres($builder, $query);

        return $this->client->index($index)->search($query);
    }

    /**
     * Map search results back to Eloquent models.
     *
     * @param  mixed  $results
     * @param  \Illuminate\Database\Eloquent\Model  $model
     */
    public function map(Builder $builder, $results, $model): \Illuminate\Database\Eloquent\Collection
    {
        if (empty($results->hits)) {
            return $model->newCollection();
        }

        $ids = [];
        $scores = [];

        foreach ($results->hits as $hit) {
            $ids[] = $hit->id;
            $scores[$hit->id] = $hit->score;
        }

        $models = $model->getScoutModelsByIds($builder, $ids)->keyBy($model->getKeyName());

        return $models->filter(function ($model) use ($ids) {
            return in_array($model->getScoutKey(), $ids);
        })->values();
    }

    /**
     * Return total count of results.
     *
     * @param  mixed  $results
     */
    public function getTotalCount($results): int
    {
        return $results->total ?? 0;
    }

    /**
     * Flush all records for a model.
     */
    public function flush($model): void
    {
        $index = $this->indexName($model);
        $this->client->deleteIndex($index);
        $this->client->createIndex($index);
    }

    /**
     * Create the index (called by Scout's import command).
     */
    public function createIndex($name, array $options = []): void
    {
        $this->client->createIndex($name, $options['dimensions'] ?? null);
    }

    /**
     * Delete the index.
     */
    public function deleteIndex($name): void
    {
        $this->client->deleteIndex($name);
    }

    /**
     * Return Scout key IDs from the search results.
     *
     * @param  Builder  $builder
     * @param  mixed    $results
     */
    public function mapIds($results): \Illuminate\Support\Collection
    {
        return collect($results->hits)->pluck('id');
    }

    /**
     * Lazy-load models from search results.
     */
    public function lazyMap(Builder $builder, $results, $model): LazyCollection
    {
        if (empty($results->hits)) {
            return LazyCollection::empty();
        }

        $ids = collect($results->hits)->pluck('id')->all();
        $models = $model->getScoutModelsByIds($builder, $ids)->keyBy($model->getKeyName());

        return LazyCollection::make(function () use ($ids, $models) {
            foreach ($ids as $id) {
                if ($model = $models->get($id)) {
                    yield $model;
                }
            }
        });
    }

    // ===================================================================
    // Helpers
    // ===================================================================

    /**
     * Determine the LocalVector index name for a model.
     */
    private function indexName($model): string
    {
        if (method_exists($model, 'localvectorIndex')) {
            $name = $model->localvectorIndex();
            if (is_string($name) && $name !== '') {
                return $name;
            }
        }

        return $this->defaultIndex;
    }

    /**
     * Concatenate searchable attributes into a single text blob for embedding.
     */
    private function buildSearchableText($model): string
    {
        $attributes = [];

        if (method_exists($model, 'toSearchableArray')) {
            $data = $model->toSearchableArray();
            if (is_array($data)) {
                foreach ($data as $value) {
                    if (is_string($value) || is_numeric($value)) {
                        $attributes[] = (string) $value;
                    }
                }
            }
        }

        if (empty($attributes)) {
            return (string) $model->getScoutKey();
        }

        return implode(' ', $attributes);
    }

    /**
     * Build metadata payload (used for filtering and faceting).
     */
    private function buildMetadata($model): array
    {
        if (method_exists($model, 'localvectorMetadata')) {
            $meta = $model->localvectorMetadata();
            if (is_array($meta)) {
                return $meta;
            }
        }

        return [];
    }

    /**
     * Apply Scout where clauses as LocalVector metadata filters.
     */
    private function applyWheres(Builder $builder, SdkQuery $query): void
    {
        if (empty($builder->wheres)) {
            return;
        }

        foreach ($builder->wheres as $field => $value) {
            $query->filter($field, $value);
        }
    }
}

<?php

declare(strict_types=1);

namespace LocalVector\Laravel\Console;

use Illuminate\Console\Command;
use LocalVector\Client;

class ReindexCommand extends Command
{
    protected $signature = 'localvector:reindex
                            {model : Fully qualified model class name (e.g. App\\Models\\Article)}
                            {--index= : Target index name (default: from model or config)}';

    protected $description = 'Re-index all records of a model';

    public function handle(Client $client): int
    {
        $modelClass = $this->argument('model');

        if (!class_exists($modelClass)) {
            $this->error("Model class '{$modelClass}' not found");
            return self::FAILURE;
        }

        $model = new $modelClass;

        if (!method_exists($model, 'searchable')) {
            $this->error("Model '{$modelClass}' does not use Searchable trait");
            return self::FAILURE;
        }

        $indexName = $this->option('index');
        if ($indexName) {
            // Flush and recreate
            try {
                $client->deleteIndex($indexName);
            } catch (\Throwable) {
                // may not exist
            }
            $client->createIndex($indexName);
        }

        $bar = $this->output->createProgressBar($model::count());
        $bar->start();

        $model::chunk(100, function ($models) use ($client, $indexName, $bar) {
            $index = $client->index($indexName ?? $this->resolveIndex($models->first()));
            $docs = [];
            foreach ($models as $m) {
                $data = method_exists($m, 'toSearchableArray') ? $m->toSearchableArray() : $m->toArray();
                $docs[] = [
                    'id' => (string) $m->getKey(),
                    'content' => implode(' ', array_filter(array_map('strval', $data))),
                    'metadata' => method_exists($m, 'localvectorMetadata') ? $m->localvectorMetadata() : [],
                ];
            }
            $index->upsert($docs);
            $bar->advance(count($models));
        });

        $bar->finish();
        $this->newLine(2);
        $this->info("✓ Re-indexed complete");

        return self::SUCCESS;
    }

    private function resolveIndex($model): string
    {
        if (method_exists($model, 'localvectorIndex')) {
            return $model->localvectorIndex() ?: config('localvector.default_index', 'default');
        }
        return config('localvector.default_index', 'default');
    }
}

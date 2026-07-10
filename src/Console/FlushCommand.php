<?php

declare(strict_types=1);

namespace LocalVector\Laravel\Console;

use Illuminate\Console\Command;
use LocalVector\Client;

class FlushCommand extends Command
{
    protected $signature = 'localvector:flush
                            {index? : Index name to flush (default: read from config)}';

    protected $description = 'Delete and re-create an index (flush all documents)';

    public function handle(Client $client): int
    {
        $index = $this->argument('index') ?? config('localvector.default_index', 'default');

        if (!$this->confirm("Delete all documents in '{$index}' and re-create it?")) {
            return self::SUCCESS;
        }

        try {
            $client->deleteIndex($index);
            $client->createIndex($index);
            $this->info("✓ Index '{$index}' flushed and re-created");
        } catch (\Throwable $e) {
            $this->error("✗ Failed: {$e->getMessage()}");
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}

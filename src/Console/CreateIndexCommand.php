<?php

declare(strict_types=1);

namespace LocalVector\Laravel\Console;

use Illuminate\Console\Command;
use LocalVector\Client;

class CreateIndexCommand extends Command
{
    protected $signature = 'localvector:create-index
                            {name : Index name}
                            {--dimensions= : Vector dimensions (default: 768)}';

    protected $description = 'Create a new search index';

    public function handle(Client $client): int
    {
        $name = $this->argument('name');
        $dim = $this->option('dimensions');

        try {
            $info = $dim
                ? $client->createIndex($name, (int) $dim)
                : $client->createIndex($name);

            $this->info("✓ Index '{$info->name}' created (dim={$info->dimensions})");
        } catch (\Throwable $e) {
            $this->error("✗ Failed: {$e->getMessage()}");
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}

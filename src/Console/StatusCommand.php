<?php

declare(strict_types=1);

namespace LocalVector\Laravel\Console;

use Illuminate\Console\Command;
use LocalVector\Client;

class StatusCommand extends Command
{
    protected $signature = 'localvector:status';

    protected $description = 'Show engine and index status';

    public function handle(Client $client): int
    {
        $this->components->twoColumnDetail('<fg=cyan>Engine</>', '');
        try {
            $health = $client->ping();
            $this->components->twoColumnDetail('Status', $health['status'] ?? 'unknown');
            $this->components->twoColumnDetail('Backend', $health['backend'] ?? '-');
            $this->components->twoColumnDetail('Embedder', $health['embedder'] ?? '-');
            $this->components->twoColumnDetail('Dimensions', (string) ($health['embedder_dim'] ?? '-'));
        } catch (\Throwable $e) {
            $this->components->twoColumnDetail('Connection', "<fg=red>{$e->getMessage()}</>");
        }

        $this->newLine();
        $this->components->twoColumnDetail('<fg=cyan>Indexes</>', '');

        try {
            $indexes = $client->listIndexes();
            if (empty($indexes)) {
                $this->components->twoColumnDetail('(none)', 'create one: php artisan localvector:create-index {name}');
            }
            foreach ($indexes as $idx) {
                $this->components->twoColumnDetail($idx->name, "dim={$idx->dimensions}  id={$idx->id}");
            }
        } catch (\Throwable $e) {
            $this->error("Failed to list indexes: {$e->getMessage()}");
        }

        return self::SUCCESS;
    }
}

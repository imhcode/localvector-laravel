<?php

declare(strict_types=1);

namespace LocalVector\Laravel\Console;

use Illuminate\Console\Command;
use LocalVector\Client;

class InstallCommand extends Command
{
    protected $signature = 'localvector:install {--force : Overwrite existing config}';

    protected $description = 'Publish config and verify engine connection';

    public function handle(Client $client): int
    {
        $published = $this->callSilent('vendor:publish', [
            '--provider' => 'LocalVector\\Laravel\\LocalVectorServiceProvider',
            '--tag' => 'localvector-config',
            '--force' => $this->option('force'),
        ]);

        $this->info('✓ Config published to config/localvector.php');

        try {
            $health = $client->ping();
            $this->info('✓ Engine connected: ' . ($health['status'] ?? 'unknown'));
            $this->line('  Backend: ' . ($health['backend'] ?? '-'));
            $this->line('  Embedder: ' . ($health['embedder'] ?? '-'));
        } catch (\Throwable $e) {
            $this->warn('⚠ Engine unreachable: ' . $e->getMessage());
            $this->line('  Update LOCALVECTOR_URL and LOCALVECTOR_API_KEY in your .env');
        }

        $this->line('');
        $this->line('Next: php artisan localvector:create-index {name}');

        return self::SUCCESS;
    }
}

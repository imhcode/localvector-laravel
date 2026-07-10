<?php

declare(strict_types=1);

namespace LocalVector\Laravel;

use Illuminate\Support\ServiceProvider;
use Laravel\Scout\EngineManager;
use LocalVector\Client as SdkClient;
use LocalVector\Config as SdkConfig;
use LocalVector\Laravel\Scout\LocalVectorEngine;

class LocalVectorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/localvector.php', 'localvector');

        $this->app->singleton(SdkConfig::class, function ($app) {
            $config = $app['config'];

            return new SdkConfig(
                url: rtrim((string) $config->get('localvector.url'), '/'),
                apiKey: (string) $config->get('localvector.api_key'),
                timeout: (int) $config->get('localvector.timeout', 10),
                maxRetries: (int) $config->get('localvector.max_retries', 3),
            );
        });

        $this->app->singleton(SdkClient::class, function ($app) {
            return SdkClient::fromConfig($app->make(SdkConfig::class));
        });

        $this->app->alias(SdkClient::class, 'localvector');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes(
                [__DIR__ . '/../config/localvector.php' => config_path('localvector.php')],
                'localvector-config',
            );

            $this->commands([
                Console\InstallCommand::class,
                Console\CreateIndexCommand::class,
                Console\ReindexCommand::class,
                Console\StatusCommand::class,
                Console\FlushCommand::class,
            ]);
        }

        // Register Scout engine
        if (class_exists(EngineManager::class)) {
            resolve(EngineManager::class)->extend('localvector', function ($app) {
                /** @var SdkClient $client */
                $client = $app->make(SdkClient::class);

                return new LocalVectorEngine(
                    client: $client,
                    defaultMode: (string) $app['config']->get('localvector.default_mode', 'hybrid'),
                    defaultIndex: (string) $app['config']->get('localvector.default_index', 'default'),
                );
            });
        }
    }
}

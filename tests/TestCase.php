<?php

declare(strict_types=1);

namespace LocalVector\Laravel\Tests;

use LocalVector\Laravel\LocalVectorServiceProvider;
use Orchestra\Testbench\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app): array
    {
        return [LocalVectorServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('localvector.url', 'http://localhost:8787');
        $app['config']->set('localvector.api_key', 'test-key');
        $app['config']->set('localvector.default_index', 'testing');
    }

    protected function getPackageAliases($app): array
    {
        return [
            'LocalVector' => \LocalVector\Laravel\Facades\LocalVector::class,
        ];
    }
}

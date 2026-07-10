<?php

declare(strict_types=1);

namespace LocalVector\Laravel\Tests;

use LocalVector\Client;

class ServiceProviderTest extends TestCase
{
    public function testConfigPublished(): void
    {
        $this->assertSame('http://localhost:8787', config('localvector.url'));
        $this->assertSame('test-key', config('localvector.api_key'));
        $this->assertSame('testing', config('localvector.default_index'));
        $this->assertSame('hybrid', config('localvector.default_mode'));
    }

    public function testClientBoundInContainer(): void
    {
        $client = $this->app->make(Client::class);
        $this->assertInstanceOf(Client::class, $client);
    }

    public function testFacadeResolves(): void
    {
        $resolved = $this->app->make('localvector');
        $this->assertInstanceOf(Client::class, $resolved);
    }

    public function testAliasRegistered(): void
    {
        $this->assertTrue($this->app->has('localvector'));
    }
}

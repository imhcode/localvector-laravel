<?php

declare(strict_types=1);

namespace LocalVector\Laravel\Tests;

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response as GuzzleResponse;
use LocalVector\Client;
use LocalVector\Http\Transport;

trait MockEngine
{
    private MockHandler $mockHandler;
    private HandlerStack $stack;

    /** @var array<int, array{request: \Psr\Http\Message\RequestInterface}> */
    public array $sentRequests = [];

    protected function setUpMockEngine(): void
    {
        $this->mockHandler = new MockHandler();
        $this->stack = HandlerStack::create($this->mockHandler);

        $history = Middleware::tap(function ($request) {
            $this->sentRequests[] = ['request' => $request];
        });
        $this->stack->push($history);
    }

    protected function enqueue(int $status, array $body): void
    {
        $this->mockHandler->append(
            new GuzzleResponse($status, ['Content-Type' => 'application/json'], json_encode($body))
        );
    }

    protected function makeClient(string $url = 'http://mock', string $apiKey = 'test-key'): Client
    {
        $guzzle = new \GuzzleHttp\Client(['handler' => $this->stack]);
        $factory = new HttpFactory();

        return new Client(
            new Transport(
                httpClient: $guzzle,
                requestFactory: $factory,
                streamFactory: $factory,
                baseUrl: $url,
                apiKey: $apiKey,
                maxRetries: 0,
            )
        );
    }

    protected function assertSent(string $method, string $path): void
    {
        foreach ($this->sentRequests as $entry) {
            $req = $entry['request'];
            if ($req->getMethod() === $method && $req->getUri()->getPath() === $path) {
                return;
            }
        }
        \PHPUnit\Framework\Assert::fail("Expected request {$method} {$path} was not sent");
    }
}

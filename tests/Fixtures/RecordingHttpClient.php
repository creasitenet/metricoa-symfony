<?php

declare(strict_types=1);

namespace Metricoa\Symfony\Tests\Fixtures;

use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;
use Symfony\Contracts\HttpClient\ResponseStreamInterface;

final class RecordingHttpClient implements HttpClientInterface
{
    /** @var list<array{method: string, url: string, options: array<string, mixed>}> */
    public array $requests = [];

    public function __construct(
        private int $status = 202,
        private ?\Throwable $throw = null,
    ) {
    }

    public function request(string $method, string $url, array $options = []): ResponseInterface
    {
        $this->requests[] = ['method' => $method, 'url' => $url, 'options' => $options];

        if ($this->throw !== null) {
            throw $this->throw;
        }

        return new MockResponse('', ['http_code' => $this->status]);
    }

    public function stream(ResponseInterface|iterable $responses, ?float $timeout = null): ResponseStreamInterface
    {
        throw new \LogicException('Not used by the SDK.');
    }

    public function withOptions(array $options): static
    {
        return $this;
    }
}

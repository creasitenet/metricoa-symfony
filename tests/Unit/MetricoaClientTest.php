<?php

declare(strict_types=1);

namespace Metricoa\Symfony\Tests\Unit;

use Metricoa\Symfony\Client\MetricoaClient;
use Metricoa\Symfony\Config\MetricoaConfig;
use Metricoa\Symfony\Tests\Fixtures\RecordingHttpClient;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class MetricoaClientTest extends TestCase
{
    public function testSendsABatchWithBearerAuth(): void
    {
        $http = new RecordingHttpClient;
        $client = new MetricoaClient($http, $this->config());

        self::assertTrue($client->send([['event' => 'order.paid', 'event_id' => 'abc']]));

        self::assertCount(1, $http->requests);
        $request = $http->requests[0];

        self::assertSame('POST', $request['method']);
        self::assertSame('https://ingest.test/v1/batch', $request['url']);
        self::assertSame('Bearer pk_test', $request['options']['headers']['Authorization']);
        self::assertSame('application/json', $request['options']['headers']['Accept']);
        self::assertSame([['event' => 'order.paid', 'event_id' => 'abc']], $request['options']['json']['events']);
        self::assertSame(2.0, $request['options']['timeout']);
    }

    public function testReturnsFalseOnServerError(): void
    {
        $client = new MetricoaClient(new RecordingHttpClient(500), $this->config());

        self::assertFalse($client->send([['event' => 'order.paid']]));
    }

    public function testReturnsFalseOnTransportError(): void
    {
        $client = new MetricoaClient(
            new RecordingHttpClient(throw: new RuntimeException('network down')),
            $this->config(),
        );

        self::assertFalse($client->send([['event' => 'order.paid']]));
    }

    public function testIsANoOpWhenNotConfigured(): void
    {
        $http = new RecordingHttpClient;
        $client = new MetricoaClient($http, $this->config(ingestUrl: '', key: ''));

        self::assertTrue($client->send([['event' => 'order.paid']]));
        self::assertCount(0, $http->requests);
    }

    private function config(string $ingestUrl = 'https://ingest.test', string $key = 'pk_test'): MetricoaConfig
    {
        return new MetricoaConfig(
            enabled: true,
            ingestUrl: $ingestUrl,
            key: $key,
            service: 'test',
            environment: 'test',
            batchSize: 100,
            timeout: 2.0,
            maxBuffer: 1000,
        );
    }
}

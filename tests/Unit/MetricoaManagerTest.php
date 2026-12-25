<?php

declare(strict_types=1);

namespace Metricoa\Symfony\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use Metricoa\Symfony\Client\MetricoaClient;
use Metricoa\Symfony\Config\MetricoaConfig;
use Metricoa\Symfony\MetricoaManager;
use Metricoa\Symfony\Payload\EventPayloadFactory;
use Metricoa\Symfony\Tests\Fixtures\RecordingHttpClient;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class MetricoaManagerTest extends TestCase
{
    private DateTimeImmutable $timestamp;

    protected function setUp(): void
    {
        $this->timestamp = new DateTimeImmutable('2026-12-11 16:00:00', new DateTimeZone('UTC'));
    }

    public function testFlushesAutomaticallyWhenTheBatchIsFull(): void
    {
        $http = new RecordingHttpClient;
        $manager = $this->manager($http, batchSize: 2);

        $manager->track('first', timestamp: $this->timestamp);
        $manager->track('second', timestamp: $this->timestamp);

        self::assertCount(1, $http->requests);
        self::assertSame(0, $manager->pendingCount());
        self::assertCount(2, $http->requests[0]['options']['json']['events']);
    }

    public function testKeepsTheBufferWhenTheCollectorFails(): void
    {
        $manager = $this->manager(new RecordingHttpClient(503));

        $manager->track('retry.me', timestamp: $this->timestamp);
        $manager->flush();

        self::assertSame(1, $manager->pendingCount());
    }

    public function testFlushesManually(): void
    {
        $http = new RecordingHttpClient;
        $manager = $this->manager($http);

        $manager->track('order.paid', ['amount' => 99], userId: 'u_1', timestamp: $this->timestamp);
        $manager->flush();

        self::assertCount(1, $http->requests);
        $events = $http->requests[0]['options']['json']['events'];
        self::assertSame('order.paid', $events[0]['event']);
        self::assertSame('u_1', $events[0]['user_id']);
        self::assertSame(['amount' => 99], $events[0]['properties']);
    }

    public function testIsANoOpWhenDisabled(): void
    {
        $http = new RecordingHttpClient;
        $manager = $this->manager($http, enabled: false);

        $manager->track('ignored', timestamp: $this->timestamp);
        $manager->flush();

        self::assertCount(0, $http->requests);
        self::assertSame(0, $manager->pendingCount());
    }

    public function testBoundsTheRetryBuffer(): void
    {
        $manager = $this->manager(new RecordingHttpClient(503), batchSize: 10, maxBuffer: 2);

        $manager->track('one', timestamp: $this->timestamp);
        $manager->track('two', timestamp: $this->timestamp);
        $manager->track('three', timestamp: $this->timestamp);
        $manager->flush();

        self::assertSame(2, $manager->pendingCount());
    }

    private function manager(
        RecordingHttpClient $http,
        bool $enabled = true,
        int $batchSize = 100,
        int $maxBuffer = 1000,
    ): MetricoaManager {
        $config = new MetricoaConfig(
            enabled: $enabled,
            ingestUrl: 'https://ingest.test',
            key: 'pk_test',
            service: 'test',
            environment: 'test',
            batchSize: $batchSize,
            timeout: 2.0,
            maxBuffer: $maxBuffer,
        );

        return new MetricoaManager(
            new MetricoaClient($http, $config),
            new EventPayloadFactory,
            $config,
            new NullLogger,
        );
    }
}

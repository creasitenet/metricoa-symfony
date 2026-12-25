<?php

declare(strict_types=1);

namespace Metricoa\Symfony\Tests\Functional;

use Metricoa\Symfony\Client\MetricoaClient;
use Metricoa\Symfony\Config\MetricoaConfig;
use Metricoa\Symfony\DependencyInjection\MetricoaExtension;
use Metricoa\Symfony\Metricoa;
use Metricoa\Symfony\EventListener\FlushListener;
use Metricoa\Symfony\MetricoaManager;
use Metricoa\Symfony\Payload\EventPayloadFactory;
use Metricoa\Symfony\Tests\Fixtures\RecordingHttpClient;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class BundleTest extends TestCase
{
    public function testTheBundleWiresThePublicServiceAndFlushes(): void
    {
        $container = new ContainerBuilder;
        $container->setParameter('kernel.environment', 'test');
        $container->registerExtension(new MetricoaExtension);
        $container->loadFromExtension('metricoa', [
            'ingest_url' => 'https://ingest.test',
            'key' => 'pk_test',
            'service' => 'symfony-test',
            'environment' => 'test',
            'batch_size' => 2,
        ]);

        $container->register(RecordingHttpClient::class)->setPublic(true);
        $container->setAlias(HttpClientInterface::class, RecordingHttpClient::class);
        $container->register(LoggerInterface::class, NullLogger::class);
        $container->compile();

        /** @var Metricoa $tracker */
        $tracker = $container->get('metricoa');
        $tracker->track('order.paid', ['amount' => 99], userId: 'u_1');
        $tracker->track('order.paid', ['amount' => 100], userId: 'u_2');

        /** @var RecordingHttpClient $http */
        $http = $container->get(RecordingHttpClient::class);

        self::assertCount(1, $http->requests);
        self::assertSame(0, $tracker->pendingCount());
        self::assertCount(2, $http->requests[0]['options']['json']['events']);
    }

    public function testTheTerminateListenerSkipsConfiguredPaths(): void
    {
        [$manager, $http] = $this->manager();

        $listener = new FlushListener($manager, ['/health*']);
        $kernel = $this->kernel();

        $manager->track('kept');
        $listener->onKernelTerminate(new TerminateEvent($kernel, Request::create('/health'), new Response));
        self::assertSame(1, $manager->pendingCount());
        self::assertCount(0, $http->requests);

        $listener->onKernelTerminate(new TerminateEvent($kernel, Request::create('/app/dashboard'), new Response));
        self::assertSame(0, $manager->pendingCount());
        self::assertCount(1, $http->requests);
    }

    /**
     * @return array{0: MetricoaManager, 1: RecordingHttpClient}
     */
    private function manager(): array
    {
        $config = new MetricoaConfig(
            enabled: true,
            ingestUrl: 'https://ingest.test',
            key: 'pk_test',
            service: 'test',
            environment: 'test',
            batchSize: 100,
            timeout: 2.0,
            maxBuffer: 1000,
        );

        $http = new RecordingHttpClient;
        $manager = new MetricoaManager(
            new MetricoaClient($http, $config),
            new EventPayloadFactory,
            $config,
            new NullLogger,
        );

        return [$manager, $http];
    }

    private function kernel(): HttpKernelInterface
    {
        return new class implements HttpKernelInterface {
            public function handle(Request $request, int $type = self::MAIN_REQUEST, bool $catch = true): Response
            {
                return new Response;
            }
        };
    }
}

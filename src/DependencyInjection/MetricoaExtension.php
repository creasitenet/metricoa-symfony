<?php

declare(strict_types=1);

namespace Metricoa\Symfony\DependencyInjection;

use Metricoa\Symfony\Client\MetricoaClient;
use Metricoa\Symfony\Config\MetricoaConfig;
use Metricoa\Symfony\Metricoa;
use Metricoa\Symfony\EventListener\FlushListener;
use Metricoa\Symfony\MetricoaManager;
use Metricoa\Symfony\Payload\EventPayloadFactory;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class MetricoaExtension extends Extension
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        // Fallbacks for Symfony's `default` env processor. Empty URL/key mean
        // the SDK is a no-op, not a compile error.
        $container->setParameter('metricoa.url', '');
        $container->setParameter('metricoa.key', '');
        $container->setParameter('metricoa.service', 'symfony');
        $container->setParameter('metricoa.environment', '%kernel.environment%');

        $config = $this->processConfiguration(new Configuration(), $configs);

        $container->register(MetricoaConfig::class)
            ->setArguments([
                '$enabled' => $config['enabled'],
                '$ingestUrl' => $config['ingest_url'],
                '$key' => $config['key'],
                '$service' => $config['service'],
                '$environment' => $config['environment'],
                '$batchSize' => $config['batch_size'],
                '$timeout' => $config['timeout'],
                '$maxBuffer' => $config['max_buffer'],
                '$skipPaths' => $config['skip_paths'],
            ]);

        $container->register(EventPayloadFactory::class);

        $container->register(MetricoaClient::class)
            ->setArguments([
                new Reference(HttpClientInterface::class),
                new Reference(MetricoaConfig::class),
                new Reference(LoggerInterface::class, ContainerInterface::NULL_ON_INVALID_REFERENCE),
            ]);

        $container->register(MetricoaManager::class)
            ->setArguments([
                new Reference(MetricoaClient::class),
                new Reference(EventPayloadFactory::class),
                new Reference(MetricoaConfig::class),
                new Reference(LoggerInterface::class, ContainerInterface::NULL_ON_INVALID_REFERENCE),
            ]);

        $container->register(Metricoa::class)
            ->setArguments([new Reference(MetricoaManager::class)])
            ->setPublic(true);

        $container->setAlias('metricoa', Metricoa::class)->setPublic(true);

        $container->register(FlushListener::class)
            ->setArguments([
                new Reference(MetricoaManager::class),
                $config['skip_paths'],
            ])
            ->addTag('kernel.event_listener', [
                'event' => KernelEvents::TERMINATE,
                'method' => 'onKernelTerminate',
                'priority' => -1024,
            ]);
    }
}

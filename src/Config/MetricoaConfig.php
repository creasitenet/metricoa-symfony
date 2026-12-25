<?php

declare(strict_types=1);

namespace Metricoa\Symfony\Config;

/**
 * Immutable SDK configuration.
 *
 * Kept as a tiny DTO so the manager, client and payload factory do not depend
 * on Symfony's configuration tree or on the container.
 */
final class MetricoaConfig
{
    /**
     * @param list<string> $skipPaths
     */
    public function __construct(
        public readonly bool $enabled = true,
        public readonly string $ingestUrl = '',
        public readonly string $key = '',
        public readonly string $service = 'symfony',
        public readonly string $environment = 'prod',
        public readonly int $batchSize = 100,
        public readonly float $timeout = 2.0,
        public readonly int $maxBuffer = 1000,
        public readonly array $skipPaths = ['/health*', '/_profiler*'],
    ) {
    }

    public function isConfigured(): bool
    {
        return $this->enabled && $this->ingestUrl !== '' && $this->key !== '';
    }

    public function batchEndpoint(): string
    {
        return rtrim($this->ingestUrl, '/').'/v1/batch';
    }
}

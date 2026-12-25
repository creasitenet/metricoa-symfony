<?php

declare(strict_types=1);

namespace Metricoa\Symfony\Client;

use Metricoa\Symfony\Config\MetricoaConfig;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Throwable;

/**
 * HTTP transport for the Metricoa batch endpoint.
 *
 * One short attempt per flush: a slow or down collector must never delay the
 * host application. The manager restores the buffer on failure.
 */
final class MetricoaClient
{
    public function __construct(
        private readonly HttpClientInterface $http,
        private readonly MetricoaConfig $config,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * @param  list<array<string, mixed>>  $events
     * @return bool true when the batch was accepted (or the client is a no-op)
     */
    public function send(array $events): bool
    {
        if ($events === [] || ! $this->config->isConfigured()) {
            return true;
        }

        try {
            $response = $this->http->request('POST', $this->config->batchEndpoint(), [
                'headers' => [
                    'Authorization' => 'Bearer '.$this->config->key,
                    'Accept' => 'application/json',
                ],
                'json' => ['events' => $events],
                'timeout' => $this->config->timeout,
            ]);

            $status = $response->getStatusCode();

            if ($status >= 200 && $status < 300) {
                return true;
            }

            // Never log the response body: it can echo event properties.
            $this->logger?->warning('metricoa.ingest_failed', [
                'status' => $status,
                'events' => count($events),
            ]);

            return false;
        } catch (Throwable $e) {
            $this->logger?->warning('metricoa.ingest_error', [
                'message' => $e->getMessage(),
                'events' => count($events),
            ]);

            return false;
        }
    }
}

<?php

declare(strict_types=1);

namespace Metricoa\Symfony;

use DateTimeInterface;
use Metricoa\Symfony\Client\MetricoaClient;
use Metricoa\Symfony\Config\MetricoaConfig;
use Metricoa\Symfony\Payload\EventPayloadFactory;
use Psr\Log\LoggerInterface;

/**
 * Buffers product events and flushes them in batches.
 *
 * The manager has no Symfony container dependency: the bundle wires the
 * concrete client, payload factory and configuration. The terminate listener
 * flushes it after the response has been sent.
 */
final class MetricoaManager
{
    /** @var list<array<string, mixed>> */
    private array $buffer = [];

    public function __construct(
        private readonly MetricoaClient $client,
        private readonly EventPayloadFactory $payloads,
        private readonly MetricoaConfig $config,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * @param  array<string, mixed>  $properties
     * @param  array<string, string>|null  $tags
     */
    public function track(
        string $event,
        array $properties = [],
        ?string $userId = null,
        ?string $anonymousId = null,
        ?string $sessionId = null,
        ?string $channel = null,
        ?string $level = null,
        ?string $message = null,
        ?array $tags = null,
        ?bool $notify = null,
        ?DateTimeInterface $timestamp = null,
    ): void {
        if (! $this->config->enabled) {
            return;
        }

        $event = trim($event);
        if ($event === '') {
            return;
        }

        $this->buffer[] = $this->payloads->build(
            event: $event,
            properties: $properties,
            userId: $userId,
            anonymousId: $anonymousId,
            sessionId: $sessionId,
            channel: $channel,
            level: $level,
            message: $message,
            tags: $tags,
            notify: $notify,
            timestamp: $timestamp,
        );

        if (count($this->buffer) >= $this->config->batchSize) {
            $this->flush();
        }
    }

    public function flush(): void
    {
        if (! $this->config->enabled || $this->buffer === []) {
            return;
        }

        $batch = $this->buffer;
        $this->buffer = [];

        if ($this->client->send($batch)) {
            return;
        }

        // Keep a bounded retry buffer: an outage must not grow memory forever.
        $restored = array_merge($batch, $this->buffer);
        if (count($restored) > $this->config->maxBuffer) {
            $dropped = count($restored) - $this->config->maxBuffer;
            $restored = array_slice($restored, -$this->config->maxBuffer);

            $this->logger?->warning('metricoa.buffer_overflow', [
                'dropped' => $dropped,
                'kept' => $this->config->maxBuffer,
            ]);
        }

        $this->buffer = $restored;
    }

    public function pendingCount(): int
    {
        return count($this->buffer);
    }

    public function isEnabled(): bool
    {
        return $this->config->enabled;
    }
}

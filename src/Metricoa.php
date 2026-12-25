<?php

declare(strict_types=1);

namespace Metricoa\Symfony;

use DateTimeInterface;

/**
 * Public SDK entry point, registered as the `metricoa` service.
 *
 * Thin by design: behaviour lives in MetricoaManager so the core stays
 * testable without the Symfony container.
 */
final class Metricoa
{
    public function __construct(private readonly MetricoaManager $manager)
    {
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
        $this->manager->track(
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
    }

    public function flush(): void
    {
        $this->manager->flush();
    }

    public function pendingCount(): int
    {
        return $this->manager->pendingCount();
    }

    public function isEnabled(): bool
    {
        return $this->manager->isEnabled();
    }
}

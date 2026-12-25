<?php

declare(strict_types=1);

namespace Metricoa\Symfony\Payload;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Symfony\Component\Uid\Uuid;

/**
 * Builds one native Metricoa event payload.
 *
 * Framework-agnostic apart from `symfony/uid`: the wire format is the same
 * one the Laravel SDK and the HTTP API use.
 */
final class EventPayloadFactory
{
    /**
     * @param  array<string, mixed>  $properties
     * @param  array<string, string>|null  $tags
     * @return array<string, mixed>
     */
    public function build(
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
    ): array {
        return array_filter([
            'event' => $event,
            'event_id' => Uuid::v4()->toRfc4122(),
            'timestamp' => $this->timestamp($timestamp),
            'user_id' => $userId,
            'anonymous_id' => $anonymousId,
            'session_id' => $sessionId,
            'channel' => $channel,
            'level' => $level,
            'message' => $message,
            'tags' => $tags,
            'properties' => $properties === [] ? (object) [] : $properties,
            'notify' => $notify,
        ], static fn (mixed $value): bool => $value !== null && $value !== []);
    }

    private function timestamp(?DateTimeInterface $timestamp): string
    {
        $date = $timestamp !== null
            ? DateTimeImmutable::createFromInterface($timestamp)
            : new DateTimeImmutable('now', new DateTimeZone('UTC'));

        return $date
            ->setTimezone(new DateTimeZone('UTC'))
            ->format('Y-m-d\TH:i:s.v\Z');
    }
}

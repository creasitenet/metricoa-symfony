<?php

declare(strict_types=1);

namespace Metricoa\Symfony\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use Metricoa\Symfony\Payload\EventPayloadFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

final class EventPayloadFactoryTest extends TestCase
{
    public function testBuildsTheNativePayload(): void
    {
        $payload = (new EventPayloadFactory)->build(
            event: 'order.paid',
            properties: ['amount' => 99, 'currency' => 'EUR'],
            userId: 'u_123',
            channel: 'orders',
            level: 'success',
            message: 'Order paid',
            tags: ['plan' => 'pro'],
            timestamp: new DateTimeImmutable('2026-12-11 16:00:00', new DateTimeZone('Europe/Paris')),
        );

        self::assertSame('order.paid', $payload['event']);
        self::assertTrue(Uuid::isValid($payload['event_id']));
        self::assertSame('2026-12-11T15:00:00.000Z', $payload['timestamp']);
        self::assertSame('u_123', $payload['user_id']);
        self::assertSame('orders', $payload['channel']);
        self::assertSame('success', $payload['level']);
        self::assertSame('Order paid', $payload['message']);
        self::assertSame(['amount' => 99, 'currency' => 'EUR'], $payload['properties']);
        self::assertSame(['plan' => 'pro'], $payload['tags']);
    }

    public function testEmptyPropertiesAreAJsonObject(): void
    {
        $payload = (new EventPayloadFactory)->build('signup');

        self::assertIsObject($payload['properties']);
        self::assertSame('{}', json_encode($payload['properties']));
    }

    public function testOmitsNullAndEmptyFields(): void
    {
        $payload = (new EventPayloadFactory)->build(
            event: 'signup',
            userId: null,
            tags: [],
            notify: null,
        );

        self::assertArrayNotHasKey('user_id', $payload);
        self::assertArrayNotHasKey('tags', $payload);
        self::assertArrayNotHasKey('notify', $payload);
    }
}

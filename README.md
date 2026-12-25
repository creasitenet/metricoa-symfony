# Metricoa — Symfony SDK

Small Symfony bundle for **Metricoa**: buffer product events, flush them
after the response, and never let a slow collector break the host app.

## Requirements

- PHP 8.2+
- Symfony 7 or 8
- `symfony/http-client`

## Installation

```bash
composer require creasitenet/metricoa-symfony
```

With Symfony Flex, the bundle is registered automatically. Without Flex, add
`Metricoa\Symfony\MetricoaBundle` to `config/bundles.php`.

## Configuration

The bundle reads these environment variables by default:

```env
METRICOA_ENABLED=true
METRICOA_URL=https://metricoa.com
METRICOA_KEY=pk_live_...
METRICOA_SERVICE=my-symfony-app
METRICOA_ENVIRONMENT=prod
# optional
METRICOA_BATCH_SIZE=100
METRICOA_TIMEOUT=2
```

An explicit configuration file is optional:

```yaml
# config/packages/metricoa.yaml
metricoa:
    enabled: true
    ingest_url: '%env(METRICOA_URL)%'
    key: '%env(METRICOA_KEY)%'
    service: '%env(METRICOA_SERVICE)%'
    environment: '%env(METRICOA_ENVIRONMENT)%'
    batch_size: 100
    timeout: 2
    skip_paths:
        - '/health*'
        - '/_profiler*'
```

The bundle requires the FrameworkBundle `http_client` service, enabled by
default when `symfony/http-client` is installed.

If `METRICOA_URL` or `METRICOA_KEY` is empty, the SDK is a no-op.
That keeps local and test environments safe by default.

## Usage

Inject the public `metricoa` service (or the concrete
`Metricoa\Symfony\Metricoa` class):

```php
use Metricoa\Symfony\Metricoa;

final class CheckoutController
{
    public function __construct(private readonly Metricoa $metricoa)
    {
    }

    public function pay(): Response
    {
        $this->metricoa->track('order.paid', [
            'amount' => 99,
            'currency' => 'EUR',
        ], userId: 'u_123', channel: 'orders');

        return $this->render('checkout/paid.html.twig');
    }
}
```

The current user is **not** inferred automatically: pass `userId` explicitly.
This avoids coupling the SDK to SecurityBundle and keeps the bundle usable in
console commands and workers.

Events are buffered in memory and flushed:

- after the response (`kernel.terminate`, via `FlushListener`);
- when the buffer reaches `METRICOA_BATCH_SIZE`;
- manually with `$metricoa->flush()`.

The SDK sends one `POST /v1/batch` request with a short timeout. Failures are
logged and the buffer is kept (bounded) for a later flush; they never throw.

For long-running workers (Messenger consumers, Swoole/RoadRunner), call
`flush()` at the end of the message/job: `kernel.terminate` is an HTTP concept.

## Event shape

```json
{
  "event": "order.paid",
  "event_id": "uuid",
  "timestamp": "2026-12-11T16:00:00.000Z",
  "user_id": "u_123",
  "channel": "orders",
  "level": "default",
  "message": "Order paid",
  "properties": { "amount": 99 },
  "tags": { "plan": "pro" }
}
```

`event_id` is generated client-side. The gateway deduplicates retries with the
same ID for 24 hours (process-local in the current v0 gateway).

## Reliability and limits

- Delivery is best-effort and non-blocking: one attempt per flush.
- The retry buffer is in memory and bounded; if the PHP process ends after a
  failure, buffered events are lost.
- Queue-based delivery and `identify()` / profiles are not in v0.

## Tests

```bash
composer install
vendor/bin/phpunit
```

The bundle is tested with a compiled `ContainerBuilder` and a recording
`HttpClientInterface`, so no Symfony application is required to run the SDK
suite.

## Local development

For maintainers working from the monorepo, point a local path repository at
this package. Do not commit path repositories to production branches.

```json
"repositories": [
    {
        "type": "path",
        "url": "../../packages/metricoa-symfony",
        "options": { "symlink": true }
    }
]
```

## License

MIT. See [LICENSE](LICENSE).

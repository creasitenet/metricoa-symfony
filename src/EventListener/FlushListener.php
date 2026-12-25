<?php

declare(strict_types=1);

namespace Metricoa\Symfony\EventListener;

use Metricoa\Symfony\MetricoaManager;
use Symfony\Component\HttpKernel\Event\TerminateEvent;

/**
 * Flushes buffered events after the response has been sent.
 *
 * This keeps ingest off the request's critical path. Health checks, the
 * profiler and similar endpoints are skipped through `metricoa.skip_paths`.
 */
final class FlushListener
{
    /**
     * @param list<string> $skipPaths
     */
    public function __construct(
        private readonly MetricoaManager $manager,
        private readonly array $skipPaths = ['/health*', '/_profiler*'],
    ) {
    }

    public function onKernelTerminate(TerminateEvent $event): void
    {
        $path = $event->getRequest()->getPathInfo();

        foreach ($this->skipPaths as $pattern) {
            if (fnmatch($pattern, $path)) {
                return;
            }
        }

        $this->manager->flush();
    }
}

<?php

declare(strict_types=1);

namespace Metricoa\Symfony;

use Metricoa\Symfony\DependencyInjection\MetricoaExtension;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\HttpKernel\Bundle\Bundle;

final class MetricoaBundle extends Bundle
{
    public function getContainerExtension(): ?ExtensionInterface
    {
        return new MetricoaExtension;
    }
}

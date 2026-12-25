<?php

declare(strict_types=1);

namespace Metricoa\Symfony\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * `metricoa` configuration tree.
 *
 * The env placeholders use Symfony's `default` processor, with fallback
 * parameters defined by the extension. Missing env vars therefore mean an
 * empty URL/key and a no-op SDK, not a container compilation failure.
 */
final class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('metricoa');
        $root = $treeBuilder->getRootNode();

        $root
            ->children()
                ->booleanNode('enabled')
                    ->defaultTrue()
                ->end()
                ->scalarNode('ingest_url')
                    ->defaultValue('%env(default:metricoa.url:METRICOA_URL)%')
                ->end()
                ->scalarNode('key')
                    ->defaultValue('%env(default:metricoa.key:METRICOA_KEY)%')
                ->end()
                ->scalarNode('service')
                    ->defaultValue('%env(default:metricoa.service:METRICOA_SERVICE)%')
                ->end()
                ->scalarNode('environment')
                    ->defaultValue('%env(default:metricoa.environment:METRICOA_ENVIRONMENT)%')
                ->end()
                ->integerNode('batch_size')
                    ->defaultValue(100)
                    ->min(1)
                ->end()
                ->floatNode('timeout')
                    ->defaultValue(2.0)
                    ->min(0.1)
                ->end()
                ->integerNode('max_buffer')
                    ->defaultValue(1000)
                    ->min(1)
                ->end()
                ->arrayNode('skip_paths')
                    ->scalarPrototype()->end()
                    ->defaultValue(['/health*', '/_profiler*'])
                ->end()
            ->end();

        return $treeBuilder;
    }
}

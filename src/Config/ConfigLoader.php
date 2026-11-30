<?php

declare(strict_types=1);

namespace Phauthentic\CognitiveCodeAnalysis\Config;

use Phauthentic\CognitiveCodeAnalysis\Business\Cognitive\MetricNames;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * Class ConfigLoader
 *
 * Loads and validates configuration for code quality metrics.
 */
class ConfigLoader implements ConfigurationInterface
{
    private const THRESHOLD = 'threshold';
    private const SCALE = 'scale';
    private const ENABLED = 'enabled';

    /**
     * Returns the default configuration for cognitive metrics.
     *
     * @return array<string, array<string, bool|float|int>>
     */
    public function getCognitiveMetricDefaults(): array
    {
        return [
            MetricNames::LINE_COUNT->value => [
                self::THRESHOLD => 60,
                self::SCALE => 25.0,
                self::ENABLED => true
            ],
            MetricNames::ARG_COUNT->value => [
                self::THRESHOLD => 4,
                self::SCALE => 1.0,
                self::ENABLED => true
            ],
            MetricNames::RETURN_COUNT->value => [
                self::THRESHOLD => 2,
                self::SCALE => 5.0,
                self::ENABLED => true
            ],
            MetricNames::VARIABLE_COUNT->value => [
                self::THRESHOLD => 4,
                self::SCALE => 5.0,
                self::ENABLED => true
            ],
            MetricNames::PROPERTY_CALL_COUNT->value => [
                self::THRESHOLD => 4,
                self::SCALE => 15.0,
                self::ENABLED => true
            ],
            MetricNames::IF_COUNT->value => [
                self::THRESHOLD => 3,
                self::SCALE => 1.0,
                self::ENABLED => true
            ],
            MetricNames::IF_NESTING_LEVEL->value => [
                self::THRESHOLD => 1,
                self::SCALE => 1.0,
                self::ENABLED => true
            ],
            MetricNames::ELSE_COUNT->value => [
                self::THRESHOLD => 1,
                self::SCALE => 1.0,
                self::ENABLED => true
            ],
        ];
    }

    /**
     * @SuppressWarnings("ExcessiveMethodLength")
     */
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('config');
        $rootNode = $treeBuilder->getRootNode();

        $rootNode
            ->children()
                ->arrayNode('cognitive')
                    ->children()
                        ->arrayNode('excludePatterns')
                            ->scalarPrototype()
                            ->defaultValue([])
                            ->end()
                        ->end()
                        ->arrayNode('excludeFilePatterns')
                            ->scalarPrototype()
                            ->defaultValue([])
                            ->end()
                        ->end()
                        ->floatNode('scoreThreshold')
                            ->defaultValue(0.5)
                        ->end()
                        ->booleanNode('showOnlyMethodsExceedingThreshold')
                            ->defaultValue(true)
                        ->end()
                        ->booleanNode('showHalsteadComplexity')
                            ->defaultValue(false)
                        ->end()
                        ->booleanNode('showCyclomaticComplexity')
                            ->defaultValue(false)
                        ->end()
                        ->booleanNode('showUnderstandability')
                            ->defaultValue(false)
                        ->end()
                        ->booleanNode('skipHiddenMetrics')
                            ->defaultValue(false)
                        ->end()
                        ->booleanNode('groupByClass')
                            ->defaultValue(true)
                        ->end()
                        // Keeps CSV column positions backwards compatible for consumers that read columns
                        // by index. Will be removed in the next major version, when the If Count columns
                        // move to their logical position before If Nesting Level.
                        ->booleanNode('csvAppendIfCountColumns')
                            ->defaultValue(false)
                        ->end()
                        ->booleanNode('showDetailedCognitiveMetrics')
                            ->defaultValue(true)
                        ->end()
                        ->arrayNode('metrics')
                            ->useAttributeAsKey('metric')
                            ->arrayPrototype()
                                ->children()
                                    ->floatNode('threshold')
                                        ->end()
                                    ->floatNode('scale')
                                        ->defaultValue(1.0)
                                        ->end()
                                    ->booleanNode('enabled')
                                        ->defaultValue(true)
                                        ->end()
                                ->end()
                            ->end()
                            ->beforeNormalization()
                                ->ifArray()
                                ->then(function (mixed $mapping): array {
                                    if (!is_array($mapping)) {
                                        return $this->getCognitiveMetricDefaults();
                                    }

                                    /** @var array<string, array<string, bool|float|int>> $mapping */
                                    return $mapping + $this->getCognitiveMetricDefaults();
                                })
                            ->end()
                        ->end()
                        ->arrayNode('cache')
                            ->children()
                                ->booleanNode('enabled')
                                    ->defaultValue(true)
                                ->end()
                                ->scalarNode('directory')
                                    ->defaultValue('./.phpcca.cache')
                                ->end()
                            ->end()
                        ->end()
                        // Never had an effect, see https://github.com/Phauthentic/cognitive-code-analysis/issues/91
                        ->arrayNode('performance')
                            ->setDeprecated(
                                'phauthentic/cognitive-code-analysis',
                                '1.12',
                                'The "%node%" option at "%path%" has no effect and will be removed in 2.0.'
                            )
                            ->children()
                                ->integerNode('batchSize')
                                    ->defaultValue(100)
                                    ->min(1)
                                ->end()
                            ->end()
                        ->end()
                        ->arrayNode('customReporters')
                            ->children()
                                ->arrayNode('cognitive')
                                    ->useAttributeAsKey('name')
                                    ->arrayPrototype()
                                        ->children()
                                            ->scalarNode('class')
                                                ->isRequired()
                                            ->end()
                                            ->scalarNode('file')
                                                ->defaultValue(null)
                                            ->end()
                                        ->end()
                                    ->end()
                                ->end()
                                ->arrayNode('churn')
                                    ->useAttributeAsKey('name')
                                    ->arrayPrototype()
                                        ->children()
                                            ->scalarNode('class')
                                                ->isRequired()
                                            ->end()
                                            ->scalarNode('file')
                                                ->defaultValue(null)
                                            ->end()
                                        ->end()
                                    ->end()
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end();

        return $treeBuilder;
    }
}

<?php

declare(strict_types=1);

namespace Phauthentic\CognitiveCodeAnalysis\Business\Cognitive;

use Phauthentic\CognitiveCodeAnalysis\Config\CognitiveConfig;

/**
 * The optional method metrics to compute. The cognitive metrics are always computed.
 *
 * @SuppressWarnings("PHPMD.BooleanArgumentFlag")
 */
final class MetricSelection
{
    public function __construct(
        public readonly bool $halstead = false,
        public readonly bool $cyclomatic = false,
        public readonly bool $understandability = false,
    ) {
    }

    public static function all(): self
    {
        return new self(halstead: true, cyclomatic: true, understandability: true);
    }

    /**
     * @param self|null $required Metrics that are needed even when they are not shown, e.g. to sort by them.
     */
    public static function forConfig(CognitiveConfig $config, ?self $required = null): self
    {
        if (!$config->skipHiddenMetrics) {
            return self::all();
        }

        $required ??= new self();

        return new self(
            halstead: $config->showHalsteadComplexity || $required->halstead,
            cyclomatic: $config->showCyclomaticComplexity || $required->cyclomatic,
            understandability: $config->showUnderstandability || $required->understandability,
        );
    }
}

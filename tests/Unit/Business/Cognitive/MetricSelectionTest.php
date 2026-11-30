<?php

declare(strict_types=1);

namespace Phauthentic\CognitiveCodeAnalysis\Tests\Unit\Business\Cognitive;

use Phauthentic\CognitiveCodeAnalysis\Business\Cognitive\MetricSelection;
use Phauthentic\CognitiveCodeAnalysis\Config\CognitiveConfig;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class MetricSelectionTest extends TestCase
{
    #[Test]
    public function selectsEverythingWhenSkippingIsDisabled(): void
    {
        $this->assertEquals(MetricSelection::all(), MetricSelection::forConfig($this->config(false)));
    }

    #[Test]
    public function selectsNothingHiddenWhenSkippingIsEnabled(): void
    {
        $this->assertEquals(new MetricSelection(), MetricSelection::forConfig($this->config(true)));
    }

    #[Test]
    public function selectsShownAndRequiredMetrics(): void
    {
        $selection = MetricSelection::forConfig(
            $this->config(true, showUnderstandability: true),
            new MetricSelection(cyclomatic: true)
        );

        $this->assertEquals(new MetricSelection(cyclomatic: true, understandability: true), $selection);
    }

    private function config(bool $skipHiddenMetrics, bool $showUnderstandability = false): CognitiveConfig
    {
        return new CognitiveConfig(
            excludeFilePatterns: [],
            excludePatterns: [],
            metrics: [],
            showOnlyMethodsExceedingThreshold: false,
            scoreThreshold: 0.0,
            showUnderstandability: $showUnderstandability,
            skipHiddenMetrics: $skipHiddenMetrics,
        );
    }
}

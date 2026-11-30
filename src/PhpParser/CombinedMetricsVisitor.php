<?php

declare(strict_types=1);

namespace Phauthentic\CognitiveCodeAnalysis\PhpParser;

use Phauthentic\CognitiveCodeAnalysis\Business\Cognitive\MetricSelection;
use Phauthentic\CognitiveCodeAnalysis\Business\Cyclomatic\CyclomaticComplexityCalculator;
use Phauthentic\CognitiveCodeAnalysis\Business\Halstead\HalsteadMetricsCalculator;
use Phauthentic\CognitiveCodeAnalysis\Business\Understandability\UnderstandabilityCalculator;
use PhpParser\Node;
use PhpParser\NodeVisitor;

/**
 * Combined visitor that processes all metrics in a single AST traversal.
 *
 * This eliminates the need for multiple AST parsing passes, significantly improving performance.
 */
class CombinedMetricsVisitor implements NodeVisitor
{
    private AnnotationVisitor $annotationVisitor;
    private CognitiveMetricsVisitor $cognitiveVisitor;
    private CyclomaticComplexityVisitor $cyclomaticVisitor;
    private HalsteadMetricsVisitor $halsteadVisitor;
    private HalsteadMetricsCalculator $halsteadCalculator;
    private CyclomaticComplexityCalculator $cyclomaticCalculator;
    private UnderstandabilityVisitor $understandabilityVisitor;
    private UnderstandabilityCalculator $understandabilityCalculator;
    /** @var list<NodeVisitor> */
    private array $activeVisitors = [];

    /**
     * @param AnnotationVisitor|null $annotationVisitor Pass a visitor to read the ignored items of the last
     *                                                  traversed file from it after the traversal.
     */
    public function __construct(?AnnotationVisitor $annotationVisitor = null)
    {
        $this->annotationVisitor = $annotationVisitor ?? new AnnotationVisitor();
        $this->cognitiveVisitor = new CognitiveMetricsVisitor();
        $this->cyclomaticCalculator = new CyclomaticComplexityCalculator();
        $this->cyclomaticVisitor = new CyclomaticComplexityVisitor($this->cyclomaticCalculator);
        $this->cyclomaticVisitor->setAnnotationVisitor($this->annotationVisitor);
        $this->halsteadCalculator = new HalsteadMetricsCalculator();
        $this->halsteadVisitor = new HalsteadMetricsVisitor($this->halsteadCalculator);
        $this->understandabilityCalculator = new UnderstandabilityCalculator();
        $this->understandabilityVisitor = new UnderstandabilityVisitor($this->understandabilityCalculator);
        $this->understandabilityVisitor->setAnnotationVisitor($this->annotationVisitor);
        $this->select(MetricSelection::all());
    }

    /**
     * Choose the optional metrics to collect in the following traversals.
     */
    public function select(MetricSelection $selection): void
    {
        // The annotation visitor has to stay first, the others ask it for ignored items.
        $this->activeVisitors = array_values(array_filter([
            $this->annotationVisitor,
            $this->cognitiveVisitor,
            $selection->cyclomatic ? $this->cyclomaticVisitor : null,
            $selection->halstead ? $this->halsteadVisitor : null,
            $selection->understandability ? $this->understandabilityVisitor : null,
        ]));
    }

    /**
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function beforeTraverse(array $nodes): ?array
    {
        // Reset all visitors before traversal
        $this->resetAll();

        return null;
    }

    public function enterNode(Node $node): int|Node|null
    {
        $result = null;
        foreach ($this->activeVisitors as $visitor) {
            // Every visitor must see the node, even when an earlier one wants to skip its children
            if ($visitor->enterNode($node) !== NodeVisitor::DONT_TRAVERSE_CHILDREN) {
                continue;
            }

            $result = NodeVisitor::DONT_TRAVERSE_CHILDREN;
        }

        return $result;
    }

    public function leaveNode(Node $node): int|Node|null
    {
        foreach ($this->activeVisitors as $visitor) {
            $visitor->leaveNode($node);
        }

        return null;
    }

    /**
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterTraverse(array $nodes): ?array
    {
        return null;
    }

    /**
     * Reset all visitors to their initial state.
     *
     * This runs before each file, so it must also drop the method metrics of the previous file.
     * Otherwise every result would include the methods of all files parsed before it.
     */
    public function resetAll(): void
    {
        $this->annotationVisitor->reset();
        $this->cognitiveVisitor->resetAll();
        $this->cyclomaticVisitor->resetAll();
        $this->halsteadVisitor->resetAll();
        $this->understandabilityVisitor->resetAll();
    }

    /**
     * Reset all visitors between files (for memory cleanup).
     */
    public function resetAllBetweenFiles(): void
    {
        $this->annotationVisitor->resetContext();
        $this->cognitiveVisitor->resetAll();
        $this->cyclomaticVisitor->resetAll();
        $this->halsteadVisitor->resetAll();
        $this->understandabilityVisitor->resetAll();
    }

    /**
     * Get method metrics from the cognitive visitor.
     */
    public function getMethodMetrics(): array
    {
        return $this->cognitiveVisitor->getMethodMetrics();
    }

    /**
     * Get method complexity from the cyclomatic visitor.
     */
    public function getMethodComplexity(): array
    {
        $summary = $this->cyclomaticVisitor->getComplexitySummary();
        return $summary['methods'] ?? [];
    }

    /**
     * Get method metrics from the Halstead visitor.
     */
    public function getHalsteadMethodMetrics(): array
    {
        $metrics = $this->halsteadVisitor->getMetrics();
        return $metrics['methods'] ?? [];
    }

    /**
     * Get method understandability (Sonar cognitive complexity) from the understandability visitor.
     */
    /**
     * @return array<string, mixed>
     */
    public function getMethodUnderstandability(): array
    {
        $summary = $this->understandabilityVisitor->getComplexitySummary();
        return $summary['methods'] ?? [];
    }

    /**
     * Get ignored items from the annotation visitor.
     */
    public function getIgnored(): array
    {
        return $this->annotationVisitor->getIgnored();
    }

    /**
     * Set the annotation visitor for the cognitive visitor.
     */
    public function setAnnotationVisitor(): void
    {
        $this->cognitiveVisitor->setAnnotationVisitor($this->annotationVisitor);
    }
}

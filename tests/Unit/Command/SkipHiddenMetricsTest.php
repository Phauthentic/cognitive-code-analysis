<?php

declare(strict_types=1);

namespace Phauthentic\CognitiveCodeAnalysis\Tests\Unit\Command;

use Phauthentic\CognitiveCodeAnalysis\Application;
use Phauthentic\CognitiveCodeAnalysis\Command\CognitiveMetricsCommand;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Yaml\Yaml;

/**
 * Runs the analyse command with skipHiddenMetrics on and off and compares what the user gets.
 */
class SkipHiddenMetricsTest extends TestCase
{
    private const SOURCE = __DIR__ . '/../../TestCode';

    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/phpcca-skip-' . bin2hex(random_bytes(6));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        $this->remove($this->directory);
    }

    /**
     * @return array<string, array{array<string, bool>, array<string, string>}>
     */
    public static function outputProvider(): array
    {
        return [
            'nothing shown' => [[], []],
            'everything shown' => [
                [
                    'showHalsteadComplexity' => true,
                    'showCyclomaticComplexity' => true,
                    'showUnderstandability' => true,
                ],
                [],
            ],
            'sorted by hidden halstead' => [[], ['--sort-by' => 'halstead', '--sort-order' => 'desc']],
            'sorted by hidden cyclomatic' => [[], ['--sort-by' => 'cyclomatic', '--sort-order' => 'desc']],
        ];
    }

    /**
     * @param array<string, bool> $settings
     * @param array<string, string> $options
     */
    #[Test]
    #[DataProvider('outputProvider')]
    public function outputIsTheSameWithAndWithoutSkipping(array $settings, array $options): void
    {
        $this->assertSame(
            $this->analyse($settings + ['skipHiddenMetrics' => false], $options),
            $this->analyse($settings + ['skipHiddenMetrics' => true], $options)
        );
    }

    #[Test]
    public function cachedResultsWithoutHiddenMetricsAreNotUsedForSorting(): void
    {
        $settings = ['skipHiddenMetrics' => true, 'cache' => ['enabled' => true, 'directory' => $this->directory . '/cache']];
        $sort = ['--sort-by' => 'halstead', '--sort-order' => 'desc'];

        $this->analyse($settings, []);

        $this->assertSame($this->analyse(['skipHiddenMetrics' => false], $sort), $this->analyse($settings, $sort));
    }

    #[Test]
    public function generatedBaselineContainsHiddenMetrics(): void
    {
        $workingDirectory = (string) getcwd();
        $source = (string) realpath(self::SOURCE);
        chdir($this->directory);

        try {
            $this->analyse(['skipHiddenMetrics' => true], ['--generate-baseline' => true], $source);
            $files = glob($this->directory . '/.phpcca/baseline/*.json') ?: [];
            $this->assertCount(1, $files);
            $baseline = (string) file_get_contents($files[0]);
        } finally {
            chdir($workingDirectory);
        }

        $this->assertStringContainsString('"halsteadVolume"', $baseline);
        $this->assertStringNotContainsString('"halsteadVolume": null', $baseline);
        $this->assertStringNotContainsString('"cyclomaticComplexity": null', $baseline);
    }

    /**
     * @param array<string, mixed> $settings
     * @param array<string, string|bool> $options
     */
    private function analyse(array $settings, array $options, string $source = self::SOURCE): string
    {
        $settings += ['cache' => ['enabled' => false]];
        $config = $this->directory . '/config.yml';
        file_put_contents($config, Yaml::dump(['cognitive' => $settings], 4));

        $tester = new CommandTester((new Application())->getContainer()->get(CognitiveMetricsCommand::class));
        $tester->execute(['path' => $source, '--config' => $config] + $options);
        $tester->assertCommandIsSuccessful();

        // The runtime status names the cache state, which differs between the compared runs on purpose
        return (string) preg_replace('/^.*(Cache|Configuration|Baseline).*$/m', '', $tester->getDisplay());
    }

    private function remove(string $path): void
    {
        if (!is_dir($path)) {
            unlink($path);
            return;
        }

        foreach (array_diff((array) scandir($path), ['.', '..']) as $entry) {
            $this->remove($path . '/' . $entry);
        }

        rmdir($path);
    }
}

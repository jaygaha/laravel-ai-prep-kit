<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Analyzers;

use JayGaha\AiPrepKit\Contracts\Analyzer;
use JayGaha\AiPrepKit\Data\AnalyzerResult;
use Symfony\Component\Process\Process;

class TestCoverageAnalyzer implements Analyzer
{
    public function key(): string
    {
        return 'test_coverage';
    }

    public function label(): string
    {
        return 'Test Coverage';
    }

    public function analyze(string $basePath): AnalyzerResult
    {
        $pestBinary = $this->findPestBinary($basePath);

        if ($pestBinary === null) {
            return $this->checkTestDirectoryExists($basePath);
        }

        return $this->runCoverageAnalysis($pestBinary, $basePath);
    }

    protected function runCoverageAnalysis(string $pestBinary, string $basePath): AnalyzerResult
    {
        // First check if Xdebug or PCOV is available for coverage
        $process = new Process(
            [$pestBinary, '--coverage', '--coverage-min=0', '--no-progress'],
            $basePath,
            timeout: 300,
        );

        $process->run();

        $output = $process->getOutput().$process->getErrorOutput();

        // Try to extract coverage percentage from output
        $coverage = $this->parseCoverageFromOutput($output);

        if ($coverage !== null) {
            return new AnalyzerResult(
                key: $this->key(),
                label: $this->label(),
                score: round($coverage, 2),
                details: [
                    'coverage_percentage' => round($coverage, 2),
                    'method' => 'pest-coverage',
                ],
            );
        }

        // Fallback: just check if tests exist and pass
        return $this->fallbackTestCheck($pestBinary, $basePath);
    }

    protected function fallbackTestCheck(string $pestBinary, string $basePath): AnalyzerResult
    {
        $process = new Process(
            [$pestBinary, '--no-progress'],
            $basePath,
            timeout: 300,
        );

        $process->run();

        $passed = $process->isSuccessful();
        $output = $process->getOutput();

        // Extract test count from output
        $testCount = 0;
        if (preg_match('/(\d+)\s+passed/', $output, $matches)) {
            $testCount = (int) $matches[1];
        }

        // Heuristic: tests exist and pass = partial score (50–70 range)
        $score = match (true) {
            ! $passed => 0.0,
            $testCount === 0 => 10.0,
            $testCount < 5 => 30.0,
            $testCount < 20 => 50.0,
            $testCount < 50 => 65.0,
            default => 75.0,
        };

        $suggestions = [];
        if (! $passed) {
            $suggestions[] = 'Tests are failing — fix test failures before auditing coverage';
        }
        if ($testCount < 20) {
            $suggestions[] = 'Consider adding more tests to improve coverage score';
        }

        return new AnalyzerResult(
            key: $this->key(),
            label: $this->label(),
            score: $score,
            details: [
                'tests_passed' => $passed,
                'test_count' => $testCount,
                'method' => 'fallback-heuristic',
                'note' => 'Install Xdebug or PCOV for accurate coverage metrics',
            ],
            suggestions: $suggestions,
        );
    }

    protected function checkTestDirectoryExists(string $basePath): AnalyzerResult
    {
        $hasTests = is_dir("$basePath/tests");

        return new AnalyzerResult(
            key: $this->key(),
            label: $this->label(),
            score: $hasTests ? 20.0 : 0.0,
            details: [
                'has_test_directory' => $hasTests,
                'method' => 'directory-check',
            ],
            suggestions: $hasTests
            ? ['Install pestphp/pest to run tests: composer require --dev pestphp/pest']
            : ['No test directory found — create tests/ and add Pest tests'],
        );
    }

    protected function parseCoverageFromOutput(string $output): ?float
    {
        // Pest/PHPUnit coverage output: "Total: XX.X%"
        if (preg_match('/Total:\s+([\d.]+)%/', $output, $matches)) {
            return (float) $matches[1];
        }

        return null;
    }

    protected function findPestBinary(string $basePath): ?string
    {
        $paths = [
            "$basePath/vendor/bin/pest",
            dirname(__DIR__, 2).'/vendor/bin/pest',
        ];

        foreach ($paths as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }
}

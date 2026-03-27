<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Analyzers;

use JayGaha\AiPrepKit\Contracts\Analyzer;
use JayGaha\AiPrepKit\Data\AnalyzerResult;
use Symfony\Component\Process\Process;

class LarastanAnalyzer implements Analyzer
{
    public function key(): string
    {
        return 'larastan';
    }

    public function label(): string
    {
        return 'Larastan Compliance';
    }

    public function analyze(string $basePath): AnalyzerResult
    {
        $phpstanBinary = $this->findPhpstanBinary($basePath);

        if ($phpstanBinary === null) {
            return new AnalyzerResult(
                key: $this->key(),
                label: $this->label(),
                score: 0.0,
                details: ['error' => 'PHPStan/Larastan binary not found'],
                suggestions: ['Install larastan: composer require --dev larastan/larastan'],
            );
        }

        /** @var int $targetLevel */
        $targetLevel = config('ai-prep-kit.larastan_level', 9);

        return $this->runAnalysis($phpstanBinary, $basePath, $targetLevel);
    }

    protected function runAnalysis(string $phpstanBinary, string $basePath, int $targetLevel): AnalyzerResult
    {
        // Try to find existing phpstan config
        $configFile = $this->findConfig($basePath);

        $command = [$phpstanBinary, 'analyse', '--error-format=json', '--no-progress'];

        if ($configFile !== null) {
            $command[] = "--configuration=$configFile";
        } else {
            $command[] = "--level=$targetLevel";
            /** @var array<string> $paths */
            $paths = config('ai-prep-kit.paths', ['app']);
            foreach ($paths as $path) {
                $command[] = $path;
            }
        }

        $process = new Process($command, $basePath, timeout: 300);
        $process->run();

        $output = $process->getOutput();
        $data = json_decode($output, true);

        if (! is_array($data)) {
            return new AnalyzerResult(
                key: $this->key(),
                label: $this->label(),
                score: $process->isSuccessful() ? 100.0 : 0.0,
                details: ['raw_output' => substr($output ?: $process->getErrorOutput(), 0, 500)],
            );
        }

        $totalErrors = $data['totals']['errors'] ?? 0;
        $fileErrors = $data['totals']['file_errors'] ?? 0;

        // Score: starts at 100, lose points per error (diminishing returns)
        // 0 errors = 100, 10 errors ≈ 50, 50 errors ≈ 10
        $score = $fileErrors === 0
            ? 100.0
            : max(0, 100 - ($fileErrors * 2));

        $score = max(0, min(100, $score));

        $suggestions = [];
        $basePrefix = rtrim($basePath, '/').'/';
        foreach (array_slice($data['files'] ?? [], 0, 10) as $filePath => $fileData) {
            $relativePath = str_replace($basePrefix, '', $filePath);
            foreach (array_slice($fileData['messages'] ?? [], 0, 3) as $message) {
                $line = $message['line'] ?? '?';
                $msg = $message['message'] ?? 'Unknown error';
                $suggestions[] = "{$relativePath}:{$line} — {$msg}";
            }
        }

        return new AnalyzerResult(
            key: $this->key(),
            label: $this->label(),
            score: round($score, 2),
            details: [
                'total_errors' => $totalErrors,
                'file_errors' => $fileErrors,
                'target_level' => $targetLevel,
            ],
            suggestions: array_slice($suggestions, 0, 20),
        );
    }

    protected function findPhpstanBinary(string $basePath): ?string
    {
        $paths = [
            "$basePath/vendor/bin/phpstan",
            dirname(__DIR__, 2).'/vendor/bin/phpstan',
        ];

        foreach ($paths as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    protected function findConfig(string $basePath): ?string
    {
        $candidates = [
            "$basePath/phpstan.neon",
            "$basePath/phpstan.neon.dist",
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }
}

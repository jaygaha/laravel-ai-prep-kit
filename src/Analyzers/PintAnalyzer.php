<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Analyzers;

use JayGaha\AiPrepKit\Contracts\Analyzer;
use JayGaha\AiPrepKit\Data\AnalyzerResult;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Process\Process;

class PintAnalyzer implements Analyzer
{
    public function key(): string
    {
        return 'pint';
    }

    public function label(): string
    {
        return 'PSR-12 / Pint Adherence';
    }

    public function analyze(string $basePath): AnalyzerResult
    {
        $pintBinary = $this->findPintBinary($basePath);

        if ($pintBinary === null) {
            return new AnalyzerResult(
                key: $this->key(),
                label: $this->label(),
                score: 0.0,
                details: ['error' => 'Pint binary not found'],
                suggestions: ['Install laravel/pint: composer require --dev laravel/pint'],
            );
        }

        return $this->runPintAnalysis($pintBinary, $basePath);
    }

    protected function runPintAnalysis(string $pintBinary, string $basePath): AnalyzerResult
    {
        /** @var array<string> $scanPaths */
        $scanPaths = config('ai-prep-kit.paths', ['app']);

        // Pass configured paths to Pint so it only scans the same directories
        // we count — prevents score collapse when tests/ or routes/ have issues.
        // Only pass paths that actually exist; fall back to full scan if none do.
        $existingPaths = array_values(array_filter(
            $scanPaths,
            fn (string $p) => is_dir(rtrim($basePath, '/').'/'.$p),
        ));

        $command = $existingPaths !== []
            ? [$pintBinary, '--test', '--format=json', ...$existingPaths]
            : [$pintBinary, '--test', '--format=json'];

        $process = new Process(
            $command,
            $basePath,
            timeout: 120,
        );

        $process->run();

        // Pint may write JSON to stdout; some environments also emit text to stderr
        $output = $process->getOutput();

        // Strip any non-JSON preamble (e.g. progress lines before JSON block)
        $jsonStart = strpos($output, '{');
        if ($jsonStart > 0) {
            $output = substr($output, $jsonStart);
        }

        $data = json_decode($output, true);

        if (! is_array($data)) {
            // Fallback: if JSON parsing fails, check exit code
            $passed = $process->isSuccessful();

            return new AnalyzerResult(
                key: $this->key(),
                label: $this->label(),
                score: $passed ? 100.0 : 0.0,
                details: ['raw_output' => substr($process->getOutput(), 0, 500)],
                suggestions: $passed ? [] : ['Run vendor/bin/pint --test to see style issues'],
            );
        }

        $totalFiles = $this->countPhpFiles($basePath);
        $filesWithIssues = count($data['files'] ?? []);
        $cleanFiles = max(0, $totalFiles - $filesWithIssues);

        $score = $totalFiles > 0
            ? ($cleanFiles / $totalFiles) * 100
            : 100.0;

        $suggestions = [];
        foreach (array_slice($data['files'] ?? [], 0, 10) as $file) {
            // Defensive: handle both array objects and plain string entries
            if (is_string($file)) {
                $suggestions[] = "{$file} needs fixes";

                continue;
            }

            $path = $file['path'] ?? $file['name'] ?? null;
            if ($path === null) {
                continue;
            }

            $relativePath = str_replace(rtrim($basePath, '/').'/', '', $path);
            $fixers = implode(', ', $file['fixers'] ?? $file['appliedFixers'] ?? []);
            $suggestions[] = $fixers !== ''
                ? "{$relativePath} needs fixes: {$fixers}"
                : "{$relativePath} needs style fixes";
        }

        return new AnalyzerResult(
            key: $this->key(),
            label: $this->label(),
            score: round($score, 2),
            details: [
                'total_files' => $totalFiles,
                'files_with_issues' => $filesWithIssues,
                'clean_files' => $cleanFiles,
            ],
            suggestions: $suggestions,
        );
    }

    protected function findPintBinary(string $basePath): ?string
    {
        $paths = [
            "$basePath/vendor/bin/pint",
            dirname(__DIR__, 2).'/vendor/bin/pint',
        ];

        foreach ($paths as $path) {
            if (is_file($path) && is_executable($path)) {
                return $path;
            }
        }

        return null;
    }

    protected function countPhpFiles(string $basePath): int
    {
        /** @var array<string> $scanPaths */
        $scanPaths = config('ai-prep-kit.paths', ['app']);

        $absolutePaths = array_filter(
            array_map(fn (string $p) => "$basePath/".ltrim($p, '/'), $scanPaths),
            is_dir(...),
        );

        if (empty($absolutePaths)) {
            return 0;
        }

        return (new Finder)
            ->in($absolutePaths)
            ->name('*.php')
            ->files()
            ->count();
    }
}

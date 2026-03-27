<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Fixers;

use JayGaha\AiPrepKit\Contracts\Fixer;
use JayGaha\AiPrepKit\Data\FixerResult;
use Symfony\Component\Process\Process;

class LarastanFixer implements Fixer
{
    public function key(): string
    {
        return 'larastan';
    }

    public function label(): string
    {
        return 'Larastan Static Analysis';
    }

    /**
     * Larastan is a read-only analyzer — $dryRun has no effect since no files are modified.
     */
    public function fix(string $basePath, bool $dryRun): FixerResult
    {
        $phpstanBinary = $this->findPhpstanBinary($basePath);

        if ($phpstanBinary === null) {
            return new FixerResult(
                key: $this->key(),
                label: $this->label(),
                success: false,
                errors: ['PHPStan/Larastan binary not found. Install larastan: composer require --dev larastan/larastan'],
            );
        }

        return $this->runAnalysis($phpstanBinary, $basePath);
    }

    protected function runAnalysis(string $phpstanBinary, string $basePath): FixerResult
    {
        $configFile = $this->findConfig($basePath);

        $command = [$phpstanBinary, 'analyse', '--error-format=json', '--no-progress'];

        if ($configFile !== null) {
            $command[] = "--configuration=$configFile";
        } else {
            /** @var int $targetLevel */
            $targetLevel = config('ai-prep-kit.larastan_level', 9);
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
            $passed = $process->isSuccessful();

            return new FixerResult(
                key: $this->key(),
                label: $this->label(),
                success: $passed,
                errors: $passed ? [] : ['PHPStan execution failed: '.substr($process->getErrorOutput() ?: $output, 0, 300)],
            );
        }

        $fileErrors = (int) ($data['totals']['file_errors'] ?? 0);

        $errors = [];
        $basePrefix = rtrim($basePath, '/').'/';
        /** @var array<string, array{messages?: array<array{line?: int, message?: string}>}> $files */
        $files = $data['files'] ?? [];
        foreach (array_slice($files, 0, 10) as $filePath => $fileData) {
            $relativePath = str_replace($basePrefix, '', $filePath);
            foreach (array_slice($fileData['messages'] ?? [], 0, 3) as $message) {
                $line = $message['line'] ?? '?';
                $msg = $message['message'] ?? 'Unknown error';
                $errors[] = "{$relativePath}:{$line} — {$msg}";
            }
        }

        $changes = $fileErrors === 0
            ? ['No static analysis errors found.']
            : ["{$fileErrors} error(s) found — review and fix manually."];

        return new FixerResult(
            key: $this->key(),
            label: $this->label(),
            success: true,
            filesChanged: 0,
            changes: $changes,
            errors: array_slice($errors, 0, 20),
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

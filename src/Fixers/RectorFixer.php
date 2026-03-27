<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Fixers;

use JayGaha\AiPrepKit\Contracts\Fixer;
use JayGaha\AiPrepKit\Data\FixerResult;
use Symfony\Component\Process\Process;

class RectorFixer implements Fixer
{
    public function key(): string
    {
        return 'rector';
    }

    public function label(): string
    {
        return 'Rector Type Refactoring';
    }

    public function fix(string $basePath, bool $dryRun): FixerResult
    {
        $rectorBinary = $this->findRectorBinary($basePath);

        if ($rectorBinary === null) {
            return new FixerResult(
                key: $this->key(),
                label: $this->label(),
                success: true,
                skipped: true,
                skipReason: 'Rector is not installed. Install it with: composer require --dev rector/rector',
            );
        }

        return $this->runRector($rectorBinary, $basePath, $dryRun);
    }

    protected function runRector(string $rectorBinary, string $basePath, bool $dryRun): FixerResult
    {
        $command = [$rectorBinary, 'process'];

        if ($dryRun) {
            $command[] = '--dry-run';
        }

        $configFile = $this->findConfig($basePath);
        if ($configFile !== null) {
            $command[] = "--config=$configFile";
        }

        $process = new Process($command, $basePath, timeout: 300);
        $process->run();

        $output = $process->getOutput();
        $exitCode = $process->getExitCode();

        // Rector exit code 2 = changes were made (or would be in dry-run)
        $hasChanges = $exitCode === 2;
        $success = $exitCode === 0 || $hasChanges;

        if (! $success) {
            return new FixerResult(
                key: $this->key(),
                label: $this->label(),
                success: false,
                errors: ['Rector execution failed: '.substr($process->getErrorOutput() ?: $output, 0, 300)],
            );
        }

        $changes = [];
        $filesChanged = 0;

        // Parse output for changed files
        if (preg_match_all('/\b(\S+\.php)\b/', $output, $matches)) {
            $changedFiles = array_unique($matches[1]);
            $filesChanged = count($changedFiles);
            $prefix = $dryRun ? 'Would refactor' : 'Refactored';
            foreach (array_slice($changedFiles, 0, 20) as $file) {
                $changes[] = "{$prefix}: {$file}";
            }

            if ($filesChanged > 20) {
                $changes[] = '... and '.($filesChanged - 20).' more files';
            }
        }

        if (empty($changes) && ! $hasChanges) {
            $changes[] = 'No changes needed.';
        }

        return new FixerResult(
            key: $this->key(),
            label: $this->label(),
            success: true,
            filesChanged: $dryRun ? 0 : $filesChanged,
            changes: $changes,
        );
    }

    protected function findRectorBinary(string $basePath): ?string
    {
        $paths = [
            "$basePath/vendor/bin/rector",
            dirname(__DIR__, 2).'/vendor/bin/rector',
        ];

        foreach ($paths as $path) {
            if (is_file($path) && is_executable($path)) {
                return $path;
            }
        }

        return null;
    }

    protected function findConfig(string $basePath): ?string
    {
        $candidates = [
            "$basePath/rector.php",
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }
}

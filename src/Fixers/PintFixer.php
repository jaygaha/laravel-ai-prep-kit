<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Fixers;

use JayGaha\AiPrepKit\Contracts\Fixer;
use JayGaha\AiPrepKit\Data\FixerResult;
use Symfony\Component\Process\Process;

class PintFixer implements Fixer
{
    public function key(): string
    {
        return 'pint';
    }

    public function label(): string
    {
        return 'Pint Code Style';
    }

    public function fix(string $basePath, bool $dryRun): FixerResult
    {
        $pintBinary = $this->findPintBinary($basePath);

        if ($pintBinary === null) {
            return new FixerResult(
                key: $this->key(),
                label: $this->label(),
                success: false,
                errors: ['Pint binary not found. Install laravel/pint: composer require --dev laravel/pint'],
            );
        }

        return $this->runPint($pintBinary, $basePath, $dryRun);
    }

    protected function runPint(string $pintBinary, string $basePath, bool $dryRun): FixerResult
    {
        /** @var array<string> $scanPaths */
        $scanPaths = config('ai-prep-kit.paths', ['app']);

        $baseArgs = $dryRun
            ? [$pintBinary, '--test', '--format=json']
            : [$pintBinary, '--format=json'];

        // Scope to configured paths — prevents scanning tests/, routes/, etc.
        // Only pass paths that actually exist; fall back to no args (full scan) if none do.
        $existingPaths = array_values(array_filter(
            $scanPaths,
            fn (string $p) => is_dir(rtrim($basePath, '/').'/'.$p),
        ));

        $command = $existingPaths !== []
            ? [...$baseArgs, ...$existingPaths]
            : $baseArgs;

        $process = new Process($command, $basePath, timeout: 120);
        $process->run();

        $output = $process->getOutput();

        // Strip any non-JSON preamble (progress lines before the JSON block)
        $jsonStart = strpos($output, '{');
        if ($jsonStart > 0) {
            $output = substr($output, $jsonStart);
        }

        $data = json_decode($output, true);

        if (! is_array($data)) {
            $passed = $process->isSuccessful();

            return new FixerResult(
                key: $this->key(),
                label: $this->label(),
                success: $passed,
                errors: $passed ? [] : ['Pint execution failed: '.substr($process->getErrorOutput(), 0, 300)],
            );
        }

        /** @var array<mixed> $files */
        $files = $data['files'] ?? [];
        $filesChanged = count($files);

        $changes = [];
        foreach (array_slice($files, 0, 20) as $file) {
            if (is_string($file)) {
                $changes[] = ($dryRun ? 'Would fix' : 'Fixed').": {$file}";

                continue;
            }

            $path = $file['path'] ?? $file['name'] ?? null;
            if ($path === null) {
                continue;
            }

            $relativePath = str_replace(rtrim($basePath, '/').'/', '', $path);
            $fixers = implode(', ', $file['fixers'] ?? $file['appliedFixers'] ?? []);
            $suffix = $fixers !== '' ? " ({$fixers})" : '';
            $changes[] = ($dryRun ? 'Would fix' : 'Fixed').": {$relativePath}{$suffix}";
        }

        if ($filesChanged > 20) {
            $changes[] = '... and '.($filesChanged - 20).' more files';
        }

        return new FixerResult(
            key: $this->key(),
            label: $this->label(),
            success: true,
            filesChanged: $filesChanged,
            changes: $changes,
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
}

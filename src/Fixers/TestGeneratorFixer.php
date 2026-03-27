<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Fixers;

use JayGaha\AiPrepKit\Analyzers\CodeScanner;
use JayGaha\AiPrepKit\Contracts\Fixer;
use JayGaha\AiPrepKit\Data\FileAnalysis;
use JayGaha\AiPrepKit\Data\FixerResult;
use JayGaha\AiPrepKit\Data\MethodAnalysis;

class TestGeneratorFixer implements Fixer
{
    public function __construct(
        private readonly CodeScanner $scanner,
    ) {}

    public function key(): string
    {
        return 'test_generator';
    }

    public function label(): string
    {
        return 'Test Scaffold Generator';
    }

    public function fix(string $basePath, bool $dryRun): FixerResult
    {
        /** @var array<string> $paths */
        $paths = config('ai-prep-kit.paths', ['app']);

        /** @var array<string> $exclude */
        $exclude = config('ai-prep-kit.exclude', ['vendor', 'node_modules', 'storage', 'bootstrap/cache']);

        $files = $this->scanner->scan($basePath, $paths, $exclude);

        $changes = [];
        $filesCreated = 0;

        foreach ($files as $file) {
            if ($file->className === null || $file->namespace === null) {
                continue;
            }

            $testPath = $this->mapToTestPath($basePath, $file);

            if ($testPath === null || is_file($testPath)) {
                continue;
            }

            $stub = $this->generateTestStub($file);

            if ($dryRun) {
                $relativePath = str_replace("$basePath/", '', $testPath);
                $changes[] = "Would create: {$relativePath}";
            } else {
                $dir = dirname($testPath);
                if (! is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
                file_put_contents($testPath, $stub);
                $relativePath = str_replace($basePath.'/', '', $testPath);
                $changes[] = "Created: {$relativePath}";
                $filesCreated++;
            }
        }

        if (empty($changes)) {
            $changes[] = 'All classes already have test files.';
        }

        return new FixerResult(
            key: $this->key(),
            label: $this->label(),
            success: true,
            filesChanged: $filesCreated,
            changes: $changes,
        );
    }

    public function mapToTestPath(string $basePath, FileAnalysis $file): ?string
    {
        if ($file->namespace === null || $file->className === null) {
            return null;
        }

        // Determine test type based on namespace
        $namespace = $file->namespace;
        $isController = str_contains($namespace, 'Http\\Controllers');
        $testType = $isController ? 'Feature' : 'Unit';

        // Strip common base namespaces to get relative path
        $relativePart = $namespace;
        foreach (['App\\', 'App\\Http\\Controllers\\'] as $prefix) {
            if (str_starts_with($relativePart, $prefix)) {
                $relativePart = substr($relativePart, strlen($prefix));
                break;
            }
        }

        // For controllers, keep the path under Http/Controllers
        if ($isController && str_starts_with($namespace, 'App\\Http\\Controllers')) {
            $relativePart = substr($namespace, strlen('App\\'));
        }

        $dirPath = str_replace('\\', '/', $relativePart);

        if ($dirPath === '' || $dirPath === $namespace) {
            $dirPath = '';
        }

        $testDir = $dirPath !== '' ? "/{$dirPath}" : '';

        return $basePath."/tests/{$testType}{$testDir}/{$file->className}Test.php";
    }

    protected function generateTestStub(FileAnalysis $file): string
    {
        $publicMethods = array_filter(
            $file->methods,
            fn (MethodAnalysis $m) => ! str_starts_with($m->name, '__'),
        );

        $tests = '';
        foreach ($publicMethods as $method) {
            $methodName = $method->name;
            $tests .= <<<PHP


            test('{$file->className}::{$methodName} works correctly', function () {
                \$this->markTestSkipped('TODO: Implement test for {$file->className}::{$methodName}');
            });
            PHP;
        }

        if ($tests === '') {
            $tests = <<<PHP


            test('{$file->className} can be instantiated', function () {
                \$this->markTestSkipped('TODO: Implement test for {$file->className}');
            });
            PHP;
        }

        return <<<PHP
            <?php

            declare(strict_types=1);
            {$tests}

            PHP;
    }
}

<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Guidelines;

use JayGaha\AiPrepKit\Contracts\Detector;
use JayGaha\AiPrepKit\Data\DetectorResult;
use JayGaha\AiPrepKit\Data\ProjectInfo;

class GuidelinesGenerator
{
    /** @var array<Detector> */
    private array $detectors = [];

    public function __construct(
        private readonly ProjectScanner $scanner,
        private readonly MarkdownRenderer $renderer,
    ) {}

    public function addDetector(Detector $detector): self
    {
        $this->detectors[] = $detector;

        return $this;
    }

    /**
     * Generate AGENTS.md for the given project.
     *
     * @param  callable(Detector, DetectorResult): void|null  $onDetectorComplete
     */
    public function generate(string $basePath, ?callable $onDetectorComplete = null): string
    {
        /** @var array<string> $paths */
        $paths = config('ai-prep-kit.paths', ['app']);

        /** @var array<string> $exclude */
        $exclude = config('ai-prep-kit.exclude', []);

        // Scan once, share with all detectors
        $classInfos = $this->scanner->scan($basePath, $paths, $exclude);
        $composerPackages = $this->scanner->parseComposerJson($basePath);
        $directories = $this->scanner->detectDirectories($basePath);
        $testFramework = $this->scanner->detectTestFramework($composerPackages);

        // Extract PHP and framework versions
        $phpVersion = $composerPackages['php'] ?? null;
        $frameworkVersion = $composerPackages['laravel/framework'] ?? null;

        // Run detectors
        $detectorResults = [];

        foreach ($this->detectors as $detector) {
            /** @var bool $enabled */
            $enabled = config("ai-prep-kit.guidelines.detectors.{$detector->key()}", true);

            if (! $enabled) {
                continue;
            }

            $result = $detector->detect($basePath, $classInfos);
            $detectorResults[] = $result;

            if ($onDetectorComplete !== null) {
                $onDetectorComplete($detector, $result);
            }
        }

        $projectInfo = new ProjectInfo(
            phpVersion: $phpVersion,
            frameworkVersion: $frameworkVersion,
            testFramework: $testFramework,
            directories: $directories,
            composerPackages: $composerPackages,
            detectorResults: $detectorResults,
        );

        $markdown = $this->renderer->render($projectInfo);

        // Write AGENTS.md
        /** @var string $filename */
        $filename = config('ai-prep-kit.guidelines.output_filename', 'AGENTS.md');
        $filePath = rtrim($basePath, '/').'/'.$filename;
        file_put_contents($filePath, $markdown);

        return $filePath;
    }
}

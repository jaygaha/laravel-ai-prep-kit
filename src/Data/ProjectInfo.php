<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Data;

class ProjectInfo
{
    /**
     * @param  array<string>  $directories
     * @param  array<string, string>  $composerPackages
     * @param  array<DetectorResult>  $detectorResults
     */
    public function __construct(
        public readonly ?string $phpVersion,
        public readonly ?string $frameworkVersion,
        public readonly ?string $testFramework,
        public readonly array $directories = [],
        public readonly array $composerPackages = [],
        public readonly array $detectorResults = [],
    ) {}
}

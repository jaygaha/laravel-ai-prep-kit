<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Fixers;

use JayGaha\AiPrepKit\Contracts\Fixer;
use JayGaha\AiPrepKit\Data\FixerResult;
use JayGaha\AiPrepKit\Guidelines\ProjectScanner;
use JayGaha\AiPrepKit\Rules\PatternEnforcer;

class PatternEnforcerFixer implements Fixer
{
    public function __construct(
        private readonly ProjectScanner $scanner,
        private readonly PatternEnforcer $enforcer,
    ) {}

    public function key(): string
    {
        return 'pattern_enforcement';
    }

    public function label(): string
    {
        return 'Pattern Enforcement';
    }

    public function fix(string $basePath, bool $dryRun): FixerResult
    {
        /** @var array<string> $paths */
        $paths = config('ai-prep-kit.paths', ['app']);

        /** @var array<string> $exclude */
        $exclude = config('ai-prep-kit.exclude', []);

        $classInfos = $this->scanner->scan($basePath, $paths, $exclude);

        return $this->enforcer->fix($basePath, $classInfos, $dryRun);
    }
}

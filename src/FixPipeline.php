<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit;

use JayGaha\AiPrepKit\Contracts\Fixer;
use JayGaha\AiPrepKit\Data\FixerResult;
use JayGaha\AiPrepKit\Data\FixReport;

class FixPipeline
{
    /** @var array<Fixer> */
    private array $fixers = [];

    public function addFixer(Fixer $fixer): self
    {
        $this->fixers[] = $fixer;

        return $this;
    }

    /**
     * Run all enabled fixers and build a report.
     *
     * @param  callable(Fixer, FixerResult): void|null  $onFixerComplete
     */
    public function run(string $basePath, bool $dryRun = false, ?callable $onFixerComplete = null): FixReport
    {
        $results = [];

        foreach ($this->fixers as $fixer) {
            /** @var bool $enabled */
            $enabled = config("ai-prep-kit.fixers.{$fixer->key()}", true);

            $result = (! $enabled) ? new FixerResult(
                key: $fixer->key(),
                label: $fixer->label(),
                success: true,
                skipped: true,
                skipReason: 'Disabled in configuration.',
            ) : $fixer->fix($basePath, $dryRun);

            $results[] = $result;

            if ($onFixerComplete !== null) {
                $onFixerComplete($fixer, $result);
            }
        }

        return FixReport::fromResults($results);
    }
}

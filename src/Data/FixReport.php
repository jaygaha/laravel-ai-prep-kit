<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Data;

class FixReport
{
    /**
     * @param  array<FixerResult>  $results
     * @param  array<string>  $allChanges
     * @param  array<string>  $allErrors
     */
    public function __construct(
        public readonly array $results,
        public readonly int $totalFilesChanged,
        public readonly int $fixersRun,
        public readonly int $fixersSkipped,
        public readonly int $fixersFailed,
        public readonly array $allChanges,
        public readonly array $allErrors,
        public readonly string $generatedAt,
    ) {}

    /**
     * @param  array<FixerResult>  $results
     */
    public static function fromResults(array $results): self
    {
        $totalFilesChanged = 0;
        $fixersRun = 0;
        $fixersSkipped = 0;
        $fixersFailed = 0;
        $allChanges = [];
        $allErrors = [];

        foreach ($results as $result) {
            if ($result->skipped) {
                $fixersSkipped++;

                continue;
            }

            $fixersRun++;
            $totalFilesChanged += $result->filesChanged;

            if (! $result->success) {
                $fixersFailed++;
            }

            foreach ($result->changes as $change) {
                $allChanges[] = "[{$result->label}] {$change}";
            }

            foreach ($result->errors as $error) {
                $allErrors[] = "[{$result->label}] {$error}";
            }
        }

        return new self(
            results: $results,
            totalFilesChanged: $totalFilesChanged,
            fixersRun: $fixersRun,
            fixersSkipped: $fixersSkipped,
            fixersFailed: $fixersFailed,
            allChanges: $allChanges,
            allErrors: $allErrors,
            generatedAt: now()->toIso8601String(),
        );
    }
}

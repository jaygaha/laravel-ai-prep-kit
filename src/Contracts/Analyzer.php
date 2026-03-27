<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Contracts;

use JayGaha\AiPrepKit\Data\AnalyzerResult;

interface Analyzer
{
    /**
     * Unique key for this analyzer (e.g. 'typing', 'pint', 'larastan', 'test_coverage').
     */
    public function key(): string;

    /**
     * Human-readable label for reports.
     */
    public function label(): string;

    /**
     * Run analysis and return a result with a 0–100 score.
     */
    public function analyze(string $basePath): AnalyzerResult;
}

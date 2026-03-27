<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit;

use JayGaha\AiPrepKit\Contracts\Analyzer;
use JayGaha\AiPrepKit\Contracts\ReportRenderer;
use JayGaha\AiPrepKit\Data\AnalyzerResult;
use JayGaha\AiPrepKit\Data\AuditReport;
use JayGaha\AiPrepKit\Scoring\ReadinessScoreCalculator;

class AuditPipeline
{
    /** @var array<Analyzer> */
    private array $analyzers = [];

    public function __construct(
        private readonly ReadinessScoreCalculator $calculator,
    ) {}

    public function addAnalyzer(Analyzer $analyzer): self
    {
        $this->analyzers[] = $analyzer;

        return $this;
    }

    /**
     * Run all analyzers and build a report.
     *
     * @param  callable(Analyzer, AnalyzerResult): void|null  $onAnalyzerComplete
     */
    public function run(string $basePath, ?callable $onAnalyzerComplete = null): AuditReport
    {
        $results = [];

        foreach ($this->analyzers as $analyzer) {
            $result = $analyzer->analyze($basePath);
            $results[] = $result;

            if ($onAnalyzerComplete !== null) {
                $onAnalyzerComplete($analyzer, $result);
            }
        }

        $overallScore = $this->calculator->calculate($results);
        $passThreshold = (int) config('ai-prep-kit.thresholds.pass', 80);
        $warnThreshold = (int) config('ai-prep-kit.thresholds.warn', 50);
        $classification = $this->calculator->classify($overallScore, $passThreshold, $warnThreshold);

        return AuditReport::fromResults($results, $overallScore, $classification, $basePath);
    }

    /**
     * Render a report using the given renderer.
     */
    public function renderReport(AuditReport $report, ReportRenderer $renderer, string $outputPath): string
    {
        return $renderer->render($report, $outputPath);
    }
}

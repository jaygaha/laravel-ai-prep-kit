<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Scoring;

use JayGaha\AiPrepKit\Data\AnalyzerResult;

class ReadinessScoreCalculator
{
    /**
     * Calculate a weighted composite score from multiple analyzer results.
     *
     * @param  array<AnalyzerResult>  $results
     * @param  array<string, int|float>  $weights  Key => weight mapping
     */
    public function calculate(array $results, array $weights = []): float
    {
        if (empty($results)) {
            return 0.0;
        }

        if (empty($weights)) {
            /** @var array<string, int|float> $configWeights */
            $configWeights = config('ai-prep-kit.weights', []);
            $weights = $configWeights;
        }

        $totalWeight = 0.0;
        $weightedSum = 0.0;

        foreach ($results as $result) {
            $weight = (float) ($weights[$result->key] ?? 1);
            $totalWeight += $weight;
            $weightedSum += $result->score * $weight;
        }

        if ($totalWeight === 0.0) {
            return 0.0;
        }

        return round($weightedSum / $totalWeight, 2);
    }

    /**
     * Classify a score into pass/warn/fail.
     */
    public function classify(float $score, int $passThreshold = 80, int $warnThreshold = 50): string
    {
        return match (true) {
            $score >= $passThreshold => 'pass',
            $score >= $warnThreshold => 'warn',
            default => 'fail',
        };
    }
}

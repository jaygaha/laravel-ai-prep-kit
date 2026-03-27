<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Data;

class SimulationReport
{
    /**
     * @param  array<SimulationResult>  $results
     */
    public function __construct(
        public readonly array $results,
        public readonly int $totalActions,
        public readonly int $totalObstacles,
        public readonly int $readinessEstimate,
    ) {}

    /**
     * @param  array<SimulationResult>  $results
     */
    public static function fromResults(array $results): self
    {
        $totalActions = 0;
        $totalObstacles = 0;
        $errorCount = 0;
        $warningCount = 0;

        foreach ($results as $result) {
            $totalActions += count($result->predictedActions);
            $totalObstacles += count($result->predictedObstacles);

            foreach ($result->predictedObstacles as $obstacle) {
                if ($obstacle->severity === 'error') {
                    $errorCount++;
                } elseif ($obstacle->severity === 'warning') {
                    $warningCount++;
                }
            }
        }

        // Readiness: start at 100, deduct for obstacles
        $readiness = 100;
        $readiness -= $errorCount * 15;
        $readiness -= $warningCount * 5;
        $readiness = max(0, min(100, $readiness));

        return new self(
            results: $results,
            totalActions: $totalActions,
            totalObstacles: $totalObstacles,
            readinessEstimate: $readiness,
        );
    }
}

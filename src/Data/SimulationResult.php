<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Data;

class SimulationResult
{
    /**
     * @param  array<PredictedAction>  $predictedActions
     * @param  array<PredictedObstacle>  $predictedObstacles
     * @param  array<string>  $suggestions
     */
    public function __construct(
        public readonly string $scenarioKey,
        public readonly string $label,
        public readonly string $promptDescription,
        public readonly array $predictedActions = [],
        public readonly array $predictedObstacles = [],
        public readonly array $suggestions = [],
    ) {}
}

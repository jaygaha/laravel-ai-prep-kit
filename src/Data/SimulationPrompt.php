<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Data;

class SimulationPrompt
{
    /**
     * @param  array<string, string>  $parameters
     */
    public function __construct(
        public readonly string $scenarioKey,
        public readonly string $description,
        public readonly array $parameters = [],
    ) {}
}

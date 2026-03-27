<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Simulation;

use JayGaha\AiPrepKit\Contracts\PromptScenario;
use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Data\SimulationPrompt;
use JayGaha\AiPrepKit\Data\SimulationReport;
use JayGaha\AiPrepKit\Data\SimulationResult;
use JayGaha\AiPrepKit\Guidelines\ProjectScanner;
use JayGaha\AiPrepKit\Refactors\ControllerInspector;
use JayGaha\AiPrepKit\Rules\PatternEnforcer;

class SimulationEngine
{
    /** @var array<PromptScenario> */
    private array $scenarios = [];

    public function __construct(
        private readonly ProjectScanner $scanner,
        private readonly ControllerInspector $inspector,
        private readonly PatternEnforcer $enforcer,
    ) {}

    public function addScenario(PromptScenario $scenario): self
    {
        $this->scenarios[] = $scenario;

        return $this;
    }

    /**
     * Run simulation for the given prompts (or auto-discover if empty).
     *
     * @param  array<SimulationPrompt>  $prompts
     * @param  callable(PromptScenario, SimulationResult): void|null  $onScenarioComplete
     */
    public function simulate(string $basePath, array $prompts = [], ?callable $onScenarioComplete = null): SimulationReport
    {
        /** @var array<string> $paths */
        $paths = config('ai-prep-kit.paths', ['app']);

        /** @var array<string> $exclude */
        $exclude = config('ai-prep-kit.exclude', []);

        // Scan once, share with all scenarios
        $classInfos = $this->scanner->scan($basePath, $paths, $exclude);
        $inspections = $this->inspector->inspect($basePath);
        $ruleResults = $this->enforcer->enforce($basePath, $classInfos);
        $directories = $this->scanner->detectDirectories($basePath);

        // Auto-discover prompts if none provided
        if (empty($prompts)) {
            $prompts = $this->discoverPrompts($classInfos);
        }

        // Run simulations
        $results = [];

        foreach ($prompts as $prompt) {
            $scenario = $this->findScenario($prompt->scenarioKey);
            if ($scenario === null) {
                continue;
            }

            /** @var bool $enabled */
            $enabled = config("ai-prep-kit.simulation.scenarios.{$scenario->key()}", true);
            if (! $enabled) {
                continue;
            }

            $result = $scenario->simulate(
                $basePath,
                $prompt,
                $classInfos,
                $inspections,
                $ruleResults,
                $directories,
            );

            $results[] = $result;

            if ($onScenarioComplete !== null) {
                $onScenarioComplete($scenario, $result);
            }
        }

        return SimulationReport::fromResults($results);
    }

    /**
     * @param  array<ClassInfo>  $classInfos
     * @return array<SimulationPrompt>
     */
    protected function discoverPrompts(array $classInfos): array
    {
        $prompts = [];

        foreach ($this->scenarios as $scenario) {
            /** @var bool $enabled */
            $enabled = config("ai-prep-kit.simulation.scenarios.{$scenario->key()}", true);
            if (! $enabled) {
                continue;
            }

            $discovered = $scenario->builtInPrompts($classInfos);
            $prompts = [...$prompts, ...$discovered];
        }

        return $prompts;
    }

    protected function findScenario(string $key): ?PromptScenario
    {
        foreach ($this->scenarios as $scenario) {
            if ($scenario->key() === $key) {
                return $scenario;
            }
        }

        return null;
    }
}

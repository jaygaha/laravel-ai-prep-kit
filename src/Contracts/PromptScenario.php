<?php

declare(strict_types=1);

namespace JayGaha\AiPrepKit\Contracts;

use JayGaha\AiPrepKit\Data\ClassInfo;
use JayGaha\AiPrepKit\Data\ControllerInspection;
use JayGaha\AiPrepKit\Data\RuleResult;
use JayGaha\AiPrepKit\Data\SimulationPrompt;
use JayGaha\AiPrepKit\Data\SimulationResult;

interface PromptScenario
{
    /**
     * Unique key for this scenario (e.g. 'crud', 'notification').
     */
    public function key(): string;

    /**
     * Human-readable label for report output.
     */
    public function label(): string;

    /**
     * Simulate what an AI agent would do given a prompt.
     *
     * @param  array<ClassInfo>  $classInfos
     * @param  array<ControllerInspection>  $inspections
     * @param  array<RuleResult>  $ruleResults
     * @param  array<string>  $directories
     */
    public function simulate(
        string $basePath,
        SimulationPrompt $prompt,
        array $classInfos,
        array $inspections,
        array $ruleResults,
        array $directories,
    ): SimulationResult;

    /**
     * Auto-discover prompts from project state.
     *
     * @param  array<ClassInfo>  $classInfos
     * @return array<SimulationPrompt>
     */
    public function builtInPrompts(array $classInfos): array;
}
